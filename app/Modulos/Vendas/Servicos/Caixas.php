<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Vendas\Servicos;
use PDO;
use DomainException;
use Fulcrum\Nucleo\Permissoes;
use Fulcrum\Modulos\Financeiro\Servicos\{CadastrosBasicos,Disponibilidades};
final class Caixas {
 private static function transacao(PDO $c,int $u,int $o,int $e,callable $fn):mixed {
  [$db,$emp]=CadastrosBasicos::contexto($c,$u,$o,'vendas.editar');
  if(!in_array($e,array_map('intval',array_column($emp,'id')),true)||!Permissoes::empresa($c,$u,$o,$e,'financeiro.editar'))throw new DomainException('Caixa não autorizado.');
  $db->beginTransaction();
  try{
   $s=$db->prepare('SELECT id FROM empresas WHERE id=? AND ativa=1 FOR UPDATE');$s->execute([$e]);if(!$s->fetchColumn())throw new DomainException('Empresa indisponível.');
   $r=$fn($db);$db->commit();return $r;
  }catch(\Throwable $x){if($db->inTransaction())$db->rollBack();throw $x;}
 }
 public static function abrir(PDO $c,int $u,int $o,int $e,int $conta,string $saldo):int {
  $valor=Calculo::decimal(Calculo::centavos($saldo));
  return self::transacao($c,$u,$o,$e,function(PDO $db)use($u,$e,$conta,$valor){
   $s=$db->prepare("SELECT id FROM contas_financeiras WHERE empresa_id=? AND id=? AND ativa=1 AND tipo='CAIXA' FOR UPDATE");$s->execute([$e,$conta]);if(!$s->fetchColumn())throw new DomainException('Conta caixa indisponível.');
   $s=$db->prepare('SELECT id FROM vendas_caixas WHERE empresa_id=? AND conta_aberta=? FOR UPDATE');$s->execute([$e,$conta]);if($s->fetchColumn())throw new DomainException('Caixa já aberto.');
   $db->prepare('INSERT INTO vendas_caixas(empresa_id,conta_id,operador_id,saldo_inicial) VALUES(?,?,?,?)')->execute([$e,$conta,$u,$valor]);
   $id=(int)$db->lastInsertId();Permissoes::auditar($db,$u,'vendas.caixa.abrir',json_encode([$e,$id,$valor],JSON_THROW_ON_ERROR));return $id;
  });
 }
 // Sem contrapartida: registro operacional legado.
 public static function movimentar(PDO $c,int $u,int $o,int $e,int $caixa,string $tipo,string $valor,string $motivo,string $chave,?int $contrapartida=null):int {
  $v=Calculo::centavos($valor);$motivo=trim($motivo);
  if($v<=0||!in_array($tipo,['SUPRIMENTO','SANGRIA'],true)||!mb_check_encoding($motivo,'UTF-8')||$motivo===''||mb_strlen($motivo)>200||!preg_match('/^[a-f0-9]{64}$/D',$chave))throw new DomainException('Movimento inválido.');
  return self::transacao($c,$u,$o,$e,function(PDO $db)use($u,$e,$caixa,$tipo,$v,$motivo,$chave,$contrapartida){
   $s=$db->prepare('SELECT operador_id,conta_id FROM vendas_caixas WHERE empresa_id=? AND id=? AND fechado_em IS NULL FOR UPDATE');$s->execute([$e,$caixa]);$cx=$s->fetch(PDO::FETCH_ASSOC);if(!$cx||(int)$cx['operador_id']!==$u)throw new DomainException('Caixa indisponível para o operador.');
   $s=$db->prepare('SELECT * FROM vendas_caixas_movimentos WHERE empresa_id=? AND chave=? FOR UPDATE');$s->execute([$e,$chave]);$a=$s->fetch(PDO::FETCH_ASSOC);
   $valor=Calculo::decimal($v);
   if($a){if($contrapartida!==null||$a['transferencia_id']!==null){$q=$db->prepare('SELECT conta_origem_id,conta_destino_id FROM transferencias_financeiras WHERE empresa_id=? AND id=?');$q->execute([$e,$a['transferencia_id']]);$t=$q->fetch(PDO::FETCH_ASSOC);if(!$t||$contrapartida!== (int)$t[$tipo==='SUPRIMENTO'?'conta_origem_id':'conta_destino_id'])throw new DomainException('Contrapartida divergente.');}if((int)$a['caixa_id']!==$caixa||(int)$a['usuario_id']!==$u||$a['tipo']!==$tipo||$a['valor']!==$valor||$a['motivo']!==$motivo)throw new DomainException('Chave em conflito.');return (int)$a['id'];}
   if($tipo==='SANGRIA'&&self::saldo($db,$e,$caixa,$u)['esperado']<$v)throw new DomainException('Saldo insuficiente para sangria.');
   $transferencia=null;
   if($contrapartida!==null){$conta=(int)$cx['conta_id'];$transferencia=Disponibilidades::transferirNaTransacao($db,$u,$e,$tipo==='SUPRIMENTO'?$contrapartida:$conta,$tipo==='SUPRIMENTO'?$conta:$contrapartida,date('Y-m-d'),$valor);}
   $db->prepare('INSERT INTO vendas_caixas_movimentos(empresa_id,caixa_id,usuario_id,tipo,valor,motivo,chave,transferencia_id) VALUES(?,?,?,?,?,?,?,?)')->execute([$e,$caixa,$u,$tipo,$valor,$motivo,$chave,$transferencia]);
   $id=(int)$db->lastInsertId();Permissoes::auditar($db,$u,'vendas.caixa.movimentar',json_encode([$e,$caixa,$id,$tipo,$valor],JSON_THROW_ON_ERROR));return $id;
  });
 }

 public static function saldo(PDO $db,int $e,int $caixa,int $u):array {
  if(!$db->inTransaction())throw new \LogicException('Transação obrigatória.');
  $s=$db->prepare('SELECT * FROM vendas_caixas WHERE empresa_id=? AND id=? FOR UPDATE');$s->execute([$e,$caixa]);$cx=$s->fetch(PDO::FETCH_ASSOC);
  if(!$cx||(int)$cx['operador_id']!==$u||$cx['fechado_em']!==null)throw new DomainException('Caixa indisponível.');
  $s=$db->prepare('SELECT tipo,valor FROM vendas_caixas_movimentos WHERE empresa_id=? AND caixa_id=? ORDER BY id');$s->execute([$e,$caixa]);$sup=0;$sang=0;
  foreach($s->fetchAll(PDO::FETCH_ASSOC) as $m){if($m['tipo']==='SUPRIMENTO')$sup+=Calculo::centavos($m['valor']);else $sang+=Calculo::centavos($m['valor']);}
  $s=$db->prepare("SELECT p.valor FROM vendas_pagamentos p JOIN vendas v ON v.empresa_id=p.empresa_id AND v.id=p.venda_id WHERE p.empresa_id=? AND p.caixa_id=? AND p.modalidade='DINHEIRO' AND (v.situacao='FINALIZADA' OR EXISTS(SELECT 1 FROM vendas_caixas_devolucoes d WHERE d.empresa_id=p.empresa_id AND d.pagamento_id=p.id))");$s->execute([$e,$caixa]);$vendas=0;
  foreach($s->fetchAll(PDO::FETCH_COLUMN) as $v)$vendas+=Calculo::centavos($v);
  $s=$db->prepare('SELECT valor FROM vendas_caixas_devolucoes WHERE empresa_id=? AND caixa_id=?');$s->execute([$e,$caixa]);$devolucoes=0;
  foreach($s->fetchAll(PDO::FETCH_COLUMN) as $v)$devolucoes+=Calculo::centavos($v);
  $inicial=Calculo::centavos($cx['saldo_inicial']);$esperado=$inicial+$sup-$sang+$vendas-$devolucoes;
  $s=$db->prepare("SELECT p.modalidade,SUM(p.valor) AS valor FROM vendas_pagamentos p JOIN vendas v ON v.empresa_id=p.empresa_id AND v.id=p.venda_id WHERE p.empresa_id=? AND p.caixa_id=? AND v.situacao='FINALIZADA' GROUP BY p.modalidade ORDER BY p.modalidade");$s->execute([$e,$caixa]);$modalidades=[];
  foreach($s->fetchAll(PDO::FETCH_ASSOC) as $m)$modalidades[$m['modalidade']]=Calculo::centavos($m['valor']);
  return ['modalidades'=>$modalidades,'inicial'=>$inicial,'suprimentos'=>$sup,'sangrias'=>$sang,'vendas'=>$vendas,'devolucoes'=>$devolucoes,'esperado'=>$esperado];
 }
 public static function conferir(PDO $c,int $u,int $o,int $e,int $caixa):array {
  return self::transacao($c,$u,$o,$e,fn(PDO $db)=>self::saldo($db,$e,$caixa,$u));
 }
 public static function fechar(PDO $c,int $u,int $o,int $e,int $caixa,string $informado):array {
  $v=Calculo::centavos($informado);
  return self::transacao($c,$u,$o,$e,function(PDO $db)use($u,$e,$caixa,$v){
   $r=self::saldo($db,$e,$caixa,$u);$esperado=$r['esperado'];
   if(abs($esperado)>999999999999999)throw new DomainException('Saldo fora do limite.');
   $decimal=static fn(int $n):string=>($n<0?'-':'').Calculo::decimal(abs($n));
   $r['informado']=$v;$r['divergencia']=$v-$esperado;
   $db->prepare('UPDATE vendas_caixas SET fechado_em=CURRENT_TIMESTAMP,encerrado_por=?,saldo_informado=?,saldo_esperado=?,demonstrativo_fechamento=? WHERE empresa_id=? AND id=? AND fechado_em IS NULL')->execute([$u,$decimal($v),$decimal($esperado),json_encode($r,JSON_THROW_ON_ERROR),$e,$caixa]);
   Permissoes::auditar($db,$u,'vendas.caixa.fechar',json_encode(['empresa'=>$e,'caixa'=>$caixa,'saldo'=>$r],JSON_THROW_ON_ERROR));return $r;
  });
 }
}
