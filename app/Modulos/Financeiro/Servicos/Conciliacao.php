<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Financeiro\Servicos;
use PDO;
use DomainException;
use Fulcrum\Nucleo\Permissoes;
final class Conciliacao {
 private static function banco(PDO $c,int $u,int $o,int $e,int $a,string $permissao):PDO {
  [$db,$emp]=CadastrosBasicos::contexto($c,$u,$o,$permissao);
  if(!in_array($e,array_map('intval',array_column($emp,'id')),true))throw new DomainException('Empresa não autorizada.');
  $s=$db->prepare('SELECT id FROM contas_financeiras WHERE empresa_id=? AND id=?');$s->execute([$e,$a]);if(!$s->fetchColumn())throw new DomainException('Conta inválida.');return $db;
 }
 public static function importar(PDO $c,int $u,int $o,int $e,int $a,string $tipo,string $arquivo,string $sep=';'):array {
  $db=self::banco($c,$u,$o,$e,$a,'financeiro.editar');
  $ls=match($tipo){'CSV'=>LeitorExtrato::csv($arquivo,$sep),'OFX'=>LeitorExtrato::ofx($arquivo),default=>throw new DomainException('Formato inválido.')};
  $db->beginTransaction();try{
   $s=$db->prepare('SELECT id FROM contas_financeiras WHERE empresa_id=? AND id=? AND ativa=1 FOR UPDATE');$s->execute([$e,$a]);if(!$s->fetchColumn())throw new DomainException('Conta inativa.');
   $q=$db->prepare('SELECT data_movimento,valor,descricao FROM extratos_importados WHERE empresa_id=? AND conta_id=? AND identificador=?');
   $i=$db->prepare('INSERT INTO extratos_importados(empresa_id,conta_id,origem,identificador,data_movimento,descricao,valor) VALUES(?,?,?,?,?,?,?)');$novos=0;$duplicados=0;
   foreach($ls as $l){$q->execute([$e,$a,$l['identificador']]);$ant=$q->fetch(PDO::FETCH_ASSOC);if($ant){if($ant['data_movimento']!==$l['data']||(string)$ant['valor']!==$l['valor']||$ant['descricao']!==$l['descricao'])throw new DomainException('Identificador repetido com dados divergentes.');$duplicados++;continue;}
    $i->execute([$e,$a,$tipo,$l['identificador'],$l['data'],$l['descricao'],$l['valor']]);$novos++;
   }
   Permissoes::auditar($db,$u,'financeiro.importacao_extrato','empresa='.$e.' conta='.$a.' novos='.$novos.' duplicados='.$duplicados);$db->commit();return compact('novos','duplicados');
  }catch(\Throwable $x){if($db->inTransaction())$db->rollBack();throw $x;}
 }
 private static function candidatos(PDO $db,int $e,int $a,array $l):array {
  $sql="SELECT z.* FROM (SELECT 'BAIXA' tipo,b.id movimento_id,b.data_baixa dia,t.descricao,(CASE WHEN t.natureza='RECEITA' THEN 1 ELSE -1 END)*(CASE WHEN b.estorno_de IS NULL THEN 1 ELSE -1 END)*(b.principal+b.juros+b.multa-b.desconto) valor FROM baixas_financeiras b JOIN parcelas_financeiras p ON p.empresa_id=b.empresa_id AND p.id=b.parcela_id JOIN titulos_financeiros t ON t.empresa_id=p.empresa_id AND t.id=p.titulo_id WHERE b.empresa_id=? AND b.conta_id=? UNION ALL SELECT 'TRANSFERENCIA',x.id,x.data_movimento,'Transferência interna',CASE WHEN x.conta_origem_id=? THEN -x.valor ELSE x.valor END FROM transferencias_financeiras x WHERE x.empresa_id=? AND (x.conta_origem_id=? OR x.conta_destino_id=?)) z WHERE z.valor=CAST(? AS DECIMAL(15,2)) AND z.dia BETWEEN DATE_SUB(?,INTERVAL 3 DAY) AND DATE_ADD(?,INTERVAL 3 DAY) AND NOT EXISTS(SELECT 1 FROM conciliacoes_bancarias k WHERE k.empresa_id=? AND k.conta_id=? AND k.tipo=z.tipo AND k.movimento_id=z.movimento_id) ORDER BY ABS(DATEDIFF(z.dia,?)),z.tipo,z.movimento_id LIMIT 100";
  $s=$db->prepare($sql);$s->execute([$e,$a,$a,$e,$a,$a,$l['valor'],$l['data_movimento'],$l['data_movimento'],$e,$a,$l['data_movimento']]);return $s->fetchAll(PDO::FETCH_ASSOC);
 }
 public static function pendentes(PDO $c,int $u,int $o,int $e,int $a):array {
  $db=self::banco($c,$u,$o,$e,$a,'financeiro.consultar');$s=$db->prepare('SELECT x.* FROM extratos_importados x WHERE x.empresa_id=? AND x.conta_id=? AND NOT EXISTS(SELECT 1 FROM conciliacoes_bancarias k WHERE k.extrato_id=x.id) ORDER BY x.data_movimento,x.id LIMIT 50');$s->execute([$e,$a]);$ls=$s->fetchAll(PDO::FETCH_ASSOC);foreach($ls as &$l)$l['candidatos']=self::candidatos($db,$e,$a,$l);unset($l);return $ls;
 }
 public static function confirmar(PDO $c,int $u,int $o,int $e,int $a,int $extrato,string $tipo,int $movimento):void {
  $db=self::banco($c,$u,$o,$e,$a,'financeiro.editar');$db->beginTransaction();try{
   $s=$db->prepare('SELECT * FROM extratos_importados WHERE empresa_id=? AND conta_id=? AND id=? FOR UPDATE');$s->execute([$e,$a,$extrato]);$l=$s->fetch(PDO::FETCH_ASSOC);if(!$l)throw new DomainException('Extrato inválido.');
   $ok=false;foreach(self::candidatos($db,$e,$a,$l) as $m)if($m['tipo']===$tipo&&(int)$m['movimento_id']===$movimento)$ok=true;
   if(!$ok)throw new DomainException('Correspondência indisponível.');
   $db->prepare('INSERT INTO conciliacoes_bancarias(empresa_id,conta_id,extrato_id,tipo,movimento_id,usuario_id) VALUES(?,?,?,?,?,?)')->execute([$e,$a,$extrato,$tipo,$movimento,$u]);
   Permissoes::auditar($db,$u,'financeiro.conciliacao','empresa='.$e.' extrato='.$extrato.' movimento='.$tipo.':'.$movimento);$db->commit();
  }catch(\Throwable $x){if($db->inTransaction())$db->rollBack();throw $x;}
 }

 public static function desfazer(PDO $c,int $u,int $o,int $e,int $a,int $extrato):void {
  $db=self::banco($c,$u,$o,$e,$a,'financeiro.editar');$db->beginTransaction();try{
   $s=$db->prepare('SELECT id FROM conciliacoes_bancarias WHERE empresa_id=? AND conta_id=? AND extrato_id=? FOR UPDATE');$s->execute([$e,$a,$extrato]);$id=$s->fetchColumn();if(!$id)throw new DomainException('Conciliação indisponível.');
   $db->prepare('DELETE FROM conciliacoes_bancarias WHERE id=? AND empresa_id=? AND conta_id=?')->execute([$id,$e,$a]);
   Permissoes::auditar($db,$u,'financeiro.desfazer_conciliacao','empresa='.$e.' conta='.$a.' extrato='.$extrato.' conciliacao='.$id);$db->commit();
  }catch(\Throwable $x){if($db->inTransaction())$db->rollBack();throw $x;}
 }
 public static function conciliados(PDO $c,int $u,int $o,int $e,int $a):array {
  $db=self::banco($c,$u,$o,$e,$a,'financeiro.consultar');$s=$db->prepare('SELECT x.id,x.data_movimento,x.descricao,x.valor,k.tipo,k.movimento_id FROM extratos_importados x JOIN conciliacoes_bancarias k ON k.extrato_id=x.id AND k.empresa_id=x.empresa_id AND k.conta_id=x.conta_id WHERE x.empresa_id=? AND x.conta_id=? ORDER BY x.data_movimento DESC,x.id DESC LIMIT 50');$s->execute([$e,$a]);return $s->fetchAll(PDO::FETCH_ASSOC);
 }
}
