<?php
declare(strict_types=1);
namespace Fulcrum\Nucleo;
use PDO;
final class Autenticacao {
    public static function entrar(PDO $db, string $email, string $senha): bool {
        $stmt = $db->prepare('SELECT id, nome, senha_hash, ativo FROM usuarios WHERE email = :email LIMIT 1');
        $stmt->execute(['email'=>mb_strtolower(trim($email))]);
        $usuario = $stmt->fetch();
        if (!$usuario || !(bool)$usuario['ativo'] || !password_verify($senha, $usuario['senha_hash'])) return false;
        session_regenerate_id(true);
        $_SESSION['usuario_id'] = (int)$usuario['id'];
        $_SESSION['usuario_nome'] = $usuario['nome'];
        unset($_SESSION['organizacao_id'], $_SESSION['empresas_ids']);
        $_SESSION['ultima_atividade'] = time();
        $_SESSION['inicio_autenticacao'] = time();
        return true;
    }
    public static function revalidar(PDO $db): bool {
        if (!self::autenticado()) return false;
        $agora=time();
        if ($agora-(int)($_SESSION['ultima_atividade']??0)>1800 || $agora-(int)($_SESSION['inicio_autenticacao']??0)>43200) return false;
        $s=$db->prepare('SELECT nome FROM usuarios WHERE id=? AND ativo=1');
        $s->execute([$_SESSION['usuario_id']]);
        $nome=$s->fetchColumn();
        if ($nome===false) return false;
        $_SESSION['usuario_nome']=$nome;
        $_SESSION['ultima_atividade']=$agora;
        return true;
    }
    public static function autenticado(): bool { return isset($_SESSION['usuario_id']) && is_int($_SESSION['usuario_id']); }
}
