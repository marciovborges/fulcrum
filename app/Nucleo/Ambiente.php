<?php
declare(strict_types=1);
namespace Fulcrum\Nucleo;
final class Ambiente {
    private static array $dados = [];
    public static function carregar(string $arquivo): void {
        if (!is_file($arquivo)) return;
        foreach (file($arquivo, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $linha) {
            $linha = trim($linha);
            if ($linha === '' || str_starts_with($linha, '#') || !str_contains($linha, '=')) continue;
            [$chave, $valor] = explode('=', $linha, 2);
            $chave = trim($chave);
            if (preg_match('/^[A-Z][A-Z0-9_]*$/', $chave)) self::$dados[$chave] = trim(trim($valor), "\"'");
        }
    }
    public static function obter(string $chave, string $padrao = ''): string {
        $variavel = getenv($chave);
        return $variavel === false ? (self::$dados[$chave] ?? $padrao) : (string) $variavel;
    }
}
