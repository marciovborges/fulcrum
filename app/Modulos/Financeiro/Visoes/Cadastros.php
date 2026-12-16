<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Financeiro\Visoes;
use Fulcrum\Modulos\Financeiro\Servicos\CadastrosBasicos;
use Fulcrum\Nucleo\ProtecaoCsrf;
use Fulcrum\Nucleo\IdentificacaoPessoa;
final class Cadastros {
    private static function e($v):string{return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
    private static function documento(?string $valor):string{
        $v=trim($valor??'');
        if(preg_match('/^\d{11}$/D',$v))return substr($v,0,3).'.'.substr($v,3,3).'.'.substr($v,6,3).'-'.substr($v,9);
        if(preg_match('/^[A-Z0-9]{12}[0-9]{2}$/D',$v))return substr($v,0,2).'.'.substr($v,2,3).'.'.substr($v,5,3).'/'.substr($v,8,4).'-'.substr($v,12);
        return $v===''?'—':$v;
    }
    private static function oculto(string $n,$v):string{return '<input type="hidden" name="'.self::e($n).'" value="'.self::e($v).'">';}
    public static function renderizar(array $listas,array $empresas,array $editaveis,array $paginacao=[],array $filtros=[]):string {
        $html='';
        $janelas='';$nomes=array_column($empresas,'nome','id');$ed=array_map('intval',array_column($editaveis,'id'));
        foreach(CadastrosBasicos::TIPOS as $tipo=>[$titulo,$estado,$campos]){
            if(!array_key_exists($tipo,$listas))continue;
            $arvore=$paginacao[$tipo]['arvore']??[];
            $baseUi='cad-ui-'.$tipo;$novo=match($tipo){'pessoas'=>'Nova pessoa','categorias_financeiras'=>'Nova categoria',default=>'Novo registro'};
            $html.='<section class="painel ui-cadastro"><div class="ui-acoes">';
            if($editaveis)$html.='<button type="button" class="ui-acao ui-novo" data-ui-painel aria-controls="'.$baseUi.'-novo" aria-expanded="false">+ '.self::e($novo).'</button>';
            $html.='<button type="button" class="ui-acao" data-ui-painel aria-controls="'.$baseUi.'-filtro" aria-expanded="false">Filtrar</button></div>';
            if($editaveis)$html.='<section id="'.$baseUi.'-novo" class="ui-painel"><h3>'.self::e($novo).'</h3>'.self::formulario($tipo,$campos,$editaveis,[],$arvore).'<button type="button" class="ui-acao" data-ui-fechar>Cancelar</button></section>';
            $html.='<section id="'.$baseUi.'-filtro" class="ui-painel ui-filtros"><form method="get" action="/cadastros">'.self::oculto('tipo',$tipo).'<label>'.($tipo==='pessoas'?'Nome, apelido, nome fantasia ou CPF/CNPJ':'Nome').'<input type="search" name="busca" maxlength="180" value="'.self::e($filtros['busca']??'').'"></label>';
            if(count($empresas)>1){
                $html.='<label>Empresa<select name="empresa"><option value="">Todas</option>';
                foreach($empresas as $e)$html.='<option value="'.(int)$e['id'].'"'.((string)$e['id']===($filtros['empresa']??'')?' selected':'').'>'.self::e($e['nome']).'</option>';
                $html.='</select></label>';
            }
            if($tipo==='categorias_financeiras'){
                foreach(['natureza'=>['Natureza','RECEITA'=>'Receita','DESPESA'=>'Despesa'],'tipo_categoria'=>['Tipo','SINTETICA'=>'Sintética','ANALITICA'=>'Analítica']] as $k=>$op){
                    $rotulo=array_shift($op);$html.='<label>'.$rotulo.'<select name="'.$k.'"><option value="">Todas</option>';
                    foreach($op as $v=>$l)$html.='<option value="'.$v.'"'.($v===($filtros[$k]??'')?' selected':'').'>'.$l.'</option>';
                    $html.='</select></label>';
                }
            }
            $html.='<label>Situação<select name="situacao">';
            foreach([''=>'Todas','1'=>'Ativo','0'=>'Inativo'] as $v=>$l)$html.='<option value="'.$v.'"'.((string)$v===($filtros['situacao']??'')?' selected':'').'>'.$l.'</option>';
            $html.='</select></label><div class="ui-acoes ui-rodape-formulario"><a class="ui-acao" href="/cadastros?tipo='.self::e($tipo).'">Limpar filtros</a><button class="ui-acao">Aplicar filtros</button></div></form></section>';
            $p=$paginacao[$tipo]??null;
            if($p){$inicio=$p['total']?($p['pagina']-1)*$p['limite']+1:0;$fim=$inicio?($inicio+count($listas[$tipo])-1):0;$html.='<p class="ui-listagem-info">Exibindo '.$inicio.'–'.$fim.' de '.$p['total'].' registros</p>';}
            $html.='<div id="'.$baseUi.'-lista" class="tabela-rolagem ui-listagem"><table><thead><tr><th>Empresa</th><th>'.($tipo==='pessoas'?'Nome / Razão social':($tipo==='categorias_financeiras'?'Categoria / subcategoria':'Nome')).'</th>'.($tipo==='pessoas'?'<th>CPF/CNPJ</th><th>Classificação</th>':($tipo==='categorias_financeiras'?'<th>Natureza</th><th>Tipo</th>':'')).'<th>Situação</th><th>Ações</th></tr></thead><tbody>';
            foreach($listas[$tipo]??[] as $r){
                $html.='<tr><td>'.self::e($nomes[$r['empresa_id']]??'').'</td><td>'.($tipo==='pessoas'?IdentificacaoPessoa::renderizar($r['nome']??null,$r['nome_fantasia']??null,$r['apelido']??null):self::e($r['caminho']??$r['nome'])).'</td>'.($tipo==='pessoas'?'<td>'.self::e(self::documento($r['documento']??'')).'</td><td>'.self::e(implode(' · ',array_keys(array_filter(['Cliente'=>!empty($r['cliente']),'Fornecedor'=>!empty($r['fornecedor']),'Funcionário'=>!empty($r['funcionario']),'Sócio'=>!empty($r['socio'])])))?:'—').'</td>':($tipo==='categorias_financeiras'?'<td>'.self::e($r['natureza']==='RECEITA'?'Receita':'Despesa').'</td><td>'.($r['tipo_categoria']==='SINTETICA'?'Sintética':'Analítica').'</td>':'')).'<td>'.($r[$estado]?'Ativo':'Inativo').'</td><td>';
                if(in_array((int)$r['empresa_id'],$ed,true)){
                    $base='cad-'.$tipo.'-'.(int)$r['empresa_id'].'-'.(int)$r['id'];
                    $rotulo=$r[$estado]?'Inativar':'Reativar';
                    $html.='<div class="acoes-registro"><button type="button" class="acao-icone" data-icone="editar" data-janela="'.$base.'-editar" title="Editar" aria-label="Editar" aria-haspopup="dialog">Editar</button><button type="button" class="acao-icone" data-icone="'.($r[$estado]?'cancelar':'restaurar').'" data-janela="'.$base.'-estado" title="'.$rotulo.'" aria-label="'.$rotulo.'" aria-haspopup="dialog">'.$rotulo.'</button></div>';
                    $janelas.=self::janela($base.'-editar',($tipo==='pessoas'?'Editar pessoa — ':'Editar — ').$r['nome'],self::formulario($tipo,$campos,$editaveis,$r,$arvore));
                    $janelas.=self::janela($base.'-estado',$rotulo.' — '.$r['nome'],'<p>Confirme a alteração da situação deste registro.</p><form method="post" action="/cadastros">'.self::oculto('csrf',ProtecaoCsrf::token()).self::oculto('tipo_cadastro',$tipo).self::oculto('empresa_id',$r['empresa_id']).self::oculto('id',$r['id']).self::oculto('operacao','estado').self::oculto('ativo',$r[$estado]?'0':'1').'<div class="ui-acoes ui-rodape-formulario"><button>Confirmar '.$rotulo.'</button></div></form>');

                }
                $html.='</td></tr>';
            }
            if(!$listas[$tipo])$html.='<tr><td colspan="'.(in_array($tipo,['pessoas','categorias_financeiras'],true)?6:4).'">Nenhum registro encontrado.</td></tr>';
            $html.='</tbody></table></div>';
            if($p){$ultima=max(1,(int)ceil($p['total']/$p['limite']));foreach([[1,'Primeira'],[$p['pagina']-1,'Anterior'],[$p['pagina']+1,'Próxima'],[$ultima,'Última']] as [$n,$rotulo])if($n>=1&&$n<=$ultima&&$n!==$p['pagina'])$html.='<a class="ui-acao" href="/cadastros?'.self::e(http_build_query(array_merge($filtros,['tipo'=>$tipo,'pagina'=>$n]))).'">'.$rotulo.'</a> ';}
            $html.='</section>';
        }return $html.$janelas;
    }
    private static function janela(string $id,string $titulo,string $corpo):string{
        return '<dialog id="'.$id.'" class="janela-sobreposta" aria-labelledby="'.$id.'-titulo"><header class="janela-sobreposta-cabecalho"><h3 id="'.$id.'-titulo">'.self::e($titulo).'</h3><button type="button" class="janela-fechar" aria-label="Fechar">×</button></header><section class="janela-sobreposta-corpo">'.$corpo.'</section></dialog>';
    }
    private static function formulario(string $tipo,array $campos,array $empresas,array $r,array $arvore=[]):string{
        $h='<form '.($tipo==='categorias_financeiras'?'data-form-categoria ':'').'class="'.($tipo==='pessoas'?'contrato-formulario':'').'" method="post" action="/cadastros">'.self::oculto('csrf',ProtecaoCsrf::token()).self::oculto('tipo_cadastro',$tipo).self::oculto('id',$r['id']??0);
        if($r)$h.=self::oculto('empresa_id',$r['empresa_id']);
        elseif(count($empresas)===1)$h.=self::oculto('empresa_id',$empresas[0]['id']);
        else{$h.='<label>Empresa<select name="empresa_id" required><option value="">Selecione a empresa</option>';foreach($empresas as $e)$h.='<option value="'.self::e($e['id']).'">'.self::e($e['nome']).'</option>';$h.='</select></label>';}
        $grupos=$tipo==='pessoas'?[
            'Identificação'=>['tipo','nome','nome_fantasia','apelido','documento'],
            'Contato'=>['email','telefone'],
            'Endereço'=>['cep','logradouro','numero','complemento','bairro','municipio','uf'],
            'Informações fiscais'=>['inscricao_estadual','inscricao_municipal'],
            'Classificação'=>['cliente','fornecedor','funcionario','socio']
        ]:[''=>$campos];
        $restantes=array_diff($campos,array_merge(...array_values($grupos)));
        if($restantes)$grupos['Outros dados']=$restantes;
        foreach($grupos as $grupo=>$lista){
        if($grupo!=='')$h.='<fieldset class="contrato-secao"><legend>'.self::e($grupo).'</legend><div class="contrato-grade">';
        foreach(array_intersect($lista,$campos) as $c){
            $v=$r[$c]??'';$h.='<label>'.self::e(match($c){'nome'=>$tipo==='pessoas'?'Nome / Razão social': 'Nome','documento'=>'CPF/CNPJ','apelido'=>'Apelido','nome_fantasia'=>'Nome fantasia','cep'=>'CEP','numero'=>'Número','municipio'=>'Município','uf'=>'UF','inscricao_estadual'=>'Inscrição estadual','inscricao_municipal'=>'Inscrição municipal','funcionario'=>'Funcionário','socio'=>'Sócio','tipo_categoria'=>'Tipo','categoria_pai_id'=>'Categoria superior',default=>ucfirst($c)});
            if($c==='categoria_pai_id'){
                $h.='<select name="categoria_pai_id" data-categoria-superior><option value="">Nenhuma (categoria principal)</option>';
                $nomes=array_column($empresas,'nome','id');
                foreach($arvore as $a){
                    if($a['tipo_categoria']!=='SINTETICA'||!isset($nomes[$a['empresa_id']])||(int)$a['id']===(int)($r['id']??0)||in_array((int)($r['id']??0),$a['ancestrais'],true)||(!(int)$a['ativa']&&(int)$a['id']!==(int)$v))continue;
                    $h.='<option value="'.(int)$a['id'].'" data-empresa="'.(int)$a['empresa_id'].'" data-natureza="'.self::e($a['natureza']).'"'.((int)$a['id']===(int)$v?' selected':'').'>'.self::e((count($empresas)>1?$nomes[$a['empresa_id']].' — ':'').$a['caminho']).'</option>';
                }
                $h.='</select></label>';continue;
            }
            $op=match($c){'tipo'=>$tipo==='pessoas'?['FISICA','JURIDICA']:['CAIXA','BANCO','CARTEIRA'],'natureza'=>['RECEITA','DESPESA'],'tipo_categoria'=>['ANALITICA','SINTETICA'],'cliente','fornecedor','funcionario','socio'=>['0','1'],default=>[]};
            if($op){$h.='<select name="'.$c.'" required>';foreach($op as $o)$h.='<option value="'.$o.'" '.((string)$v===$o?'selected':'').'>'.self::e(in_array($c,['cliente','fornecedor','funcionario','socio'],true)?($o==='1'?'Sim':'Não'):($tipo==='pessoas'&&$c==='tipo'?($o==='FISICA'?'Pessoa física':'Pessoa jurídica'):($c==='tipo_categoria'?($o==='SINTETICA'?'Sintética':'Analítica'):$o))).'</option>';$h.='</select>';}
            else {$max=match($c){'nome'=>$tipo==='pessoas'?180:150,'email'=>190,'telefone'=>40,'documento'=>18,'nome_fantasia','logradouro'=>180,'cep'=>9,'numero','inscricao_estadual','inscricao_municipal'=>30,'apelido','complemento','bairro','municipio'=>120,'uf'=>2,default=>0};$h.='<input type="'.($c==='email'?'email':($c==='telefone'?'tel':'text')).'" name="'.$c.'" value="'.self::e($v).'"'.($max?' maxlength="'.$max.'"':'').($c==='nome'?' required':'').'>';}
            $h.='</label>';
        }
        if($grupo!=='')$h.='</div></fieldset>';
        }return $h.'<div class="ui-acoes ui-rodape-formulario"><button class="ui-acao ui-novo">Salvar</button></div></form>';
    }
}
