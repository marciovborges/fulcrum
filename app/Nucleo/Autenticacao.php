<?php
declare(strict_types=1);
namespace Fulcrum\Nucleo;
use PDO;
final class Autenticacao {
    public static function entrar(PDO $db, string $email, string $senha): bool {
        unset($_SESSION['mfa_pendente']);
        $stmt = $db->prepare('SELECT id, nome, senha_hash, ativo, versao_sessao FROM usuarios WHERE email = :email LIMIT 1');
        $stmt->execute(['email'=>mb_strtolower(trim($email))]);
        $usuario = $stmt->fetch();
        if (!$usuario || !(bool)$usuario['ativo'] || !password_verify($senha, $usuario['senha_hash'])) return false;
        $q=$db->prepare('SELECT 1 FROM usuarios_mfa WHERE usuario_id=?');$q->execute([$usuario['id']]);
        if($q->fetchColumn()){
            $_SESSION=[];if(!session_regenerate_id(true))throw new \RuntimeException('Não foi possível renovar a sessão.');
            $_SESSION['mfa_pendente']=['id'=>(int)$usuario['id'],'versao'=>(string)$usuario['versao_sessao'],'expira'=>time()+300,'tentativas'=>0];
            return false;
        }
        self::estabelecer($usuario);return true;
    }
    private static function estabelecer(array $usuario):void {
        $_SESSION=[];
        if(!session_regenerate_id(true))throw new \RuntimeException('Não foi possível renovar a sessão.');
        $_SESSION['usuario_id'] = (int)$usuario['id'];
        $_SESSION['usuario_nome'] = $usuario['nome'];
        $_SESSION['versao_sessao']=(string)$usuario['versao_sessao'];
        unset($_SESSION['organizacao_id'], $_SESSION['empresas_ids']);
        $_SESSION['ultima_atividade'] = time();
        $_SESSION['inicio_autenticacao'] = time();
    }
    public static function concluirMfa(PDO $db,string $codigo):bool {
        $p=$_SESSION['mfa_pendente']??null;
        if(!is_array($p)||$p['expira']<time()||$p['tentativas']>=5){unset($_SESSION['mfa_pendente']);return false;}
        $_SESSION['mfa_pendente']['tentativas']++;
        $db->beginTransaction();
        try{
            $q=$db->prepare('SELECT id,nome,versao_sessao FROM usuarios WHERE id=? AND ativo=1 FOR UPDATE');$q->execute([$p['id']]);$u=$q->fetch();
            if(!$u||(string)$u['versao_sessao']!==$p['versao']){$db->rollBack();unset($_SESSION['mfa_pendente']);return false;}
            $q=$db->prepare('SELECT segredo_cifrado,ultimo_contador FROM usuarios_mfa WHERE usuario_id=? FOR UPDATE');$q->execute([$p['id']]);$m=$q->fetch();
            if(!$m){$db->rollBack();return false;}
            $ok=false;
            if(preg_match('/^[0-9]{6}$/D',$codigo)){
                $c=Totp::verificar(CofreMfa::decifrar($m['segredo_cifrado'],$p['id']),$codigo,time(),(int)$m['ultimo_contador']);
                if($c!==null){$db->prepare('UPDATE usuarios_mfa SET ultimo_contador=? WHERE usuario_id=?')->execute([$c,$p['id']]);$ok=true;}
            }elseif(preg_match('/^[a-f0-9]{32}$/D',$codigo)){
                $q=$db->prepare('DELETE FROM mfa_recuperacoes WHERE usuario_id=? AND codigo_hash=?');$q->execute([$p['id'],hash('sha256',$codigo)]);$ok=$q->rowCount()===1;
            }
            if(!$ok){$db->rollBack();return false;}
            Permissoes::auditar($db,$p['id'],'usuario.mfa_login','Segundo fator validado');
            $db->commit();self::estabelecer($u);return true;
        }catch(\Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    }
    public static function revalidar(PDO $db): bool {
        if (!self::autenticado()) return false;
        $agora=time();
        if ($agora-(int)($_SESSION['ultima_atividade']??0)>1800 || $agora-(int)($_SESSION['inicio_autenticacao']??0)>43200) return false;
        $s=$db->prepare('SELECT nome,versao_sessao FROM usuarios WHERE id=? AND ativo=1');
        $s->execute([$_SESSION['usuario_id']]);
        $linha=$s->fetch();
        if (!$linha || (string)$linha['versao_sessao']!==($_SESSION['versao_sessao']??null)) return false;
        $_SESSION['usuario_nome']=$linha['nome'];
        $_SESSION['ultima_atividade']=$agora;
        return true;
    }
    public static function autenticado(): bool { return isset($_SESSION['usuario_id']) && is_int($_SESSION['usuario_id']); }
}
