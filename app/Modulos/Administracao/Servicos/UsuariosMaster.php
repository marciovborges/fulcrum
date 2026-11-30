<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Administracao\Servicos;
use PDO;
use DomainException;
use Fulcrum\Nucleo\{Permissoes,LimitesUsuarios};
final class UsuariosMaster {
 public static function criar(PDO $central,int $master,int $org,string $nome,string $email,string $senha):int {
  $nome=trim($nome);$email=mb_strtolower(trim($email));
  if($nome===''||mb_strlen($nome)>180||mb_strlen($email)>190||!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($senha)<12||strlen($senha)>72||str_contains($senha,"\0"))throw new DomainException('Dados de usuário inválidos.');
  if(!Permissoes::organizacao($central,$master,$org))throw new DomainException('Acesso negado.');
  $hash=password_hash($senha,PASSWORD_DEFAULT);
  $central->beginTransaction();
  try{
   LimitesUsuarios::reservar($central,$org);
   if(!Permissoes::organizacao($central,$master,$org))throw new DomainException('Acesso negado.');
   try{$central->prepare('INSERT INTO usuarios(nome,email,senha_hash) VALUES(?,?,?)')->execute([$nome,$email,$hash]);}
   catch(\PDOException $x){if((int)($x->errorInfo[1]??0)===1062)throw new DomainException('Não foi possível cadastrar este e-mail.');throw $x;}
   $id=(int)$central->lastInsertId();
   $central->prepare('INSERT INTO usuarios_organizacoes(usuario_id,organizacao_id,administrador) VALUES(?,?,0)')->execute([$id,$org]);
   Permissoes::auditar($central,$master,'usuario.operacional.criar',json_encode([$org,$id],JSON_THROW_ON_ERROR));
   $central->commit();return $id;
  }catch(\Throwable $x){if($central->inTransaction())$central->rollBack();throw $x;}
 }
}
