<?php
declare(strict_types=1);
namespace Fulcrum\Nucleo;
use PDO;
use DomainException;
final class MinhaConta {
 public static function executar(PDO $db,int $id,string $versao,string $acao,string $senha,string $codigo,string $nova='',string $segredo='',string $nome='',string $email=''):array {
  $db->beginTransaction();
  try{
   $q=$db->prepare('SELECT senha_hash,versao_sessao FROM usuarios WHERE id=? AND ativo=1 FOR UPDATE');$q->execute([$id]);$u=$q->fetch();
   if(!$u||(string)$u['versao_sessao']!==$versao||!password_verify($senha,$u['senha_hash']))throw new DomainException('Credenciais inválidas.');
   $q=$db->prepare('SELECT segredo_cifrado,ultimo_contador FROM usuarios_mfa WHERE usuario_id=? FOR UPDATE');$q->execute([$id]);$m=$q->fetch();
   if($m){
    $c=Totp::verificar(CofreMfa::decifrar($m['segredo_cifrado'],$id),$codigo,time(),(int)$m['ultimo_contador']);
    if($c===null)throw new DomainException('Código inválido.');
    $db->prepare('UPDATE usuarios_mfa SET ultimo_contador=? WHERE usuario_id=?')->execute([$c,$id]);
   }
   $codigos=[];
   if($acao==='senha'){
    if(strlen($nova)<12||strlen($nova)>72||str_contains($nova,"\0"))throw new DomainException('Senha inválida.');
    $db->prepare('UPDATE usuarios SET senha_hash=? WHERE id=?')->execute([password_hash($nova,PASSWORD_DEFAULT),$id]);
    $db->prepare('DELETE FROM recuperacoes_senha WHERE usuario_id=?')->execute([$id]);
   }elseif($acao==='dados'){
    $nome=trim($nome);$email=mb_strtolower(trim($email));
    if($nome===''||mb_strlen($nome)>180||mb_strlen($email)>190||!filter_var($email,FILTER_VALIDATE_EMAIL))throw new DomainException('Dados inválidos.');
    try{$db->prepare('UPDATE usuarios SET nome=?,email=? WHERE id=?')->execute([$nome,$email,$id]);}
    catch(\PDOException $x){if((int)($x->errorInfo[1]??0)===1062)throw new DomainException('E-mail indisponível.');throw $x;}
    $db->prepare('DELETE FROM recuperacoes_senha WHERE usuario_id=?')->execute([$id]);
   }elseif($acao==='ativar'&&!$m){
    if(strlen($segredo)!==20||($c=Totp::verificar($segredo,$codigo,time()))===null)throw new DomainException('Código inválido.');
    $db->prepare('INSERT INTO usuarios_mfa(usuario_id,segredo_cifrado,ultimo_contador) VALUES(?,?,?)')->execute([$id,CofreMfa::cifrar($segredo,$id),$c]);
    for($j=0;$j<10;$j++){$v=bin2hex(random_bytes(16));$codigos[]=$v;$db->prepare('INSERT INTO mfa_recuperacoes(usuario_id,codigo_hash) VALUES(?,?)')->execute([$id,hash('sha256',$v)]);}
   }elseif($acao==='desativar'&&$m){
    $db->prepare('DELETE FROM usuarios_mfa WHERE usuario_id=?')->execute([$id]);
   }else throw new DomainException('Operação inválida.');
   $db->prepare('UPDATE usuarios SET versao_sessao=versao_sessao+1 WHERE id=?')->execute([$id]);
   Permissoes::auditar($db,$id,'usuario.conta.'.$acao,'Alteração de segurança');
   $db->commit();return $codigos;
  }catch(\Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
 }
}
