<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Vendas\Servicos;
use PDO;
use DomainException;
use Fulcrum\Nucleo\Permissoes;
use Fulcrum\Modulos\Financeiro\Servicos\CadastrosBasicos;
final class Rascunhos {
 private static function contexto(PDO $c,int $u,int $o,int $e):PDO {
  [$db,$emp]=CadastrosBasicos::contexto($c,$u,$o,'vendas.editar');
  if(!in_array($e,array_map('intval',array_column($emp,'id')),true))throw new DomainException('Empresa não autorizada.');
  return $db;
 }
 private static function transacao(PDO $db,callable $fn):mixed {
  $db->beginTransaction();try{$r=$fn();$db->commit();return $r;}catch(\Throwable $x){if($db->inTransaction())$db->rollBack();throw $x;}
 }
 private static function bloquear(PDO $db,int $e,int $v):void {
  $s=$db->prepare("SELECT id FROM vendas WHERE empresa_id=? AND id=? AND situacao='RASCUNHO' FOR UPDATE");$s->execute([$e,$v]);
  if(!$s->fetchColumn())throw new DomainException('Rascunho indisponível.');
 }
 public static function criar(PDO $c,int $u,int $o,int $e,?int $cliente,string $origem,string $chave):int {
  if(!in_array($origem,['ERP','PDV'],true)||!preg_match('/^[a-f0-9]{64}$/D',$chave))throw new DomainException('Venda inválida.');
  $db=self::contexto($c,$u,$o,$e);
  return self::transacao($db,function()use($db,$u,$e,$cliente,$origem,$chave){
   if($cliente!==null){$s=$db->prepare('SELECT id FROM pessoas WHERE empresa_id=? AND id=? AND cliente=1 AND ativa=1 FOR UPDATE');$s->execute([$e,$cliente]);if(!$s->fetchColumn())throw new DomainException('Cliente indisponível.');}
   try{$db->prepare('INSERT INTO vendas(empresa_id,pessoa_id,usuario_id,origem,chave) VALUES(?,?,?,?,?)')->execute([$e,$cliente,$u,$origem,$chave]);}
   catch(\PDOException $x){
    if((int)($x->errorInfo[1]??0)!==1062)throw $x;
    $s=$db->prepare('SELECT id,pessoa_id,usuario_id,origem FROM vendas WHERE empresa_id=? AND chave=? FOR UPDATE');$s->execute([$e,$chave]);$anterior=$s->fetch(PDO::FETCH_ASSOC);
    if(!$anterior||(int)$anterior['usuario_id']!==$u||$anterior['origem']!==$origem||($anterior['pessoa_id']===null?null:(int)$anterior['pessoa_id'])!==$cliente)throw new DomainException('Chave de venda em conflito.');
    return (int)$anterior['id'];
   }
   $id=(int)$db->lastInsertId();Permissoes::auditar($db,$u,'vendas.criar',json_encode([$e,$id],JSON_THROW_ON_ERROR));return $id;
  });
 }
 public static function incluir(PDO $c,int $u,int $o,int $e,int $v,string $tipo,int $id,string $q,string $desconto='0',?int $tabela=null):int {
  $db=self::contexto($c,$u,$o,$e);
  if(Calculo::centavos($desconto)>0&&!Permissoes::empresa($c,$u,$o,$e,'vendas.descontar'))throw new DomainException('Desconto não autorizado.');
  return self::transacao($db,function()use($db,$u,$e,$v,$tipo,$id,$q,$desconto,$tabela){
   self::bloquear($db,$e,$v);
   if($tipo==='PRODUTO'){
    $sql='SELECT p.nome,v.preco_varejo AS preco FROM estoque_produtos p JOIN estoque_produtos_empresas v ON v.produto_id=p.id WHERE v.empresa_id=? AND p.id=? AND p.ativo=1 AND p.comercializavel_pdv=1 AND p.vendido_separadamente=1';
    $args=[$e,$id];
    if($tabela!==null){$sql='SELECT p.nome,COALESCE(x.preco,v.preco_varejo) AS preco FROM estoque_produtos p JOIN estoque_produtos_empresas v ON v.produto_id=p.id JOIN estoque_tabelas_precos t ON t.empresa_id=v.empresa_id AND t.id=? AND t.ativo=1 LEFT JOIN estoque_precos x ON x.empresa_id=v.empresa_id AND x.tabela_id=t.id AND x.produto_id=p.id WHERE v.empresa_id=? AND p.id=? AND p.ativo=1 AND p.comercializavel_pdv=1 AND p.vendido_separadamente=1';$args=[$tabela,$e,$id];}
   }elseif($tipo==='SERVICO'&&$tabela===null){$sql='SELECT nome,preco FROM estoque_servicos WHERE empresa_id=? AND id=? AND ativo=1 AND comercializavel_pdv=1';$args=[$e,$id];}
   else throw new DomainException('Tipo ou tabela inválida.');
   $s=$db->prepare($sql);$s->execute($args);$item=$s->fetch(PDO::FETCH_ASSOC);if(!$item)throw new DomainException('Item indisponível.');
   $total=Calculo::item($q,(string)$item['preco'],$desconto);
   $db->prepare('INSERT INTO vendas_itens(empresa_id,venda_id,produto_id,servico_id,descricao,quantidade,preco_unitario,desconto,total) VALUES(?,?,?,?,?,?,?,?,?)')->execute([$e,$v,$tipo==='PRODUTO'?$id:null,$tipo==='SERVICO'?$id:null,$item['nome'],$q,$item['preco'],$desconto,$total]);
   $novo=(int)$db->lastInsertId();Permissoes::auditar($db,$u,'vendas.item.incluir',json_encode([$e,$v,$novo],JSON_THROW_ON_ERROR));return $novo;
  });
 }
 public static function identificarCliente(PDO $c,int $u,int $o,int $e,int $v,?int $cliente):void {
  $db=self::contexto($c,$u,$o,$e);
  self::transacao($db,function()use($db,$u,$e,$v,$cliente){
   self::bloquear($db,$e,$v);
   if($cliente!==null){$s=$db->prepare('SELECT id FROM pessoas WHERE empresa_id=? AND id=? AND cliente=1 AND ativa=1 FOR UPDATE');$s->execute([$e,$cliente]);if(!$s->fetchColumn())throw new DomainException('Cliente indisponível.');}
   $db->prepare('UPDATE vendas SET pessoa_id=? WHERE empresa_id=? AND id=?')->execute([$cliente,$e,$v]);
   Permissoes::auditar($db,$u,'vendas.cliente.alterar',json_encode([$e,$v,$cliente],JSON_THROW_ON_ERROR));
  });
 }
 public static function excluir(PDO $c,int $u,int $o,int $e,int $v,int $id):void {
  $db=self::contexto($c,$u,$o,$e);
  self::transacao($db,function()use($db,$u,$e,$v,$id){self::bloquear($db,$e,$v);$s=$db->prepare('DELETE FROM vendas_itens WHERE empresa_id=? AND venda_id=? AND id=?');$s->execute([$e,$v,$id]);if($s->rowCount()!==1)throw new DomainException('Item inexistente.');Permissoes::auditar($db,$u,'vendas.item.excluir',json_encode([$e,$v,$id],JSON_THROW_ON_ERROR));});
 }
 public static function consultar(PDO $c,int $u,int $o,int $e,int $v):array {
  $db=self::contexto($c,$u,$o,$e);
  $s=$db->prepare('SELECT * FROM vendas WHERE empresa_id=? AND id=?');$s->execute([$e,$v]);$venda=$s->fetch(PDO::FETCH_ASSOC);
  if(!$venda)throw new DomainException('Venda inexistente.');
  $s=$db->prepare('SELECT * FROM vendas_itens WHERE empresa_id=? AND venda_id=? ORDER BY id');$s->execute([$e,$v]);
  $itens=$s->fetchAll(PDO::FETCH_ASSOC);$total=0;
  foreach($itens as $item){$total+=Calculo::centavos((string)$item['total']);if($total>999999999999999)throw new DomainException('Total fora do limite.');}
  return ['venda'=>$venda,'itens'=>$itens,'total'=>Calculo::decimal($total)];
 }
 public static function alterar(PDO $c,int $u,int $o,int $e,int $v,int $id,string $q,string $desconto):void {
  $db=self::contexto($c,$u,$o,$e);
  if(Calculo::centavos($desconto)>0&&!Permissoes::empresa($c,$u,$o,$e,'vendas.descontar'))throw new DomainException('Desconto não autorizado.');
  self::transacao($db,function()use($db,$u,$e,$v,$id,$q,$desconto){
   self::bloquear($db,$e,$v);
   $s=$db->prepare('SELECT preco_unitario FROM vendas_itens WHERE empresa_id=? AND venda_id=? AND id=? FOR UPDATE');$s->execute([$e,$v,$id]);$preco=$s->fetchColumn();
   if($preco===false)throw new DomainException('Item inexistente.');
   $total=Calculo::item($q,(string)$preco,$desconto);
   $db->prepare('UPDATE vendas_itens SET quantidade=?,desconto=?,total=? WHERE empresa_id=? AND venda_id=? AND id=?')->execute([$q,$desconto,$total,$e,$v,$id]);
   Permissoes::auditar($db,$u,'vendas.item.alterar',json_encode([$e,$v,$id,$q,$desconto],JSON_THROW_ON_ERROR));
  });
 }
 public static function cancelar(PDO $c,int $u,int $o,int $e,int $v):void {
  $db=self::contexto($c,$u,$o,$e);
  self::transacao($db,function()use($db,$u,$e,$v){
   self::bloquear($db,$e,$v);
   $db->prepare("UPDATE vendas SET situacao='CANCELADA' WHERE empresa_id=? AND id=?")->execute([$e,$v]);
   Permissoes::auditar($db,$u,'vendas.rascunho.cancelar',json_encode([$e,$v],JSON_THROW_ON_ERROR));
  });
 }
 public static function listar(PDO $c,int $u,int $o,int $e,string $situacao='RASCUNHO',int $antes=0):array {
  $db=self::contexto($c,$u,$o,$e);
  if(!in_array($situacao,['RASCUNHO','FINALIZADA','CANCELADA'],true)||$antes<0)throw new DomainException('Filtro inválido.');
  $sql='SELECT v.*,p.nome AS cliente FROM vendas v LEFT JOIN pessoas p ON p.id=v.pessoa_id AND p.empresa_id=v.empresa_id WHERE v.empresa_id=? AND v.situacao=?';
  $args=[$e,$situacao];if($antes){$sql.=' AND v.id<?';$args[]=$antes;}
  $s=$db->prepare($sql.' ORDER BY v.id DESC LIMIT 100');$s->execute($args);return $s->fetchAll(PDO::FETCH_ASSOC);
 }
}
