<?php
declare(strict_types=1);
namespace Fulcrum\Nucleo;

/** Identificação compacta de pessoas nas listagens do Fulcrum. */
final class IdentificacaoPessoa
{
    public static function renderizar(?string $nome, ?string $fantasia = null, ?string $apelido = null): string
    {
        $vistos = [];
        $nomes = [];
        foreach ([$nome, $fantasia, $apelido] as $campo) {
            $valor = trim((string)$campo);
            $chave = mb_strtolower($valor, 'UTF-8');
            if ($valor === '' || isset($vistos[$chave])) {
                continue;
            }
            $vistos[$chave] = true;
            $nomes[] = $valor;
        }
        if (!$nomes) {
            return '—';
        }
        $esc = static fn(string $valor): string => htmlspecialchars($valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $principal = $esc(array_shift($nomes));
        return $principal.($nomes ? '<br><small><em>('.$esc(implode(' — ', $nomes)).')</em></small>' : '');
    }
}
