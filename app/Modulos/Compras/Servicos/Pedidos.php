<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Compras\Servicos;
use PDO;
use DomainException;
use Fulcrum\Nucleo\Permissoes;
use Fulcrum\Modulos\Financeiro\Servicos\CadastrosBasicos;
use Fulcrum\Modulos\Estoque\Servicos\PoliticaSaldo;
final class Pedidos {
 private static function contexto(PDO $c,int $u,int $o,int $empresa,string $permissao):PDO {
  [$db,$emp]=CadastrosBasicos::contexto($c,$u,$o,$permissao);
  if(!in_array($empresa,array_map('intval',array_column($emp,'id')),true))throw new DomainException('Empresa não autorizada.');
  return $db;
 }
 public static function listar(PDO $c,int $u,int $o,int $empresa,int $apos=0):array {
  $db=self::contexto($c,$u,$o,$empresa,'compras.consultar');
  $s=$db->prepare('SELECT p.*,f.nome AS fornecedor FROM compras_pedidos p JOIN pessoas f ON f.id=p.fornecedor_id AND f.empresa_id=p.empresa_id WHERE p.empresa_id=? AND p.id>? ORDER BY p.id LIMIT 200');
  $s->execute([$empresa,$apos]);return $s->fetchAll(PDO::FETCH_ASSOC);
 }
 public static function criar(PDO $c,int $u,int $o,int $empresa,int $fornecedor,array $itens,string $obs=''):int {
  if(!array_is_list($itens)||count($itens)<1||count($itens)>200||mb_strlen($obs)>1000)throw new DomainException('Pedido inválido.');
  $vistos=[];
  foreach($itens as $i){
   if(!is_array($i)||!is_int($i['produto']??null)||$i['produto']<1||isset($vistos[$i['produto']])||!is_string($i['quantidade']??null)||PoliticaSaldo::unidades($i['quantidade'])<=0||!is_string($i['custo']??null)||!preg_match('/^[0-9]{1,12}(?:\.[0-9]{1,6})?$/D',$i['custo']))throw new DomainException('Item inválido ou duplicado.');
   $vistos[$i['produto']]=true;
  }
  $db=self::contexto($c,$u,$o,$empresa,'compras.editar');
  $db->beginTransaction();
  try{
   $s=$db->prepare('SELECT id FROM empresas WHERE id=? AND ativa=1 FOR UPDATE');$s->execute([$empresa]);if(!$s->fetchColumn())throw new DomainException('Empresa indisponível.');
   $s=$db->prepare('SELECT id FROM pessoas WHERE empresa_id=? AND id=? AND ativa=1 AND fornecedor=1 FOR UPDATE');$s->execute([$empresa,$fornecedor]);if(!$s->fetchColumn())throw new DomainException('Fornecedor indisponível.');
   $db->prepare('INSERT INTO compras_pedidos(empresa_id,fornecedor_id,usuario_id,observacoes) VALUES(?,?,?,?)')->execute([$empresa,$fornecedor,$u,$obs]);
   $id=(int)$db->lastInsertId();
   foreach($itens as $i){
    $s=$db->prepare('SELECT p.id FROM estoque_produtos p JOIN estoque_produtos_empresas v ON v.produto_id=p.id WHERE v.empresa_id=? AND p.id=? AND p.ativo=1 AND p.movimenta_estoque=1 FOR UPDATE');$s->execute([$empresa,$i['produto']]);if(!$s->fetchColumn())throw new DomainException('Produto indisponível.');
    $db->prepare('INSERT INTO compras_itens(empresa_id,pedido_id,produto_id,quantidade,custo_unitario) VALUES(?,?,?,?,?)')->execute([$empresa,$id,$i['produto'],PoliticaSaldo::decimal(PoliticaSaldo::unidades($i['quantidade'])),$i['custo']]);
   }
   Permissoes::auditar($db,$u,'compras.criar','empresa='.$empresa.' pedido='.$id);
   $db->commit();return $id;
  }catch(\Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
 }
 public static function alterarSituacao(PDO $c,int $u,int $o,int $empresa,int $id,string $situacao):void {
  if(!in_array($situacao,['APROVADO','CANCELADO'],true))throw new DomainException('Situação inválida.');
  $db=self::contexto($c,$u,$o,$empresa,$situacao==='APROVADO'?'compras.aprovar':'compras.editar');
  $db->beginTransaction();
  try{
   $s=$db->prepare('SELECT id FROM empresas WHERE id=? AND ativa=1 FOR UPDATE');$s->execute([$empresa]);if(!$s->fetchColumn())throw new DomainException('Empresa indisponível.');
   $s=$db->prepare('SELECT situacao FROM compras_pedidos WHERE empresa_id=? AND id=? FOR UPDATE');$s->execute([$empresa,$id]);$anterior=$s->fetchColumn();
   if($situacao==='APROVADO'?$anterior!=='RASCUNHO':!in_array($anterior,['RASCUNHO','APROVADO'],true))throw new DomainException('Transição não permitida.');
   $db->prepare('UPDATE compras_pedidos SET situacao=? WHERE empresa_id=? AND id=?')->execute([$situacao,$empresa,$id]);
   Permissoes::auditar($db,$u,'compras.situacao','empresa='.$empresa.' pedido='.$id.' '.$anterior.'->'.$situacao);
   $db->commit();
  }catch(\Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
 }
}
