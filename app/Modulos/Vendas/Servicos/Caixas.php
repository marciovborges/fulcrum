<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Vendas\Servicos;
use PDO;
use DomainException;
use Fulcrum\Nucleo\Permissoes;
use Fulcrum\Modulos\Financeiro\Servicos\CadastrosBasicos;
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
 // Registro operacional; não representa transferência financeira entre contas.
 public static function movimentar(PDO $c,int $u,int $o,int $e,int $caixa,string $tipo,string $valor,string $motivo,string $chave):int {
  $v=Calculo::centavos($valor);$motivo=trim($motivo);
  if($v<=0||!in_array($tipo,['SUPRIMENTO','SANGRIA'],true)||!mb_check_encoding($motivo,'UTF-8')||$motivo===''||mb_strlen($motivo)>200||!preg_match('/^[a-f0-9]{64}$/D',$chave))throw new DomainException('Movimento inválido.');
  return self::transacao($c,$u,$o,$e,function(PDO $db)use($u,$e,$caixa,$tipo,$v,$motivo,$chave){
   $s=$db->prepare('SELECT operador_id FROM vendas_caixas WHERE empresa_id=? AND id=? AND fechado_em IS NULL FOR UPDATE');$s->execute([$e,$caixa]);if((int)$s->fetchColumn()!==$u)throw new DomainException('Caixa indisponível para o operador.');
   $s=$db->prepare('SELECT * FROM vendas_caixas_movimentos WHERE empresa_id=? AND chave=? FOR UPDATE');$s->execute([$e,$chave]);$a=$s->fetch(PDO::FETCH_ASSOC);
   $valor=Calculo::decimal($v);
   if($a){if((int)$a['caixa_id']!==$caixa||(int)$a['usuario_id']!==$u||$a['tipo']!==$tipo||$a['valor']!==$valor||$a['motivo']!==$motivo)throw new DomainException('Chave em conflito.');return (int)$a['id'];}
   $db->prepare('INSERT INTO vendas_caixas_movimentos(empresa_id,caixa_id,usuario_id,tipo,valor,motivo,chave) VALUES(?,?,?,?,?,?,?)')->execute([$e,$caixa,$u,$tipo,$valor,$motivo,$chave]);
   $id=(int)$db->lastInsertId();Permissoes::auditar($db,$u,'vendas.caixa.movimentar',json_encode([$e,$caixa,$id,$tipo,$valor],JSON_THROW_ON_ERROR));return $id;
  });
 }
}
