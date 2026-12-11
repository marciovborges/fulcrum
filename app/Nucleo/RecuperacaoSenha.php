<?php
declare(strict_types=1);
namespace Fulcrum\Nucleo;
use PDO;
use DomainException;
final class RecuperacaoSenha {
 public static function emitir(PDO $db,string $email):?string {
  $email=mb_strtolower(trim($email));
  if(strlen($email)>190||!filter_var($email,FILTER_VALIDATE_EMAIL))return null;
  $db->beginTransaction();
  try{
   $q=$db->prepare('SELECT id FROM usuarios WHERE email=? AND ativo=1 FOR UPDATE');$q->execute([$email]);$id=$q->fetchColumn();
   if(!$id){$db->commit();return null;}
   $q=$db->prepare('SELECT 1 FROM recuperacoes_senha WHERE usuario_id=? AND criado_em>UTC_TIMESTAMP()-INTERVAL 5 MINUTE');$q->execute([$id]);
   if($q->fetchColumn()){$db->commit();return null;}
   $token=bin2hex(random_bytes(32));$hash=hash('sha256',$token);
   $db->prepare('DELETE FROM recuperacoes_senha WHERE usuario_id=?')->execute([$id]);
   $db->prepare('INSERT INTO recuperacoes_senha(usuario_id,token_hash,expira_em,criado_em) VALUES(?,?,UTC_TIMESTAMP()+INTERVAL 30 MINUTE,UTC_TIMESTAMP())')->execute([$id,$hash]);
   $db->commit();return $token;
  }catch(\Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
 }
 public static function redefinir(PDO $db,string $token,string $senha):void {
  if(!preg_match('/^[a-f0-9]{64}$/D',$token)||strlen($senha)<12||strlen($senha)>72||str_contains($senha,"\0"))throw new DomainException('Dados inválidos.');
  $hash=hash('sha256',$token);
  $q=$db->prepare('SELECT usuario_id FROM recuperacoes_senha WHERE token_hash=?');$q->execute([$hash]);$id=$q->fetchColumn();if(!$id)throw new DomainException('Token inválido ou expirado.');
  $novo=password_hash($senha,PASSWORD_DEFAULT);
  $db->beginTransaction();
  try{
   $q=$db->prepare('SELECT id FROM usuarios WHERE id=? AND ativo=1 FOR UPDATE');$q->execute([$id]);if(!$q->fetchColumn())throw new DomainException('Token inválido ou expirado.');
   $q=$db->prepare('SELECT 1 FROM recuperacoes_senha WHERE usuario_id=? AND token_hash=? AND expira_em>UTC_TIMESTAMP() FOR UPDATE');$q->execute([$id,$hash]);if(!$q->fetchColumn())throw new DomainException('Token inválido ou expirado.');
   $db->prepare('UPDATE usuarios SET senha_hash=?,versao_sessao=versao_sessao+1 WHERE id=?')->execute([$novo,$id]);
   $db->prepare('DELETE FROM recuperacoes_senha WHERE usuario_id=?')->execute([$id]);
   Permissoes::auditar($db,(int)$id,'usuario.recuperacao_senha','Senha redefinida');
   $db->commit();
  }catch(\Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
 }
}
