<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Financeiro\Visoes;
use Fulcrum\Modulos\Financeiro\Servicos\CadastrosBasicos;
use Fulcrum\Nucleo\ProtecaoCsrf;
final class Cadastros {
    private static function e($v):string{return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
    private static function oculto(string $n,$v):string{return '<input type="hidden" name="'.self::e($n).'" value="'.self::e($v).'">';}
    public static function renderizar(array $listas,array $empresas,array $editaveis):string {
        $html='<p>Cadastros das empresas selecionadas. Até 200 registros por categoria.</p>';
        $janelas='';$nomes=array_column($empresas,'nome','id');$ed=array_map('intval',array_column($editaveis,'id'));
        foreach(CadastrosBasicos::TIPOS as $tipo=>[$titulo,$estado,$campos]){
            if(!array_key_exists($tipo,$listas))continue;
            $baseUi='cad-ui-'.$tipo;
            $html.='<section class="painel ui-cadastro"><h3>'.self::e($titulo).'</h3><div class="ui-acoes">';
            if($editaveis)$html.='<button type="button" class="ui-acao ui-novo" data-ui-painel aria-controls="'.$baseUi.'-novo" aria-expanded="false">+ Novo registro</button>';
            $html.='<button type="button" class="ui-acao" data-ui-painel aria-controls="'.$baseUi.'-filtro" aria-expanded="false">Filtrar</button><button type="button" class="ui-acao" data-ui-limpar aria-controls="'.$baseUi.'-busca">Limpar filtros</button></div>';
            if($editaveis)$html.='<section id="'.$baseUi.'-novo" class="ui-painel"><h3>Novo registro</h3>'.self::formulario($tipo,$campos,$editaveis,[]).'<button type="button" class="ui-acao" data-ui-fechar>Cancelar</button></section>';
            $html.='<section id="'.$baseUi.'-filtro" class="ui-painel ui-filtros"><label>Pesquisar nesta listagem<input id="'.$baseUi.'-busca" type="search" data-ui-busca aria-controls="'.$baseUi.'-lista"></label></section><div id="'.$baseUi.'-lista" class="tabela-rolagem ui-listagem"><table><thead><tr><th>Empresa</th><th>Nome</th>'.($tipo==='pessoas'?'<th>Funcionário</th>':'').'<th>Situação</th><th>Ações</th></tr></thead><tbody>';
            foreach($listas[$tipo]??[] as $r){
                $html.='<tr><td>'.self::e($nomes[$r['empresa_id']]??'').'</td><td>'.self::e($r['nome']).'</td>'.($tipo==='pessoas'?'<td>'.(!empty($r['funcionario'])?'Funcionário':'Não').'</td>':'').'<td>'.($r[$estado]?'Ativo':'Inativo').'</td><td>';
                if(in_array((int)$r['empresa_id'],$ed,true)){
                    $base='cad-'.$tipo.'-'.(int)$r['empresa_id'].'-'.(int)$r['id'];
                    $rotulo=$r[$estado]?'Inativar':'Reativar';
                    $html.='<div class="acoes-registro"><button type="button" class="acao-icone" data-icone="editar" data-janela="'.$base.'-editar" title="Editar" aria-label="Editar" aria-haspopup="dialog">Editar</button><button type="button" class="acao-icone" data-icone="'.($r[$estado]?'cancelar':'restaurar').'" data-janela="'.$base.'-estado" title="'.$rotulo.'" aria-label="'.$rotulo.'" aria-haspopup="dialog">'.$rotulo.'</button></div>';
                    $janelas.=self::janela($base.'-editar','Editar — '.$r['nome'],self::formulario($tipo,$campos,$editaveis,$r));
                    $janelas.=self::janela($base.'-estado',$rotulo.' — '.$r['nome'],'<p>Confirme a alteração da situação deste registro.</p><form method="post" action="/cadastros">'.self::oculto('csrf',ProtecaoCsrf::token()).self::oculto('tipo_cadastro',$tipo).self::oculto('empresa_id',$r['empresa_id']).self::oculto('id',$r['id']).self::oculto('operacao','estado').self::oculto('ativo',$r[$estado]?'0':'1').'<button>Confirmar '.$rotulo.'</button></form>');

                }
                $html.='</td></tr>';
            }
            $html.='</tbody></table></div></section>';
        }return $html.$janelas;
    }
    private static function janela(string $id,string $titulo,string $corpo):string{
        return '<dialog id="'.$id.'" class="janela-sobreposta" aria-labelledby="'.$id.'-titulo"><header class="janela-sobreposta-cabecalho"><h3 id="'.$id.'-titulo">'.self::e($titulo).'</h3><button type="button" class="janela-fechar" aria-label="Fechar">×</button></header><section class="janela-sobreposta-corpo">'.$corpo.'</section></dialog>';
    }
    private static function formulario(string $tipo,array $campos,array $empresas,array $r):string{
        $h='<form method="post" action="/cadastros">'.self::oculto('csrf',ProtecaoCsrf::token()).self::oculto('tipo_cadastro',$tipo).self::oculto('id',$r['id']??0);
        if($r)$h.=self::oculto('empresa_id',$r['empresa_id']);
        else{$h.='<label>Empresa<select name="empresa_id" required>';foreach($empresas as $e)$h.='<option value="'.self::e($e['id']).'">'.self::e($e['nome']).'</option>';$h.='</select></label>';}
        foreach($campos as $c){
            $v=$r[$c]??'';$h.='<label>'.self::e($c==='funcionario'?'Funcionário':ucfirst($c));
            $op=match($c){'tipo'=>$tipo==='pessoas'?['FISICA','JURIDICA']:['CAIXA','BANCO','CARTEIRA'],'natureza'=>['RECEITA','DESPESA'],'cliente','fornecedor','funcionario'=>['0','1'],default=>[]};
            if($op){$h.='<select name="'.$c.'" required>';foreach($op as $o)$h.='<option value="'.$o.'" '.((string)$v===$o?'selected':'').'>'.self::e(in_array($c,['cliente','fornecedor','funcionario'],true)?($o==='1'?'Sim':'Não'):$o).'</option>';$h.='</select>';}
            else {$max=match($c){'nome'=>$tipo==='pessoas'?180:150,'email'=>190,'telefone'=>40,default=>0};$h.='<input type="'.($c==='email'?'email':($c==='telefone'?'tel':'text')).'" name="'.$c.'" value="'.self::e($v).'"'.($max?' maxlength="'.$max.'"':'').($c==='nome'?' required':'').'>';}
            $h.='</label>';
        }return $h.'<button>Salvar</button></form>';
    }
}
