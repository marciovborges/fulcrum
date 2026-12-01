<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Administracao\Servicos;
use PDO;
use DomainException;
use Fulcrum\Nucleo\{ContextoEmpresa,Permissoes};
final class PerfisOperacionais {
 private static function banco(PDO $c,int $u,int $o):PDO {
  if(!Permissoes::organizacao($c,$u,$o))throw new DomainException('Acesso negado.');
  return ContextoEmpresa::banco($c,$u,$o);
 }
 public static function listar(PDO $c,int $u,int $o):array {
  return self::banco($c,$u,$o)->query('SELECT id,nome FROM perfis ORDER BY nome,id')->fetchAll(PDO::FETCH_ASSOC);
 }
 public static function consultar(PDO $c,int $u,int $o,int $id):array {
  $db=self::banco($c,$u,$o);$q=$db->prepare('SELECT nome FROM perfis WHERE id=?');$q->execute([$id]);$nome=$q->fetchColumn();if($nome===false)throw new DomainException('Perfil inexistente.');
  $q=$db->prepare('SELECT permissao FROM perfis_permissoes WHERE perfil_id=?');$q->execute([$id]);return ['nome'=>$nome,'permissoes'=>$q->fetchAll(PDO::FETCH_COLUMN)];
 }
 public static function salvar(PDO $c,int $u,int $o,int $id,string $nome,array $permissoes):int {
  $nome=trim($nome);if($id<0||$nome===''||mb_strlen($nome)>100)throw new DomainException('Perfil inválido.');
  $validas=[];foreach(PermissoesIndividuais::CATALOGO as $acoes)$validas+=$acoes;
  foreach($permissoes as $p)if(!is_string($p)||!isset($validas[$p]))throw new DomainException('Permissão inválida.');
  $db=self::banco($c,$u,$o);$db->beginTransaction();
  try{
   if($id===0){$db->prepare('INSERT INTO perfis(nome) VALUES(?)')->execute([$nome]);$id=(int)$db->lastInsertId();}
   else{$q=$db->prepare('SELECT id FROM perfis WHERE id=? FOR UPDATE');$q->execute([$id]);if(!$q->fetchColumn())throw new DomainException('Perfil inexistente.');$db->prepare('UPDATE perfis SET nome=? WHERE id=?')->execute([$nome,$id]);}
   $q=$db->prepare('SELECT permissao FROM perfis_permissoes WHERE perfil_id=? ORDER BY permissao');$q->execute([$id]);$antes=$q->fetchAll(PDO::FETCH_COLUMN);
   $q=$db->prepare('DELETE FROM perfis_permissoes WHERE perfil_id=? AND permissao=?');foreach(array_keys($validas) as $p)$q->execute([$id,$p]);
   $q=$db->prepare('INSERT INTO perfis_permissoes(perfil_id,permissao) VALUES(?,?)');foreach(array_unique($permissoes) as $p)$q->execute([$id,$p]);
   $q=$db->prepare('SELECT permissao FROM perfis_permissoes WHERE perfil_id=? ORDER BY permissao');$q->execute([$id]);$depois=$q->fetchAll(PDO::FETCH_COLUMN);
   $adicionadas=array_values(array_diff($depois,$antes));$removidas=array_values(array_diff($antes,$depois));
   Permissoes::auditar($db,$u,'perfil.operacional.salvar',json_encode(['perfil'=>$id,'adicionadas'=>count($adicionadas),'removidas'=>count($removidas)],JSON_THROW_ON_ERROR));
   foreach(['ADICIONADA'=>$adicionadas,'REMOVIDA'=>$removidas] as $tipo=>$lista)foreach($lista as $p)
    Permissoes::auditar($db,$u,'perfil.operacional.salvar',json_encode(['perfil'=>$id,'alteracao'=>$tipo,'permissao'=>$p],JSON_THROW_ON_ERROR));
   $db->commit();return $id;
  }catch(\Throwable $x){if($db->inTransaction())$db->rollBack();throw $x;}
 }
}
