<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Vendas\Servicos;
use PDO;
use DomainException;
use Fulcrum\Nucleo\Permissoes;
use Fulcrum\Modulos\Financeiro\Servicos\CadastrosBasicos;
final class Configuracoes {
 public static function pdv(PDO $c,int $u,int $o,int $e,int $local,int $categoria):void {
  [$db,$emp]=CadastrosBasicos::contexto($c,$u,$o,'cadastros.editar');
  if(!in_array($e,array_map('intval',array_column($emp,'id')),true)||!Permissoes::empresa($c,$u,$o,$e,'financeiro.editar')||!Permissoes::empresa($c,$u,$o,$e,'estoque.movimentar'))throw new DomainException('Configuração não autorizada.');
  $db->beginTransaction();
  try{
   $s=$db->prepare('SELECT id FROM empresas WHERE id=? AND ativa=1 FOR UPDATE');$s->execute([$e]);if(!$s->fetchColumn())throw new DomainException('Empresa indisponível.');
   $s=$db->prepare('SELECT id FROM estoque_locais WHERE empresa_id=? AND id=? AND ativo=1 FOR UPDATE');$s->execute([$e,$local]);if(!$s->fetchColumn())throw new DomainException('Local indisponível.');
   $s=$db->prepare("SELECT id FROM categorias_financeiras WHERE empresa_id=? AND id=? AND ativa=1 AND natureza='RECEITA' AND tipo_categoria='ANALITICA' FOR UPDATE");$s->execute([$e,$categoria]);if(!$s->fetchColumn())throw new DomainException('Categoria indisponível.');
   $db->prepare('INSERT INTO vendas_pdv_parametros(empresa_id,local_id,categoria_id) VALUES(?,?,?) ON DUPLICATE KEY UPDATE local_id=VALUES(local_id),categoria_id=VALUES(categoria_id)')->execute([$e,$local,$categoria]);
   Permissoes::auditar($db,$u,'vendas.configurar_pdv',json_encode(['empresa'=>$e,'local'=>$local,'categoria'=>$categoria],JSON_THROW_ON_ERROR));
   $db->commit();
  }catch(\Throwable $x){if($db->inTransaction())$db->rollBack();throw $x;}
 }
 public static function consumidor(PDO $c,int $u,int $o,int $e,int $p):void {
  [$db,$emp]=CadastrosBasicos::contexto($c,$u,$o,'cadastros.editar');
  if(!in_array($e,array_map('intval',array_column($emp,'id')),true)||!Permissoes::empresa($c,$u,$o,$e,'financeiro.editar'))throw new DomainException('Configuração não autorizada.');
  $db->beginTransaction();
  try{
   $s=$db->prepare('SELECT id FROM empresas WHERE id=? AND ativa=1 FOR UPDATE');$s->execute([$e]);if(!$s->fetchColumn())throw new DomainException('Empresa indisponível.');
   $s=$db->prepare('SELECT id FROM pessoas WHERE empresa_id=? AND id=? AND ativa=1 AND cliente=1 FOR UPDATE');$s->execute([$e,$p]);if(!$s->fetchColumn())throw new DomainException('Consumidor indisponível.');
   $db->prepare('INSERT INTO vendas_configuracoes(empresa_id,consumidor_id) VALUES(?,?) ON DUPLICATE KEY UPDATE consumidor_id=VALUES(consumidor_id)')->execute([$e,$p]);
   Permissoes::auditar($db,$u,'vendas.configurar_consumidor',json_encode(['empresa'=>$e,'consumidor'=>$p],JSON_THROW_ON_ERROR));
   $db->commit();
  }catch(\Throwable $x){if($db->inTransaction())$db->rollBack();throw $x;}
 }
}
