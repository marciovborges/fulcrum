<?php
declare(strict_types=1);
namespace Fulcrum\Nucleo;
final class ProtecaoCsrf {
    public static function token(): string {
        if (!is_string($_SESSION['csrf']??null) || !preg_match('/^[a-f0-9]{64}$/D',$_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
        return $_SESSION['csrf'];
    }
    public static function validar(?string $token): bool {
        $atual=$_SESSION['csrf']??null;
        return is_string($token) && is_string($atual) && preg_match('/^[a-f0-9]{64}$/D',$atual)===1 && hash_equals($atual,$token);
    }
}
