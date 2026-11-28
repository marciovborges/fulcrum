<?php
declare(strict_types=1);
namespace Fulcrum\Nucleo;
final class Sessao {
    public static function iniciar(): void {
        if (session_status() === PHP_SESSION_ACTIVE) return;
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_name('FULCRUMSESSID');
        session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>Ambiente::obter('SESSAO_SEGURA','true') === 'true','httponly'=>true,'samesite'=>'Lax']);
        session_start();
    }
    public static function encerrar(): void {
        $_SESSION = [];
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time()-42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        session_destroy();
    }
}
