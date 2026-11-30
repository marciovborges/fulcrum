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
   $db->prepare('INSERT INTO vendas(empresa_id,pessoa_id,usuario_id,origem,chave) VALUES(?,?,?,?,?)')->execute([$e,$cliente,$u,$origem,$chave]);
   $id=(int)$db->lastInsertId();Permissoes::auditar($db,$u,'vendas.criar',json_encode([$e,$id],JSON_THROW_ON_ERROR));return $id;
  });
 }
 public static function incluir(PDO $c,int $u,int $o,int $e,int $v,string $tipo,int $id,string $q,string $desconto='0',?int $tabela=null):int {
  $db=self::contexto($c,$u,$o,$e);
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
 public static function excluir(PDO $c,int $u,int $o,int $e,int $v,int $id):void {
  $db=self::contexto($c,$u,$o,$e);
  self::transacao($db,function()use($db,$u,$e,$v,$id){self::bloquear($db,$e,$v);$s=$db->prepare('DELETE FROM vendas_itens WHERE empresa_id=? AND venda_id=? AND id=?');$s->execute([$e,$v,$id]);if($s->rowCount()!==1)throw new DomainException('Item inexistente.');Permissoes::auditar($db,$u,'vendas.item.excluir',json_encode([$e,$v,$id],JSON_THROW_ON_ERROR));});
 }
}
