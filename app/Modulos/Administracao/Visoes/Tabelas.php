<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Administracao\Visoes;
use Fulcrum\Nucleo\ProtecaoCsrf;
final class Tabelas {
    private static function e(string $valor): string {return htmlspecialchars($valor,ENT_QUOTES,'UTF-8');}
    public static function renderizar(array $listas,array $formas=[]): string {
        $janelas='';$html='<h2>Registros existentes</h2><p>Até 200 registros por categoria.</p>';
        foreach($listas as $titulo=>$linhas){
            $html.='<section class="painel lista-admin"><h3>'.self::e($titulo).'</h3>';
            if(!$linhas){$html.='<p>Nenhum registro.</p></section>';continue;}
            $html.='<label>Filtrar nesta lista<input type="search" class="filtro-tabela"></label><div class="tabela-rolagem"><table><thead><tr>';
            foreach(array_keys($linhas[0]) as $campo)$html.='<th scope="col">'.self::e(str_replace('_',' ',$campo)).'</th>';
            $acao=['Usuários'=>'editar_usuario','Organizações'=>'editar_organizacao','Empresas'=>'editar_empresa','Perfis'=>'editar_perfil'][$titulo]??'';
            $editar=isset($formas[$acao]);
            if($editar)$html.='<th scope="col">Ações</th>';
            $html.='</tr></thead><tbody>';
            foreach($linhas as $linha){
                $html.='<tr>';foreach($linha as $valor)$html.='<td>'.self::e((string)($valor??'—')).'</td>';
                if($editar){
                    $id='admin-'.$acao.'-'.(int)$linha['id'];
                    $html.='<td><button type="button" class="acao-icone" data-icone="editar" data-janela="'.$id.'" title="Editar registro" aria-label="Editar registro" aria-haspopup="dialog">Editar</button></td>';
                    $janelas.='<dialog id="'.$id.'" class="janela-sobreposta" aria-labelledby="'.$id.'-titulo"><header class="janela-sobreposta-cabecalho"><h3 id="'.$id.'-titulo">Editar — '.self::e((string)$linha['nome']).'</h3><button type="button" class="janela-fechar" aria-label="Fechar">×</button></header><section class="janela-sobreposta-corpo"><form method="post" action="/administracao"><input type="hidden" name="csrf" value="'.self::e(ProtecaoCsrf::token()).'"><input type="hidden" name="acao" value="'.$acao.'"><input type="hidden" name="id" value="'.(int)$linha['id'].'">';
                    foreach($formas[$acao] as $campo){
                        if($campo==='id')continue;
                        $janelas.='<label>'.($campo==='email'?'E-mail':'Nome').'<input required type="'.($campo==='email'?'email':'text').'" name="'.$campo.'" value="'.self::e((string)($linha[$campo]??'')).'"></label>';
                    }
                    $janelas.='<button>Salvar</button></form></section></dialog>';
                }
                $html.='</tr>';
            }
            $html.='</tbody></table></div></section>';
        }
        return $html.$janelas;
    }
}
