<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Administracao\Visoes;
use Fulcrum\Nucleo\ProtecaoCsrf;
final class Tabelas {
    private static function e(string $valor): string {return htmlspecialchars($valor,ENT_QUOTES,'UTF-8');}
    public static function renderizar(array $listas,array $formas=[]): string {
        $janelas='';$indice=0;$html='<h2>Registros existentes</h2><p>Até 200 registros por categoria.</p>';
        foreach($listas as $titulo=>$linhas){
            $html.='<section class="painel ui-cadastro"><h3>'.self::e($titulo).'</h3>';
            if(!$linhas){$html.='<p>Nenhum registro.</p></section>';continue;}
            $base='admin-ui-'.(++$indice);
            $html.='<div class="ui-acoes"><button type="button" class="ui-acao" data-ui-painel aria-controls="'.$base.'-filtro" aria-expanded="false">Filtrar</button></div><section class="ui-painel ui-filtros" id="'.$base.'-filtro"><label>Filtrar nesta lista<input type="search" id="'.$base.'-busca" data-ui-busca aria-controls="'.$base.'-lista"></label><div class="ui-acoes ui-rodape-formulario"><button type="button" class="ui-acao" data-ui-limpar aria-controls="'.$base.'-busca">Limpar filtros</button></div></section><div id="'.$base.'-lista" class="tabela-rolagem ui-listagem"><table><thead><tr>';
            foreach(array_keys($linhas[0]) as $campo)$html.='<th scope="col">'.self::e(str_replace('_',' ',$campo)).'</th>';
            $acao=['Usuários'=>'editar_usuario','Organizações'=>'editar_organizacao','Empresas'=>'editar_empresa','Perfis'=>'editar_perfil'][$titulo]??'';
            $editar=isset($formas[$acao]);
            $estado=$titulo==='Empresas'&&isset($formas['estado_empresa']);
            if($editar||$estado)$html.='<th scope="col">Ações</th>';
            $html.='</tr></thead><tbody>';
            foreach($linhas as $linha){
                $html.='<tr>';foreach($linha as $valor)$html.='<td>'.self::e((string)($valor??'—')).'</td>';
                if($editar||$estado)$html.='<td><div class="acoes-registro">';
                if($editar){
                    $id='admin-'.$acao.'-'.(int)$linha['id'];
                    $html.='<button type="button" class="acao-icone" data-icone="editar" data-janela="'.$id.'" title="Editar registro" aria-label="Editar registro" aria-haspopup="dialog">Editar</button>';
                    $janelas.='<dialog id="'.$id.'" class="janela-sobreposta" aria-labelledby="'.$id.'-titulo"><header class="janela-sobreposta-cabecalho"><h3 id="'.$id.'-titulo">Editar — '.self::e((string)$linha['nome']).'</h3><button type="button" class="janela-fechar" aria-label="Fechar">×</button></header><section class="janela-sobreposta-corpo"><form method="post" action="/administracao"><input type="hidden" name="csrf" value="'.self::e(ProtecaoCsrf::token()).'"><input type="hidden" name="acao" value="'.$acao.'"><input type="hidden" name="id" value="'.(int)$linha['id'].'">';
                    foreach($formas[$acao] as $campo){
                        if($campo==='id')continue;
                        $janelas.='<label>'.($campo==='email'?'E-mail':'Nome').'<input required type="'.($campo==='email'?'email':'text').'" name="'.$campo.'" value="'.self::e((string)($linha[$campo]??'')).'"></label>';
                    }
                    $janelas.='<div class="ui-acoes ui-rodape-formulario"><button class="ui-acao ui-novo">Salvar</button></div></form></section></dialog>';
                }
                if($estado){
                    $id='admin-estado-'.(int)$linha['id'];
                    $ativa=(bool)$linha['ativa'];$rotulo=$ativa?'Inativar empresa':'Reativar empresa';
                    $html.='<button type="button" class="acao-icone" data-icone="'.($ativa?'cancelar':'restaurar').'" data-janela="'.$id.'" title="'.$rotulo.'" aria-label="'.$rotulo.'" aria-haspopup="dialog">'.$rotulo.'</button>';
                    $janelas.='<dialog id="'.$id.'" class="janela-sobreposta" aria-labelledby="'.$id.'-titulo"><header class="janela-sobreposta-cabecalho"><h3 id="'.$id.'-titulo">'.$rotulo.' — '.self::e((string)$linha['nome']).'</h3><button type="button" class="janela-fechar" aria-label="Fechar">×</button></header><section class="janela-sobreposta-corpo"><p>Confirme a alteração da situação da empresa.</p><form method="post" action="/administracao"><input type="hidden" name="csrf" value="'.self::e(ProtecaoCsrf::token()).'"><input type="hidden" name="acao" value="estado_empresa"><input type="hidden" name="id" value="'.(int)$linha['id'].'"><input type="hidden" name="ativo" value="'.($ativa?'0':'1').'"><div class="ui-acoes ui-rodape-formulario"><button>Confirmar</button></div></form></section></dialog>';
                }
                if($editar||$estado)$html.='</div></td>';
                $html.='</tr>';
            }
            $html.='</tbody></table></div></section>';
        }
        return $html.$janelas;
    }
}
