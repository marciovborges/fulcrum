<?php
declare(strict_types=1);
namespace Fulcrum\Nucleo;
final class ProtecaoCsrf {
    public static function token(): string {
        if (!isset($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
        return $_SESSION['csrf'];
    }
    public static function validar(?string $token): bool {
        return is_string($token) && hash_equals(self::token(), $token);
    }
}
