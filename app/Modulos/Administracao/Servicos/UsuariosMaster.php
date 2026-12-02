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
 public static function listar(PDO $central,int $master,int $org,int $apos=0):array {
  if($apos<0||!Permissoes::organizacao($central,$master,$org))throw new DomainException('Acesso negado.');
  $s=$central->prepare('SELECT u.id,u.nome,u.email,u.ativo AS identidade_ativa,v.ativo,v.administrador FROM usuarios_organizacoes v JOIN usuarios u ON u.id=v.usuario_id WHERE v.organizacao_id=? AND u.id>? ORDER BY u.id LIMIT 100');
  $s->execute([$org,$apos]);return $s->fetchAll(PDO::FETCH_ASSOC);
 }
 public static function paginar(PDO $central,int $master,int $org,string $busca='',string $situacao='',int $pagina=1):array {
  if(!Permissoes::organizacao($central,$master,$org))throw new DomainException('Acesso negado.');
  if(!mb_check_encoding($busca,'UTF-8')||mb_strlen($busca)>190||!in_array($situacao,['','1','0'],true)||$pagina<1||$pagina>100000)throw new DomainException('Filtro inválido.');
  $sql=' FROM usuarios_organizacoes v JOIN usuarios u ON u.id=v.usuario_id WHERE v.organizacao_id=?';$args=[$org];
  if(trim($busca)!==''){$sql.=' AND (CONVERT(u.nome USING utf8mb4) COLLATE utf8mb4_unicode_ci LIKE CONCAT(CHAR(37),REPLACE(REPLACE(REPLACE(CONVERT(? USING utf8mb4),CHAR(33),CHAR(33,33)),CHAR(37),CHAR(33,37)),CHAR(95),CHAR(33,95)),CHAR(37)) COLLATE utf8mb4_unicode_ci ESCAPE CHAR(33) OR CONVERT(u.email USING utf8mb4) COLLATE utf8mb4_unicode_ci LIKE CONCAT(CHAR(37),REPLACE(REPLACE(REPLACE(CONVERT(? USING utf8mb4),CHAR(33),CHAR(33,33)),CHAR(37),CHAR(33,37)),CHAR(95),CHAR(33,95)),CHAR(37)) COLLATE utf8mb4_unicode_ci ESCAPE CHAR(33))';$args[]=trim($busca);$args[]=trim($busca);}
  if($situacao!=='')$sql.=$situacao==='1'?' AND v.ativo=1 AND u.ativo=1':' AND (v.ativo=0 OR u.ativo=0)';
  $s=$central->prepare('SELECT COUNT(*)'.$sql);$s->execute($args);$total=(int)$s->fetchColumn();
  $pagina=min($pagina,max(1,(int)ceil($total/50)));
  $s=$central->prepare('SELECT u.id,u.nome,u.email,u.ativo AS identidade_ativa,v.ativo,v.administrador'.$sql.' ORDER BY u.nome,u.id LIMIT 50 OFFSET '.(($pagina-1)*50));$s->execute($args);
  return ['registros'=>$s->fetchAll(PDO::FETCH_ASSOC),'total'=>$total,'pagina'=>$pagina,'limite'=>50];
 }
 public static function alterarEstado(PDO $central,int $master,int $org,int $alvo,bool $ativo):void {
  if(!Permissoes::organizacao($central,$master,$org))throw new DomainException('Acesso negado.');
  $central->beginTransaction();
  try{
   Limites::bloquear($central,$org);
   if(!Permissoes::organizacao($central,$master,$org))throw new DomainException('Acesso negado.');
   $s=$central->prepare('SELECT v.ativo,v.administrador,u.ativo AS identidade_ativa FROM usuarios_organizacoes v JOIN usuarios u ON u.id=v.usuario_id WHERE v.organizacao_id=? AND v.usuario_id=? FOR UPDATE');$s->execute([$org,$alvo]);$v=$s->fetch(PDO::FETCH_ASSOC);
   if(!$v||(int)$v['administrador']===1)throw new DomainException('Usuário indisponível para alteração.');
   if((bool)$v['ativo']!==$ativo){
    if($ativo){if(!(int)$v['identidade_ativa'])throw new DomainException('Identidade indisponível.');LimitesUsuarios::reservar($central,$org);}
    $central->prepare('UPDATE usuarios_organizacoes SET ativo=? WHERE organizacao_id=? AND usuario_id=?')->execute([(int)$ativo,$org,$alvo]);
    Permissoes::auditar($central,$master,'usuario.operacional.estado',json_encode([$org,$alvo,$ativo],JSON_THROW_ON_ERROR));
   }
   $central->commit();
  }catch(\Throwable $x){if($central->inTransaction())$central->rollBack();throw $x;}
 }
 public static function vincularEmpresa(PDO $central,int $master,int $org,int $alvo,int $empresa,array $perfis):void {
  if(!Permissoes::organizacao($central,$master,$org))throw new DomainException('Acesso negado.');
  foreach($perfis as $p)if(!is_int($p)||$p<1)throw new DomainException('Perfil inválido.');
  $perfis=array_values(array_unique($perfis));if(count($perfis)>100)throw new DomainException('Perfis em excesso.');
  $db=\Fulcrum\Nucleo\ContextoEmpresa::banco($central,$master,$org);
  $central->beginTransaction();
  try{
   Limites::bloquear($central,$org);
   if(!Permissoes::organizacao($central,$master,$org))throw new DomainException('Acesso negado.');
   $q=$central->prepare('SELECT 1 FROM usuarios_organizacoes v JOIN usuarios u ON u.id=v.usuario_id WHERE v.organizacao_id=? AND v.usuario_id=? AND v.ativo=1 AND v.administrador=0 AND u.ativo=1');$q->execute([$org,$alvo]);if(!$q->fetchColumn())throw new DomainException('Usuário operacional indisponível.');
   $db->beginTransaction();
   $q=$db->prepare('SELECT id FROM empresas WHERE id=? AND ativa=1 FOR UPDATE');$q->execute([$empresa]);if(!$q->fetchColumn())throw new DomainException('Empresa indisponível.');
   $q=$db->prepare('SELECT id FROM perfis WHERE id=?');foreach($perfis as $p){$q->execute([$p]);if(!$q->fetchColumn())throw new DomainException('Perfil inexistente.');}
   $db->prepare('INSERT INTO usuarios_empresas(usuario_id,empresa_id,ativo) VALUES(?,?,1) ON DUPLICATE KEY UPDATE ativo=1')->execute([$alvo,$empresa]);
   $db->prepare('DELETE FROM usuarios_empresas_perfis WHERE usuario_id=? AND empresa_id=?')->execute([$alvo,$empresa]);
   $q=$db->prepare('INSERT INTO usuarios_empresas_perfis(usuario_id,empresa_id,perfil_id) VALUES(?,?,?)');foreach($perfis as $p)$q->execute([$alvo,$empresa,$p]);
   Permissoes::auditar($db,$master,'usuario.operacional.vincular',json_encode([$alvo,$empresa,count($perfis)],JSON_THROW_ON_ERROR));
   $db->commit();$central->commit();
  }catch(\Throwable $x){if($db->inTransaction())$db->rollBack();if($central->inTransaction())$central->rollBack();throw $x;}
 }
 public static function desvincularEmpresa(PDO $central,int $master,int $org,int $alvo,int $empresa):void {
  if(!Permissoes::organizacao($central,$master,$org))throw new DomainException('Acesso negado.');
  $db=\Fulcrum\Nucleo\ContextoEmpresa::banco($central,$master,$org);
  $central->beginTransaction();
  try{
   Limites::bloquear($central,$org);
   if(!Permissoes::organizacao($central,$master,$org))throw new DomainException('Acesso negado.');
   $q=$central->prepare('SELECT 1 FROM usuarios_organizacoes WHERE organizacao_id=? AND usuario_id=? AND administrador=0');$q->execute([$org,$alvo]);if(!$q->fetchColumn())throw new DomainException('Usuário indisponível.');
   $db->beginTransaction();
   $q=$db->prepare('UPDATE usuarios_empresas SET ativo=0 WHERE usuario_id=? AND empresa_id=? AND ativo=1');$q->execute([$alvo,$empresa]);
   if($q->rowCount()!==1)throw new DomainException('Vínculo ativo inexistente.');
   $q=$db->prepare('DELETE FROM usuarios_empresas_perfis WHERE usuario_id=? AND empresa_id=?');$q->execute([$alvo,$empresa]);$perfisRemovidos=$q->rowCount();
   $q=$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='usuarios_empresas_permissoes'");
   $excecoesRemovidas=0;
   if((int)$q->fetchColumn()===1){
    $q=$db->prepare('DELETE FROM usuarios_empresas_permissoes WHERE usuario_id=? AND empresa_id=?');$q->execute([$alvo,$empresa]);$excecoesRemovidas=$q->rowCount();
   }
   Permissoes::auditar($db,$master,'usuario.operacional.desvincular',json_encode(['usuario'=>$alvo,'empresa'=>$empresa,'perfis_removidos'=>$perfisRemovidos,'excecoes_removidas'=>$excecoesRemovidas],JSON_THROW_ON_ERROR));
   $db->commit();$central->commit();
  }catch(\Throwable $x){if($db->inTransaction())$db->rollBack();if($central->inTransaction())$central->rollBack();throw $x;}
 }
 public static function editar(PDO $central,int $master,int $org,int $alvo,string $nome,string $email):void {
  $nome=trim($nome);$email=mb_strtolower(trim($email));
  if($nome===''||mb_strlen($nome)>180||mb_strlen($email)>190||!filter_var($email,FILTER_VALIDATE_EMAIL))throw new DomainException('Dados inválidos.');
  if(!Permissoes::organizacao($central,$master,$org))throw new DomainException('Acesso negado.');
  $central->beginTransaction();
  try{
   Limites::bloquear($central,$org);
   if(!Permissoes::organizacao($central,$master,$org))throw new DomainException('Acesso negado.');
   $q=$central->prepare('SELECT u.id FROM usuarios u JOIN usuarios_organizacoes v ON v.usuario_id=u.id WHERE u.id=? AND v.organizacao_id=? AND v.administrador=0 AND u.administrador_plataforma=0 FOR UPDATE');$q->execute([$alvo,$org]);if(!$q->fetchColumn())throw new DomainException('Usuário indisponível.');
   $q=$central->prepare('SELECT organizacao_id FROM usuarios_organizacoes WHERE usuario_id=? FOR UPDATE');$q->execute([$alvo]);if(count($q->fetchAll(PDO::FETCH_COLUMN))!==1)throw new DomainException('Identidade compartilhada: utilize Minha conta ou solicite suporte.');
   try{$central->prepare('UPDATE usuarios SET nome=?,email=? WHERE id=?')->execute([$nome,$email,$alvo]);}catch(\PDOException $x){if((int)($x->errorInfo[1]??0)===1062)throw new DomainException('Não foi possível utilizar este e-mail.');throw $x;}
   Permissoes::auditar($central,$master,'usuario.operacional.editar',json_encode([$org,$alvo],JSON_THROW_ON_ERROR));
   $central->commit();
  }catch(\Throwable $x){if($central->inTransaction())$central->rollBack();throw $x;}
 }
}
