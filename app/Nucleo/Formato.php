<?php
declare(strict_types=1);

namespace Fulcrum\Nucleo;

/** Formatação exclusivamente para apresentação; não utilizar em SQL ou cálculos. */
final class Formato
{
    public static function data(?string $valor): string
    {
        if ($valor === null || $valor === '') return '—';
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})(?: (\d{2}:\d{2}:\d{2}))?$/D', $valor, $m)) return $valor;
        if (!checkdate((int)$m[2], (int)$m[3], (int)$m[1])) return $valor;
        return $m[3].'/'.$m[2].'/'.$m[1].(isset($m[4]) ? ' '.$m[4] : '');
    }

    public static function competencia(?string $valor): string
    {
        if ($valor === null || $valor === '') return '—';
        if (!preg_match('/^(\d{4})-(0[1-9]|1[0-2])(?:-01)?$/D', $valor, $m)) return $valor;
        return $m[2].'/'.$m[1];
    }

    public static function numero(int|float|string|null $valor, int $casas = 2): string
    {
        if ($valor === null || $valor === '') return '—';
        if (!is_numeric($valor)) return (string)$valor;
        if ($casas < 0 || $casas > 100) throw new \InvalidArgumentException('Precisão inválida.');
        if (!is_float($valor) && preg_match('/^([+-]?)(\d+)(?:\.(\d*))?$/D', (string)$valor, $m)) {
            $inteiro = ltrim($m[2], '0') ?: '0';
            $fracao = $m[3] ?? '';
            $digitos = $inteiro.str_pad(substr($fracao, 0, $casas), $casas, '0');
            if (isset($fracao[$casas]) && $fracao[$casas] >= '5') {
                $i = strlen($digitos)-1;
                while ($i >= 0 && $digitos[$i] === '9') { $digitos[$i] = '0'; --$i; }
                if ($i < 0) $digitos = '1'.$digitos;
                else $digitos[$i] = (string)((int)$digitos[$i]+1);
            }
            $negativo = $m[1] === '-' && trim($digitos, '0') !== '';
            $inteiro = $casas ? substr($digitos, 0, -$casas) : $digitos;
            $inteiro = preg_replace('/\B(?=(\d{3})+(?!\d))/', '.', $inteiro);
            return ($negativo ? '-' : '').$inteiro.($casas ? ','.substr($digitos, -$casas) : '');
        }
        return number_format((float)$valor, $casas, ',', '.');
    }

    public static function moeda(int|float|string|null $valor): string
    {
        if ($valor === null || $valor === '') return '—';
        if (!is_numeric($valor)) return (string)$valor;
        $numero = self::numero($valor);
        return str_starts_with($numero, '-') ? '-R$ '.substr($numero, 1) : 'R$ '.$numero;
    }
}
