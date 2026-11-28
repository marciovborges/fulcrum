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
        $nomes=array_column($empresas,'nome','id');$ed=array_map('intval',array_column($editaveis,'id'));
        foreach(CadastrosBasicos::TIPOS as $tipo=>[$titulo,$estado,$campos]){
            if(!array_key_exists($tipo,$listas))continue;
            $html.='<section class="painel lista-admin"><h3>'.self::e($titulo).'</h3>';
            if($editaveis)$html.='<details><summary>Novo registro</summary>'.self::formulario($tipo,$campos,$editaveis,[]).'</details>';
            $html.='<label>Pesquisar<input type="search" class="filtro-tabela"></label><div class="tabela-rolagem"><table><thead><tr><th>Empresa</th><th>Nome</th><th>Situação</th><th>Ações</th></tr></thead><tbody>';
            foreach($listas[$tipo]??[] as $r){
                $html.='<tr><td>'.self::e($nomes[$r['empresa_id']]??'').'</td><td>'.self::e($r['nome']).'</td><td>'.($r[$estado]?'Ativo':'Inativo').'</td><td>';
                if(in_array((int)$r['empresa_id'],$ed,true)){
                    $html.='<details><summary>Editar</summary>'.self::formulario($tipo,$campos,$editaveis,$r).'</details><form method="post" action="/cadastros">'.self::oculto('csrf',ProtecaoCsrf::token()).self::oculto('tipo_cadastro',$tipo).self::oculto('empresa_id',$r['empresa_id']).self::oculto('id',$r['id']).self::oculto('operacao','estado').self::oculto('ativo',$r[$estado]?'0':'1').'<button class="secundario">'.($r[$estado]?'Inativar':'Reativar').'</button></form>';
                }
                $html.='</td></tr>';
            }
            $html.='</tbody></table></div></section>';
        }return $html;
    }
    private static function formulario(string $tipo,array $campos,array $empresas,array $r):string{
        $h='<form method="post" action="/cadastros">'.self::oculto('csrf',ProtecaoCsrf::token()).self::oculto('tipo_cadastro',$tipo).self::oculto('id',$r['id']??0);
        if($r)$h.=self::oculto('empresa_id',$r['empresa_id']);
        else{$h.='<label>Empresa<select name="empresa_id" required>';foreach($empresas as $e)$h.='<option value="'.self::e($e['id']).'">'.self::e($e['nome']).'</option>';$h.='</select></label>';}
        foreach($campos as $c){
            $v=$r[$c]??'';$h.='<label>'.self::e(ucfirst($c));
            $op=match($c){'tipo'=>$tipo==='pessoas'?['FISICA','JURIDICA']:['CAIXA','BANCO','CARTEIRA'],'natureza'=>['RECEITA','DESPESA'],'cliente','fornecedor'=>['0','1'],default=>[]};
            if($op){$h.='<select name="'.$c.'">';foreach($op as $o)$h.='<option value="'.$o.'" '.((string)$v===$o?'selected':'').'>'.self::e(in_array($c,['cliente','fornecedor'],true)?($o==='1'?'Sim':'Não'):$o).'</option>';$h.='</select>';}
            else $h.='<input name="'.$c.'" value="'.self::e($v).'" '.($c==='nome'?'required':'').'>';
            $h.='</label>';
        }return $h.'<button>Salvar</button></form>';
    }
}
