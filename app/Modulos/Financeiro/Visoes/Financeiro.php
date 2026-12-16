<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Financeiro\Visoes;
use Fulcrum\Nucleo\ProtecaoCsrf;
use Fulcrum\Nucleo\IdentificacaoPessoa;
use Fulcrum\Modulos\Financeiro\Servicos\PessoasFinanceiras;
final class Financeiro {
    private static function e($v):string{return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
    private static function inicio(string $acao,int $empresa,string $natureza,array $contexto=[]):string{return '<form method="post" enctype="multipart/form-data" action="/financeiro"><input type="hidden" name="csrf" value="'.self::e(ProtecaoCsrf::token()).'"><input type="hidden" name="acao" value="'.$acao.'"><input type="hidden" name="empresa_id" value="'.$empresa.'"><input type="hidden" name="natureza" value="'.$natureza.'"><input type="hidden" name="retorno_consulta" value="'.self::e(http_build_query($contexto)).'">';}
    private static function select(string $campo,string $rotulo,array $linhas,bool $opcional=false):string{
        $h='<label>'.self::e($rotulo).'<select name="'.$campo.'" '.($opcional?'':'required').'><option value="">Selecione</option>';
        foreach($linhas as $l)$h.='<option value="'.(int)$l['id'].'">'.self::e($l['nome']).'</option>';
        return $h.'</select></label>';
    }
    private static function anexo(bool $baixa=false):string {
        $h='<fieldset><legend>Documento opcional</legend><label>Tipo<select name="anexo_tipo">';
        foreach(['NOTA_FISCAL'=>'Nota fiscal','FATURA'=>'Fatura','BOLETO'=>'Boleto','COMPROVANTE'=>'Comprovante','COBRANCA'=>'Cobrança','OUTRO'=>'Outro'] as $k=>$l)$h.='<option value="'.$k.'"'.($k===($baixa?'COMPROVANTE':'NOTA_FISCAL')?' selected':'').'>'.$l.'</option>';
        return $h.'</select></label><label>Descrição do anexo<input name="anexo_descricao" maxlength="180"></label><label>Arquivo PDF/JPEG/PNG até 10 MiB<input type="file" name="arquivo" accept=".pdf,.jpg,.jpeg,.png"></label><p>Se selecionar arquivo, informe a descrição. Outros documentos podem ser incluídos após salvar.</p></fieldset>';
    }
    private static function periodicidade():string{return '<label>Periodicidade<select name="modo"><option value="mensal">Mensal</option><option value="semanal">Semanal</option><option value="quinzenal">Quinzenal (15 dias)</option><option value="intervalo">Intervalo personalizado</option><option value="prazos">Prazos negociados</option><option value="datas">Datas e valores individuais</option></select></label><label>Intervalo personalizado (dias)<input name="intervalo" type="number" min="1" max="365" value="30"></label><label>Prazos em dias a partir da data-base (ex.: 30/60/90)<input name="prazos"></label><label>Parcelas individuais (uma por linha: AAAA-MM-DD;valor)<textarea name="parcelas_personalizadas" rows="5" placeholder="2026-12-10;500,00"></textarea></label><div class="previa-parcelas"></div><button type="button" class="gerar-previa">Gerar prévia editável</button>'; }
    public static function renderizar(\PDO $db,array $empresas,array $editaveis,array $parcelas,string $natureza,int $pagina=1,bool $mais=false,string $anexos='todos',?int $empresa=null,string $periodo='atual',?string $inicio=null,?string $fim=null,array $indicadores=[]):string{
        $contexto=['natureza'=>$natureza,'anexos'=>$anexos,'empresa'=>$empresa??'todas','periodo'=>$periodo,'inicio'=>$inicio,'fim'=>$fim];
        $urlPeriodo='/financeiro?'.self::e(http_build_query($contexto));
        $seletor='<form method="get" action="/financeiro" class="financeiro-periodo" data-periodo-financeiro><input type="hidden" name="natureza" value="'.$natureza.'"><input type="hidden" name="anexos" value="'.self::e($anexos).'"><input type="hidden" name="empresa" value="'.self::e($empresa??'todas').'"><label class="periodo-opcao"><select aria-label="Período" name="periodo">';
        if($periodo==='mes')$seletor.='<option value="mes" selected disabled>Mês selecionado</option>';
        foreach(['hoje'=>'Hoje','semana'=>'Esta semana','anterior'=>'Mês passado','atual'=>'Este mês','proximo'=>'Próximo mês','todos'=>'Todo o período','personalizado'=>'Escolher período'] as $k=>$l)$seletor.='<option value="'.$k.'"'.($periodo===$k?' selected':'').'>'.$l.'</option>';
        $seletor.='</select></label><span class="periodo-personalizado"><label>De<input type="date" name="inicio" value="'.self::e($inicio??'').'"></label><label>Até<input type="date" name="fim" value="'.self::e($fim??'').'"></label><button class="ui-acao">Consultar</button></span></form>';
        $referencia=new \DateTimeImmutable($inicio??date('Y-m-01'));
        $mes=$referencia->modify('first day of this month');
        $navegacao='';
        foreach([-1=>'‹',1=>'›'] as $passo=>$rotulo){
            $alvo=$mes->modify(($passo<0?'-1':'+1').' month');
            $parametros=array_replace($contexto,['periodo'=>'mes','inicio'=>$alvo->format('Y-m-01'),'fim'=>$alvo->format('Y-m-t')]);
            $navegacao.='<a class="ui-acao" aria-label="'.($passo<0?'Mês anterior':'Próximo mês').'" href="/financeiro?'.self::e(http_build_query($parametros)).'">'.self::e($rotulo).'</a>';
        }
        $rotuloPeriodo=$inicio!==null&&$fim!==null?\Fulcrum\Nucleo\Formato::data($inicio).' a '.\Fulcrum\Nucleo\Formato::data($fim):'Todo o período';
        $seletor='<div class="financeiro-navegacao">'.$navegacao.'<span>'.self::e($rotuloPeriodo).'</span>'.$seletor.'</div>';
        $camposPeriodo='<input type="hidden" name="periodo" value="'.self::e($periodo).'"><input type="hidden" name="inicio" value="'.self::e($inicio??'').'"><input type="hidden" name="fim" value="'.self::e($fim??'').'">';
        $botoes='';
        $filtros='<button type="button" class="ui-acao" data-ui-painel aria-controls="financeiro-filtros" aria-expanded="false">Filtrar</button>';
        $h='<section class="ui-painel ui-filtros filtros-financeiros" id="financeiro-filtros" data-ui-aberto="'.($anexos!=='todos'||$empresa!==null?'true':'false').'"><form method="get" action="/financeiro"><input type="hidden" name="natureza" value="'.$natureza.'">'.$camposPeriodo.'<label>Documentos:<select name="anexos">';
        foreach(['todos'=>'Todos','com'=>'Com anexos','sem'=>'Sem anexos'] as $k=>$rotulo)$h.='<option value="'.$k.'"'.($anexos===$k?' selected':'').'>'.$rotulo.'</option>';
        $h.='</select></label>';
        if(count($empresas)>1){$h.='<label>Empresa<select name="empresa"><option value="todas">Todas as autorizadas</option>';foreach($empresas as $x)$h.='<option value="'.(int)$x['id'].'"'.($empresa===(int)$x['id']?' selected':'').'>'.self::e($x['nome']).'</option>';$h.='</select></label>';}
        $h.='<div class="ui-acoes ui-rodape-formulario"><a class="ui-acao" href="/financeiro?natureza='.$natureza.'">Limpar filtros</a><button type="submit" class="ui-acao">Aplicar filtros</button></div></form></section>';
        $nomes=array_column($empresas,'nome','id');$ids=array_map('intval',array_column($editaveis,'id'));$contas=[];
        foreach($editaveis as $e){
            $id=(int)$e['id'];$listas=[];
            $listas['pessoas']=PessoasFinanceiras::listar($db,$id);
            foreach(['categorias_financeiras'=>"ativa=1 AND natureza=".$db->quote($natureza),'centros_custo'=>'ativo=1','contas_financeiras'=>'ativa=1'] as $t=>$f){
                $s=$db->prepare("SELECT id,nome FROM $t WHERE empresa_id=? AND $f ORDER BY nome");$s->execute([$id]);$listas[$t]=$s->fetchAll(\PDO::FETCH_ASSOC);
            }
            $contas[$id]=$listas['contas_financeiras'];
            $janela='novo-financeiro-'.$id;
            $botoes.='<button type="button" class="novo-lancamento ui-acao ui-novo" data-janela="'.$janela.'" aria-haspopup="dialog">+ Novo lançamento'.(count($editaveis)>1?' — '.self::e($e['nome']):'').'</button>';
            $h.='<dialog id="'.$janela.'" class="janela-sobreposta" aria-labelledby="'.$janela.'-titulo"><header class="janela-sobreposta-cabecalho"><h3 id="'.$janela.'-titulo">Novo lançamento — '.self::e($e['nome']).'</h3><button type="button" class="janela-fechar" aria-label="Fechar">×</button></header><section class="janela-sobreposta-corpo">'.self::inicio('criar',$id,$natureza,$contexto).
            SeletorPessoa::renderizar($natureza,$listas['pessoas']).self::select('categoria_id','Categoria',$listas['categorias_financeiras']).self::select('centro_custo_id','Centro de custo',$listas['centros_custo'],true).
            '<label>Descrição<input name="descricao" maxlength="250" required></label><label>Documento<input name="documento" maxlength="100"></label><label>Observações<textarea name="observacoes" maxlength="2000" rows="4"></textarea></label><label>Emissão<input type="date" name="data_emissao" required></label><label>Competência<input type="date" name="data_competencia" required></label><label>Valor total (R$)<input name="valor" type="number" data-moeda-br min="0.01" step="0.01" required></label><label>Número de parcelas<input name="quantidade" type="number" min="1" max="360" value="1" required></label><label>Primeiro vencimento / data-base<input type="date" name="vencimento" required></label>'.self::periodicidade().self::anexo().'<button>Salvar título</button></form></section></dialog>';
        }
        $resumo='';
        if($indicadores){
            $resumo='<section class="financeiro-resumo" aria-label="Resumo do período"><div class="financeiro-resumo-itens">';
            foreach(['total'=>'Total não cancelado','liquidado'=>($natureza==='RECEITA'?'Recebido (principal)':'Pago (principal)'),'aberto'=>'Em aberto','vencido'=>'Vencido','vencido_anterior'=>'Venc. anterior (fora dos totais)','cancelado'=>'Cancelado'] as $chave=>$rotulo)$resumo.='<div><strong>'.self::e($rotulo).'</strong><p>'.self::e(\Fulcrum\Nucleo\Formato::moeda($indicadores[$chave]??0)).'</p></div>';
            $resumo.='</div></section>';
        }
        $h='<div class="ui-cadastro financeiro-consulta"><div class="ui-acoes">'.$botoes.$filtros.'</div>'.$seletor.$h;
        $baixas=[];$pids=[];
        foreach($parcelas as $p)if(in_array((int)$p['empresa_id'],$ids,true)&&!$p['cancelado'])$pids[]=(int)$p['id'];
        if($pids&&$ids){
            $mp=implode(',',array_fill(0,count($pids),'?'));$me=implode(',',array_fill(0,count($ids),'?'));
            $s=$db->prepare("SELECT b.id,b.empresa_id,b.parcela_id,b.data_baixa,b.principal FROM baixas_financeiras b WHERE b.empresa_id IN ($me) AND b.parcela_id IN ($mp) AND b.estorno_de IS NULL AND NOT EXISTS(SELECT 1 FROM baixas_financeiras x WHERE x.estorno_de=b.id AND x.empresa_id=b.empresa_id) ORDER BY b.data_baixa,b.id");
            $s->execute([...$ids,...$pids]);
            foreach($s->fetchAll(\PDO::FETCH_ASSOC) as $b)$baixas[$b['empresa_id']][$b['parcela_id']][]=$b;
        }
        if(!$parcelas){
            $rotulo=$natureza==='RECEITA'?'a receber':'a pagar';
            $h.='<div class="painel estado-vazio"><strong>'.($pagina===1?'Nenhuma conta '.$rotulo.' no período selecionado':'Nenhum registro nesta página').'</strong><p>'.($pagina===1?($editaveis?'Utilize a opção Novo lançamento para cadastrar uma conta.':'Não há registros para as empresas selecionadas.'):'Retorne à página anterior.').'</p></div>';
            return $h.($pagina>1?'<p><a href="'.$urlPeriodo.'&amp;pagina='.($pagina-1).'">Anterior</a></p>':''). $resumo.'</div>';
        }
        $h.='<p class="ui-listagem-info">Até 50 parcelas por página, ordenadas por vencimento.</p><div class="tabela-rolagem ui-listagem"><table><thead><tr><th>Vencimento</th><th>Descrição</th><th>'.SeletorPessoa::rotulo($natureza).'</th><th>Empresa</th><th>Parcela</th><th>Valor (R$)</th><th>Saldo (R$)</th><th>Situação</th><th>Ações</th></tr></thead><tbody>';
        $janelas='';$origens=[];
        foreach($parcelas as $p){
            $id=(int)$p['empresa_id'];$pid=(int)$p['id'];
            $titulo=(int)$p['titulo_id'];
            $chave=$id.':'.$titulo;
            if(!array_key_exists($chave,$origens))$origens[$chave]=\Fulcrum\Modulos\Financeiro\Servicos\Edicao::origemContratual($db,$id,$titulo);
            $contrato=$origens[$chave];
            $estado=$p['cancelado']?'Cancelado':((float)$p['saldo']<=0?'Quitado':($p['vencimento']<date('Y-m-d')?'Vencido':((float)$p['saldo']<(float)$p['valor']?'Parcial':'Em aberto')));
            $classe=match($estado){'Cancelado'=>'cancelado','Quitado'=>'quitado','Vencido'=>'vencido','Parcial'=>'parcial',default=>'aberto'};
            $h.='<tr><td>'.self::e(\Fulcrum\Nucleo\Formato::data($p['vencimento'])).'</td><td>'.self::e($p['descricao']).($contrato!==null?'<br><small>Origem: contrato #'.$contrato.' — edição bloqueada</small>':'').'</td><td>'.IdentificacaoPessoa::renderizar($p['pessoa']??null,$p['nome_fantasia']??null,$p['apelido']??null).'</td><td>'.self::e($nomes[$id]??'').'</td><td>'.(int)$p['numero'].'/'.(int)($p['total_parcelas']??$p['numero']).'</td><td class="valor-tabela">'.self::e(\Fulcrum\Nucleo\Formato::numero($p['valor'])).'</td><td class="valor-tabela">'.self::e(\Fulcrum\Nucleo\Formato::numero($p['saldo'])).'</td><td><span class="situacao-financeira '.$classe.'">'.$estado.'</span></td><td><div class="acoes-registro"><a class="acao-icone" data-icone="anexo" title="Documentos: '.(int)$p['anexos'].'" aria-label="Documentos: '.(int)$p['anexos'].'" href="/financeiro/documentos?empresa='.$id.'&amp;titulo='.(int)$p['titulo_id'].'">Documentos</a>';
            $linha=$h;$h='';
            if(in_array($id,$ids,true)&&!$p['cancelado']){
                if($contrato===null){
                if((float)$p['saldo']>0)$h.='<details><summary>Editar parcela</summary>'.self::inicio('editar_parcela',$id,$natureza,$contexto).'<input type="hidden" name="parcela_id" value="'.$pid.'"><label>Vencimento<input type="date" name="vencimento" value="'.self::e($p['vencimento']).'" required></label><label>Valor<input type="number" data-moeda-br name="valor" min="0.01" step="0.01" value="'.self::e($p['valor']).'" required></label><button>Salvar parcela</button></form></details>';
                $h.='<p><a href="/financeiro/editar?empresa='.$id.'&amp;titulo='.(int)$p['titulo_id'].'">Editar título / reparcelar</a> | <a href="/financeiro/duplicar?empresa='.$id.'&amp;titulo='.(int)$p['titulo_id'].'">Duplicar título</a></p>';
                $h.='<details><summary>Cancelar título inteiro</summary>'.self::inicio('cancelar',$id,$natureza,$contexto).'<input type="hidden" name="titulo_id" value="'.(int)$p['titulo_id'].'"><p>Todas as parcelas serão canceladas. Estorne previamente as baixas.</p><button>Confirmar cancelamento</button></form></details>';
                }
                if((float)$p['saldo']>0)$h.='<details><summary>Registrar baixa</summary>'.self::inicio('baixa',$id,$natureza,$contexto).'<input type="hidden" name="parcela_id" value="'.$pid.'">'.self::select('conta_id','Conta',$contas[$id]).'<label>Data<input type="date" name="data_baixa" required></label><label>Principal<input type="number" data-moeda-br name="principal" min="0.01" step="0.01" max="'.self::e($p['saldo']).'" required></label>';
                if((float)$p['saldo']>0){foreach(['juros','multa','desconto'] as $c)$h.='<label>'.ucfirst($c).'<input type="number" data-moeda-br name="'.$c.'" min="0" step="0.01" value="0" required></label>';$h.=self::anexo(true).'<button>Registrar</button></form></details>';}
                foreach(($baixas[$id][$pid]??[]) as $b)$h.='<details><summary>Estornar baixa de '.self::e(\Fulcrum\Nucleo\Formato::moeda($b['principal'])).' em '.self::e(\Fulcrum\Nucleo\Formato::data($b['data_baixa'])).'</summary>'.self::inicio('estorno',$id,$natureza,$contexto).'<input type="hidden" name="parcela_id" value="'.$pid.'"><input type="hidden" name="estorno_id" value="'.(int)$b['id'].'"><label>Data do estorno<input type="date" name="data_baixa" required></label><button>Confirmar estorno</button></form></details>';
            }
            $acoes=$h;$h=$linha;
            if($contrato!==null)$h.='<a class="acao-icone" data-icone="ver" title="Consultar contrato de origem" aria-label="Consultar contrato de origem" href="/comercial/contratos?empresa='.$id.'&amp;contrato='.$contrato.'">Contrato</a>';
            if($acoes!==''){
                $base='parcela-'.$id.'-'.$pid;
                $titulo=(int)$p['titulo_id'];
                if($contrato===null)$h.='<a class="acao-icone" data-icone="editar" title="Editar título ou reparcelar" aria-label="Editar título ou reparcelar" href="/financeiro/editar?empresa='.$id.'&amp;titulo='.$titulo.'">Editar título</a>';
                $h.='<details class="mais-acoes"><summary title="Mais opções" aria-label="Mais opções">⋯</summary><div class="mais-acoes-conteudo">';
                if($contrato===null)$h.='<a class="acao-icone" data-icone="duplicar" title="Duplicar título" aria-label="Duplicar título" href="/financeiro/duplicar?empresa='.$id.'&amp;titulo='.$titulo.'">Duplicar</a>';
                // Cada formulário mantém sua ação, autorização e token originais.
                preg_match_all('~<details><summary>(.*?)</summary>(.*?)</details>~s',$acoes,$blocos,PREG_SET_ORDER);
                foreach($blocos as $i=>$bloco){
                    $rotulo=html_entity_decode(strip_tags($bloco[1]),ENT_QUOTES,'UTF-8');
                    $icone=match(true){
                        str_starts_with($rotulo,'Editar parcela')=>'calendario',
                        str_starts_with($rotulo,'Cancelar')=>'cancelar',
                        str_starts_with($rotulo,'Registrar baixa')=>'baixa',
                        str_starts_with($rotulo,'Estornar')=>'estorno',
                        default=>'ver'
                    };
                    $janela=$base.'-'.$i;
                    $h.='<button type="button" class="acao-icone" data-icone="'.$icone.'" data-janela="'.$janela.'" aria-haspopup="dialog" aria-controls="'.$janela.'" title="'.self::e($rotulo).'" aria-label="'.self::e($rotulo).'">'.self::e($rotulo).'</button>';
                    $janelas.='<dialog id="'.$janela.'" class="janela-sobreposta" aria-labelledby="'.$janela.'-titulo"><header class="janela-sobreposta-cabecalho"><h3 id="'.$janela.'-titulo">'.self::e($rotulo).' — '.self::e($p['descricao']).' — parcela '.(int)$p['numero'].'</h3><button type="button" class="janela-fechar" aria-label="Fechar">×</button></header><section class="janela-sobreposta-corpo">'.$bloco[2].'</section></dialog>';
                }
                $h.='</div></details>';
            }
            $h.='</div></td></tr>';
        }
        $url=$urlPeriodo.'&amp;pagina=';
        return $h.'</tbody></table></div>'.$janelas.'<p class="rodape-financeiro">'.(int)($parcelas[0]['total_registros']??count($parcelas)).((int)($parcelas[0]['total_registros']??count($parcelas))===1?' registro':' registros').' — Página '.$pagina.' de '.max(1,(int)ceil(($parcelas[0]['total_registros']??count($parcelas))/50)) .($pagina>1?' | ':'').($pagina>1?'<a href="'.$url.($pagina-1).'">Anterior</a>':'').($mais&&$pagina<100000?' | ':'').($mais&&$pagina<100000?'<a href="'.$url.($pagina+1).'">Próxima</a>':'').'</p>'.$resumo.'</div>';
    }
}
