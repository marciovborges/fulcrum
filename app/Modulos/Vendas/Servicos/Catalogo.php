<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Vendas\Servicos;
use PDO;
use DomainException;
use Fulcrum\Modulos\Financeiro\Servicos\CadastrosBasicos;
final class Catalogo {
 public static function porCodigo(PDO $c,int $u,int $o,int $e,string $codigo):int {
  [$db,$emp]=CadastrosBasicos::contexto($c,$u,$o,'vendas.editar');
  if(!in_array($e,array_map('intval',array_column($emp,'id')),true))throw new DomainException('Empresa não autorizada.');
  $codigo=trim($codigo);
  if($codigo===''||!mb_check_encoding($codigo,'UTF-8')||mb_strlen($codigo)>180)throw new DomainException('Código inválido.');
  $s=$db->prepare('SELECT p.id FROM estoque_produtos p JOIN estoque_produtos_empresas v ON v.produto_id=p.id WHERE v.empresa_id=? AND p.ativo=1 AND p.comercializavel_pdv=1 AND p.vendido_separadamente=1 AND p.codigo_barras=? LIMIT 2');
  $s->execute([$e,$codigo]);$ids=$s->fetchAll(PDO::FETCH_COLUMN);
  if(count($ids)!==1)throw new DomainException(count($ids)?'Código ambíguo.':'Produto não encontrado.');
  return (int)$ids[0];
 }
 public static function pesquisar(PDO $c,int $u,int $o,int $e,string $tipo,string $busca='',int $apos=0):array {
  [$db,$emp]=CadastrosBasicos::contexto($c,$u,$o,'vendas.editar');
  if(!in_array($e,array_map('intval',array_column($emp,'id')),true))throw new DomainException('Empresa não autorizada.');
  $busca=trim($busca);
  if(mb_strlen($busca)>180||$apos<0)throw new DomainException('Pesquisa inválida.');
  $termo='%'.strtr($busca,['!'=>'!!','%'=>'!%','_'=>'!_']).'%';
  if($tipo==='PRODUTO'){
   $sql="SELECT p.id,p.nome,p.codigo_referencia,p.codigo_barras,v.preco_varejo AS preco FROM estoque_produtos p JOIN estoque_produtos_empresas v ON v.produto_id=p.id WHERE v.empresa_id=? AND p.id>? AND p.ativo=1 AND p.comercializavel_pdv=1 AND p.vendido_separadamente=1 AND (p.nome LIKE ? ESCAPE '!' OR p.codigo_referencia LIKE ? ESCAPE '!' OR p.codigo_barras LIKE ? ESCAPE '!' OR CAST(p.id AS CHAR)=?) ORDER BY p.id LIMIT 100";
   $args=[$e,$apos,$termo,$termo,$termo,$busca];
  }elseif($tipo==='SERVICO'){
   $sql="SELECT id,nome,preco FROM estoque_servicos WHERE empresa_id=? AND id>? AND ativo=1 AND comercializavel_pdv=1 AND (nome LIKE ? ESCAPE '!' OR CAST(id AS CHAR)=?) ORDER BY id LIMIT 100";
   $args=[$e,$apos,$termo,$busca];
  }else throw new DomainException('Tipo inválido.');
  $s=$db->prepare($sql);$s->execute($args);return $s->fetchAll(PDO::FETCH_ASSOC);
 }
}
