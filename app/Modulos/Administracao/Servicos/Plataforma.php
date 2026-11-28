<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Administracao\Servicos;
use PDO;
use DomainException;
use Fulcrum\Nucleo\Permissoes;
final class Plataforma {
 public static function consultar(PDO $db,int $u):array {
  if(!Permissoes::plataforma($db,$u))throw new DomainException('Acesso restrito à administração da plataforma.');
  return ['organizacoes'=>$db->query('SELECT id,nome,identificador,ativa FROM organizacoes ORDER BY nome,id')->fetchAll(PDO::FETCH_ASSOC),'planos'=>$db->query('SELECT id,nome,limite_empresas,limite_usuarios,mensalidade,ativo FROM planos ORDER BY nome,id')->fetchAll(PDO::FETCH_ASSOC),'assinaturas'=>$db->query('SELECT a.id,o.nome organizacao,p.nome plano,a.inicio,a.fim,a.estado FROM assinaturas a JOIN organizacoes o ON o.id=a.organizacao_id JOIN planos p ON p.id=a.plano_id ORDER BY a.id DESC LIMIT 200')->fetchAll(PDO::FETCH_ASSOC)];
 }
}
