<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Administracao\Visoes;
final class Tabelas {
    private static function e(string $valor): string {return htmlspecialchars($valor,ENT_QUOTES,'UTF-8');}
    public static function renderizar(array $listas): string {
        $html='<h2>Registros existentes</h2><p>Até 200 registros por categoria.</p>';
        foreach($listas as $titulo=>$linhas){
            $html.='<section class="painel lista-admin"><h3>'.self::e($titulo).'</h3>';
            if(!$linhas){$html.='<p>Nenhum registro.</p></section>';continue;}
            $html.='<label>Filtrar nesta lista<input type="search" class="filtro-tabela"></label><div class="tabela-rolagem"><table><thead><tr>';
            foreach(array_keys($linhas[0]) as $campo)$html.='<th scope="col">'.self::e(str_replace('_',' ',$campo)).'</th>';
            $html.='</tr></thead><tbody>';
            foreach($linhas as $linha){$html.='<tr>';foreach($linha as $valor)$html.='<td>'.self::e((string)($valor??'—')).'</td>';$html.='</tr>';}
            $html.='</tbody></table></div></section>';
        }
        return $html;
    }
}
