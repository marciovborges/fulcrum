<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Financeiro\Visoes;

/** Campos comuns de inclusão, edição, duplicação e reparcelamento de títulos. */
final class CamposTitulo {
    public static function datas(?string $emissao=null,?string $competencia=null):string {
        $hoje=date('Y-m-d');
        $e=htmlspecialchars($emissao??$hoje,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
        $c=htmlspecialchars($competencia??$hoje,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
        return '<label>Data de emissão<input type="date" name="data_emissao" value="'.$e.'" required></label>'.
               '<label>Data de competência<input type="date" name="data_competencia" value="'.$c.'" required></label>';
    }

    public static function vencimento(int $quantidade=1):string {
        $rotulo=$quantidade>1?'Primeiro vencimento':'Vencimento';
        return '<label data-campo-vencimento><span data-rotulo-vencimento>'.$rotulo.'</span><input type="date" name="vencimento" required></label>';
    }
}
