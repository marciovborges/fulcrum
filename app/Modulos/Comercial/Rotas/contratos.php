<?php
declare(strict_types=1);
use Fulcrum\Nucleo\Autenticacao;
use Fulcrum\Nucleo\BancoDados;
use Fulcrum\Nucleo\ProtecaoCsrf;
use Fulcrum\Modulos\Comercial\Servicos\Contratos;
use Fulcrum\Modulos\Comercial\Servicos\Cobrancas;
use Fulcrum\Modulos\Comercial\Servicos\ReajusteAntecipado;
use Fulcrum\Modulos\Comercial\Visoes\CarteiraContratos;
use Fulcrum\Modulos\Financeiro\Servicos\CadastrosBasicos;
$r->adicionar('GET','/comercial/contratos/catalogo',static function():void{
 header('Content-Type: application/json; charset=UTF-8');
 header('Cache-Control: no-store');
 try{
 if(!Autenticacao::autenticado()){http_response_code(401);echo '{"erro":"Sessão expirada."}';return;}
 if(\Fulcrum\Nucleo\Ambiente::obter('ESTOQUE_HABILITADO','false')!=='true')throw new DomainException('Catálogo indisponível.');
 $e=filter_var($_GET['empresa']??null,FILTER_VALIDATE_INT);
 $termo=$_GET['termo']??'';
 if(!$e||$e<1||!is_string($termo))throw new DomainException('Pesquisa inválida.');
 $dados=\Fulcrum\Modulos\Estoque\Servicos\Servicos::pesquisarParaContrato(BancoDados::central(),(int)$_SESSION['usuario_id'],(int)($_SESSION['organizacao_id']??0),$e,$termo);
 echo json_encode(array_map(static fn($v)=>['id'=>(int)$v['id'],'nome'=>$v['nome'],'codigo'=>$v['codigo_interno'],'unidade'=>$v['unidade_cobranca'],'preco'=>$v['preco']],$dados),JSON_THROW_ON_ERROR);
 }catch(DomainException $x){http_response_code(403);echo '{"erro":"Pesquisa indisponível."}';}
 catch(Throwable $x){http_response_code(500);echo '{"erro":"Falha na pesquisa."}';}
});
$r->adicionar('GET','/comercial/contratos',static function():void{
 if(!Autenticacao::autenticado())ir('/login');
 try{
 $c=BancoDados::central();$u=(int)$_SESSION['usuario_id'];$o=(int)($_SESSION['organizacao_id']??0);
 [$db,$emp]=CadastrosBasicos::contexto($c,$u,$o,'comercial.consultar');
 if(!$emp)throw new DomainException('Sem empresa autorizada.');
 $secao=$_GET['secao']??'consulta';
 if(!in_array($secao,['consulta','novo','editar','comerciais','financeiros','feriados'],true))throw new DomainException('Seção inválida.');
 if(in_array($secao,['novo','financeiros'],true)){
 [, $autorizadas]=CadastrosBasicos::contexto($c,$u,$o,$secao!=='financeiros'?'comercial.editar':'financeiro.consultar');
 $emp=array_values(array_filter($emp,static fn($x)=>in_array((int)$x['id'],array_map('intval',array_column($autorizadas,'id')),true)));
 if(!$emp)throw new DomainException('Sem empresa autorizada para esta seção.');
 }
 $titulos=['consulta'=>'Gestão de contratos','novo'=>'Novo contrato','editar'=>'Editar contrato','comerciais'=>'Indicadores comerciais','financeiros'=>'Indicadores financeiros','feriados'=>'Feriados'];
 if($secao==='consulta'&&!isset($_GET['contrato'])&&!isset($_GET['pendencias'])&&!isset($_GET['operacoes'])){
 $esc=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
 $nomes=array_column($emp,'nome','id');$ids=array_map('intval',array_keys($nomes));
 $empresa=$_GET['empresa']??'todas';
 if($empresa!=='todas'){$id=filter_var($empresa,FILTER_VALIDATE_INT);if(!in_array($id,$ids,true))throw new DomainException('Empresa não autorizada.');$ids=[$id];}
 $busca=$_GET['busca']??'';$estado=$_GET['estado']??'';
 if(!is_string($busca)||mb_strlen($busca)>100||!in_array($estado,['','ATIVO','SUSPENSO','ENCERRADO','CANCELADO'],true))throw new DomainException('Filtro inválido.');
 $pg=filter_var($_GET['pagina']??1,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>100000]]);if($pg===false)throw new DomainException('Página inválida.');
 $ed=[];try{[, $ed]=CadastrosBasicos::contexto($c,$u,$o,'comercial.editar');}catch(DomainException $ex){}
 $ed=array_values(array_intersect(array_map('intval',array_column($ed,'id')),array_map('intval',array_keys($nomes))));
 $acoesCobranca='';foreach($emp as $x){if(!in_array((int)$x['id'],$ids,true))continue;try{Contratos::contexto($c,$u,$o,(int)$x['id'],'comercial.cobrar');Contratos::contexto($c,$u,$o,(int)$x['id'],'financeiro.editar');$acoesCobranca.='<a class="ui-acao" href="/comercial/contratos?operacoes=1&amp;empresa='.(int)$x['id'].'">Processar cobranças mensais'.(count($emp)>1?' — '.$esc($x['nome']):'').'</a>';}catch(DomainException $ex){}}
 $h='<div class="ui-cadastro"><div class="ui-acoes">'.($ed?'<a class="ui-acao ui-novo" href="/comercial/contratos?secao=novo">+ Novo contrato</a>':'').$acoesCobranca.'<button type="button" class="ui-acao" data-ui-painel aria-controls="contratos-filtros" aria-expanded="false">Filtrar</button><a class="ui-acao" href="/comercial/contratos">Limpar filtros</a></div><section class="ui-painel ui-filtros" id="contratos-filtros"><form method="get">';
 if(count($nomes)>1){$h.='<label>Empresa<select name="empresa"><option value="todas">Todas as autorizadas</option>';foreach($nomes as $id=>$nome)$h.='<option value="'.(int)$id.'"'.((string)$empresa===(string)$id?' selected':'').'>'.$esc($nome).'</option>';$h.='</select></label>';}
 $h.='<label>Pesquisar<input name="busca" maxlength="100" value="'.$esc($busca).'"></label><label>Situação<select name="estado">';
 foreach([''=>'Todas','ATIVO'=>'Ativo','SUSPENSO'=>'Suspenso','ENCERRADO'=>'Encerrado','CANCELADO'=>'Cancelado'] as $k=>$l)$h.='<option value="'.$k.'"'.($estado===$k?' selected':'').'>'.$l.'</option>';
 $h.='</select></label><button>Aplicar filtros</button></form></section>';
 $sql='SELECT c.id,c.empresa_id,c.numero,c.descricao,c.situacao,c.modalidade_cobranca,p.nome cliente,p.apelido,p.nome_fantasia,(SELECT COUNT(*) FROM contratos_parcelas cp WHERE cp.empresa_id=c.empresa_id AND cp.contrato_id=c.id) parcelas_geradas,(SELECT COUNT(*) FROM contratos_cobrancas cc WHERE cc.empresa_id=c.empresa_id AND cc.contrato_id=c.id) cobrancas_geradas,COALESCE((SELECT v.valor FROM contratos_valores v WHERE v.empresa_id=c.empresa_id AND v.contrato_id=c.id AND v.competencia<=LEAST(?,COALESCE(DATE_FORMAT(c.termino,\'%Y-%m-01\'),\'9999-12-01\')) ORDER BY v.competencia DESC LIMIT 1),(SELECT v.valor FROM contratos_valores v WHERE v.empresa_id=c.empresa_id AND v.contrato_id=c.id ORDER BY v.competencia ASC LIMIT 1)) valor_mensal FROM contratos c JOIN pessoas p ON p.empresa_id=c.empresa_id AND p.id=c.pessoa_id WHERE c.empresa_id IN ('.implode(',',array_fill(0,count($ids),'?')).')';$args=[date('Y-m-01'),...$ids];
 if($estado!==''){$sql.=' AND c.situacao=?';$args[]=$estado;}
 if($busca!==''){$sql.=' AND (CONVERT(c.numero USING utf8mb4) COLLATE utf8mb4_unicode_ci LIKE CONCAT(CHAR(37),REPLACE(REPLACE(REPLACE(CONVERT(? USING utf8mb4),CHAR(33),CHAR(33,33)),CHAR(37),CHAR(33,37)),CHAR(95),CHAR(33,95)),CHAR(37)) COLLATE utf8mb4_unicode_ci ESCAPE CHAR(33) OR CONVERT(c.descricao USING utf8mb4) COLLATE utf8mb4_unicode_ci LIKE CONCAT(CHAR(37),REPLACE(REPLACE(REPLACE(CONVERT(? USING utf8mb4),CHAR(33),CHAR(33,33)),CHAR(37),CHAR(33,37)),CHAR(95),CHAR(33,95)),CHAR(37)) COLLATE utf8mb4_unicode_ci ESCAPE CHAR(33) OR CONVERT(p.nome USING utf8mb4) COLLATE utf8mb4_unicode_ci LIKE CONCAT(CHAR(37),REPLACE(REPLACE(REPLACE(CONVERT(? USING utf8mb4),CHAR(33),CHAR(33,33)),CHAR(37),CHAR(33,37)),CHAR(95),CHAR(33,95)),CHAR(37)) COLLATE utf8mb4_unicode_ci ESCAPE CHAR(33) OR CONVERT(p.apelido USING utf8mb4) COLLATE utf8mb4_unicode_ci LIKE CONCAT(CHAR(37),REPLACE(REPLACE(REPLACE(CONVERT(? USING utf8mb4),CHAR(33),CHAR(33,33)),CHAR(37),CHAR(33,37)),CHAR(95),CHAR(33,95)),CHAR(37)) COLLATE utf8mb4_unicode_ci ESCAPE CHAR(33) OR CONVERT(p.nome_fantasia USING utf8mb4) COLLATE utf8mb4_unicode_ci LIKE CONCAT(CHAR(37),REPLACE(REPLACE(REPLACE(CONVERT(? USING utf8mb4),CHAR(33),CHAR(33,33)),CHAR(37),CHAR(33,37)),CHAR(95),CHAR(33,95)),CHAR(37)) COLLATE utf8mb4_unicode_ci ESCAPE CHAR(33))';array_push($args,$busca,$busca,$busca,$busca,$busca);}
 $q=$db->prepare($sql.' ORDER BY c.id DESC,c.empresa_id LIMIT 21 OFFSET '.(($pg-1)*20));$q->execute($args);$linhas=$q->fetchAll(PDO::FETCH_ASSOC);
 $h.='<div class="tabela-rolagem ui-listagem"><table><thead><tr><th>Número</th><th>Descrição</th><th>Cliente</th><th>Empresa</th><th class="valor-monetario">Valor mensal</th><th>Parcelas</th><th>Situação</th><th>Ações</th></tr></thead><tbody>';
 foreach(array_slice($linhas,0,20) as $v)$h.='<tr><td>'.$esc($v['numero']).'</td><td>'.$esc($v['descricao']).'</td><td>'.CarteiraContratos::cliente($v).'</td><td>'.$esc($nomes[$v['empresa_id']]).'</td><td class="valor-monetario">'.($v['valor_mensal']===null?'—':$esc(\Fulcrum\Nucleo\Formato::moeda($v['valor_mensal']))).'</td><td>'.CarteiraContratos::parcelas($v).'</td><td>'.$esc($v['situacao']).'</td><td><a class="acao-icone" data-icone="ver" aria-label="Abrir contrato" href="'.$esc('/comercial/contratos?'.http_build_query(['empresa'=>(int)$v['empresa_id'],'contrato'=>(int)$v['id'],'carteira_empresa'=>$empresa,'busca'=>$busca,'estado'=>$estado,'pagina'=>$pg])).'">Abrir contrato</a></td></tr>';
 if(!$linhas)$h.='<tr><td colspan="8">Nenhum contrato encontrado.</td></tr>';
 $h.='</tbody></table></div><p>';
 foreach([$pg-1=>'Anterior',$pg+1=>'Próxima'] as $n=>$rotulo)if(($n>0&&$n<$pg)||($n>$pg&&count($linhas)>20))$h.='<a class="ui-acao" href="/comercial/contratos?'.$esc(http_build_query(['empresa'=>$empresa,'busca'=>$busca,'estado'=>$estado,'pagina'=>$n,'_ui_filtro'=>$_GET['_ui_filtro']??''])).'">'.$rotulo.'</a> ';
 $h.='</p>';

 pagina($titulos[$secao],$h.'</div>');return;
 }
 if(in_array($secao,['comerciais','financeiros'],true)){
 $esc=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
 $nomes=array_column($emp,'nome','id');$ids=array_map('intval',array_keys($nomes));$empresa=$_GET['empresa']??'todas';
 if($empresa!=='todas'){$id=filter_var($empresa,FILTER_VALIDATE_INT);if(!in_array($id,$ids,true))throw new DomainException('Empresa não autorizada.');$ids=[$id];}
 $h='<div class="ui-cadastro"><div class="ui-acoes">';
 if(count($nomes)>1)$h.='<button type="button" class="ui-acao" data-ui-painel aria-controls="indicadores-filtros" aria-expanded="false">Filtrar</button><a class="ui-acao" href="/comercial/contratos?secao='.$secao.'">Limpar filtros</a>';
 $h.='</div>';
 if(count($nomes)>1){$h.='<section id="indicadores-filtros" class="ui-painel ui-filtros"><form method="get"><input type="hidden" name="secao" value="'.$secao.'"><label>Empresa<select name="empresa"><option value="todas">Todas as autorizadas</option>';foreach($nomes as $id=>$nome)$h.='<option value="'.(int)$id.'"'.((string)$empresa===(string)$id?' selected':'').'>'.$esc($nome).'</option>';$h.='</select></label><button>Aplicar filtros</button></form></section>';}
 $h.='<section class="painel"><p>Empresas consideradas: '.$esc(implode(', ',array_intersect_key($nomes,array_flip($ids)))).'</p><dl>';
 if($secao==='comerciais'){
 foreach(\Fulcrum\Modulos\Comercial\Servicos\Indicadores::consultar($db,$ids,date('Y-m-d')) as $nome=>$valor)$h.='<dt>'.$esc($nome).'</dt><dd>'.$esc($valor).'</dd>';
 $h.='</dl><p>Valores nominais contratados, não recebimentos.</p>';
 }else{
 $fin=\Fulcrum\Modulos\Comercial\Servicos\Indicadores::financeiros($db,$ids,date('Y-m-d'));
 foreach($fin['resumo'] as $nome=>$valor)$h.='<dt>'.$esc($nome).'</dt><dd>'.$esc($valor).'</dd>';
 $h.='</dl><div class="ui-listagem"><table><thead><tr><th>Competência</th><th>Títulos</th><th>Valor emitido</th></tr></thead><tbody>';
 foreach($fin['historico'] as $x)$h.='<tr><td>'.$esc(\Fulcrum\Nucleo\Formato::competencia($x['competencia'])).'</td><td>'.(int)$x['quantidade'].'</td><td>'.$esc(\Fulcrum\Nucleo\Formato::moeda($x['total'])).'</td></tr>';
 $h.='</tbody></table></div>';
 }
 pagina($titulos[$secao],$h.'</section></div>');return;
 }
 if($secao==='editar'&&(!isset($_GET['empresa'],$_GET['contrato'])||$_GET['empresa']==='todas'))throw new DomainException('Informe a empresa e o contrato.');
 if($secao==='consulta'&&(isset($_GET['contrato'])||isset($_GET['pendencias'])||isset($_GET['operacoes']))&&(!isset($_GET['empresa'])||$_GET['empresa']==='todas'))throw new DomainException('Informe a empresa do registro.');
 if($secao==='novo'&&count($emp)>1&&!isset($_GET['empresa'])){
 $esc=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
 $h='<div class="ui-cadastro"><section class="ui-painel ui-filtros" data-ui-aberto="true"><form method="get"><input type="hidden" name="secao" value="novo"><label>Empresa responsável<select name="empresa" required><option value="">Selecione</option>';
 foreach($emp as $x)$h.='<option value="'.(int)$x['id'].'">'.$esc($x['nome']).'</option>';
 pagina($titulos[$secao],$h.'</select></label><button>Continuar</button></form></section></div>');return;
 }
 $e=filter_var($secao==='feriados'&&($_GET['empresa']??'todas')==='todas'?$emp[0]['id']:($_GET['empresa']??$emp[0]['id']),FILTER_VALIDATE_INT);if(!$e||!in_array($e,array_map('intval',array_column($emp,'id')),true))throw new DomainException('Empresa inválida.');
 Contratos::contexto($c,$u,$o,$e,'comercial.consultar');
 $editar=false;try{Contratos::contexto($c,$u,$o,$e,'comercial.editar');$editar=true;}catch(DomainException $x){}
 $cobrar=false;try{Contratos::contexto($c,$u,$o,$e,'comercial.cobrar');Contratos::contexto($c,$u,$o,$e,'financeiro.editar');$cobrar=true;}catch(DomainException $x){}
 $esc=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
 $h='<form method="get"><input type="hidden" name="secao" value="'.$secao.'"><label>Empresa<select name="empresa">';
 foreach($emp as $x)$h.='<option value="'.(int)$x['id'].'"'.((int)$x['id']===$e?' selected':'').'>'.$esc($x['nome']).'</option>';
 if(in_array($secao,['consulta','comerciais','financeiros'],true))$h.='<option value="todas">Consolidar empresas selecionadas</option>';
 $h.='</select></label><button>Consultar</button></form>';
 if(count($emp)===1||isset($_GET['contrato']))$h='';
 $form=static fn($acao,$id=0)=>'<form method="post" enctype="multipart/form-data" action="/comercial/contratos"><input type="hidden" name="csrf" value="'.$esc(ProtecaoCsrf::token()).'"><input type="hidden" name="empresa" value="'.$e.'"><input type="hidden" name="acao" value="'.$acao.'"><input type="hidden" name="id" value="'.$id.'">'.($id?'<input type="hidden" name="carteira_empresa" value="'.$esc(($_GET['carteira_empresa']??'')==='todas'?'todas':$e).'"><input type="hidden" name="carteira_busca" value="'.$esc(is_string($_GET['busca']??null)?$_GET['busca']:'').'"><input type="hidden" name="carteira_estado" value="'.$esc(is_string($_GET['estado']??null)?$_GET['estado']:'').'"><input type="hidden" name="carteira_pagina" value="'.$esc(is_string($_GET['pagina']??null)?$_GET['pagina']:'1').'">':'');
 if($secao==='consulta'&&!isset($_GET['contrato'])){
 if($cobrar){
 $p=Cobrancas::pendencias($db,$e,date('Y-m-d'));
 $h.='<section class="painel ui-cadastro"><h3>Processar cobranças mensais — '.$esc(\Fulcrum\Nucleo\Formato::competencia(date('Y-m-01'))).'</h3><p>Confira o diagnóstico antes da emissão. A elegibilidade será revalidada no processamento; cada cobrança é gravada separadamente.</p>';
 if($p['limite'])$h.='<p>Carteira superior ao limite de mil contratos para diagnóstico. Emissão coletiva indisponível nesta tela.</p>';
 else{
 $rotulos=['EMITIDA'=>'Já vinculada a título','FORA_VIGENCIA'=>'Fora da vigência','AGUARDANDO'=>'Aguardando data','REVISAO'=>'Revisão de suspensão','ELEGIVEL'=>'Pendente de emissão','FALHA'=>'Falha de validação'];
 $h.='<div class="contrato-grade">';
 foreach($p['contagens'] as $k=>$n)$h.='<div><strong>'.$esc($rotulos[$k]??$k).'</strong><p>'.(int)$n.'</p></div>';
 $total=0;foreach($p['detalhes'] as $x)$total+=(int)($x['centavos']??0);
 $h.='</div>'.$form('lote').'<div data-lote-cobrancas><div class="tabela-rolagem ui-listagem"><table><thead><tr><th><input type="checkbox" data-lote-todos checked aria-label="Selecionar todos os elegíveis"></th><th>Contrato</th><th>Competência</th><th>Valor (R$)</th><th>Situação</th></tr></thead><tbody>';
 foreach($p['detalhes'] as $x)$h.='<tr><td>'.($x['estado']==='ELEGIVEL'?'<input type="checkbox" name="contratos_selecionados[]" data-lote-centavos="'.(int)$x['centavos'].'" value="'.(int)$x['id'].'" checked aria-label="Selecionar contrato '.$esc($x['numero']).'">':'—').'</td><td><a href="/comercial/contratos?empresa='.$e.'&amp;contrato='.(int)$x['id'].'">'.$esc($x['numero']).'</a></td><td>'.$esc(\Fulcrum\Nucleo\Formato::competencia($x['competencia'])).'</td><td>'.($x['centavos']===null?'—':$esc(\Fulcrum\Nucleo\Formato::numero(\Fulcrum\Modulos\Financeiro\Servicos\Titulos::decimal($x['centavos'])))).'</td><td>'.$esc($rotulos[$x['estado']]??$x['estado']).'</td></tr>';
 $h.='</tbody></table></div><p aria-live="polite">Selecionados: <strong data-lote-quantidade>'.(int)$p['contagens']['ELEGIVEL'].'</strong> | Total estimado: <strong data-lote-total>'.$esc(\Fulcrum\Nucleo\Formato::moeda(\Fulcrum\Modulos\Financeiro\Servicos\Titulos::decimal($total))).'</strong></p></div>';
 if(($p['contagens']['ELEGIVEL']??0)>0)$h.='<label><input type="checkbox" name="confirmar" value="1" required> Confirmo a emissão das cobranças elegíveis.</label><div class="ui-acoes ui-rodape-formulario"><button class="ui-acao ui-novo">Processar cobranças</button></div></form>';
 else $h.='<p>Nenhuma cobrança elegível para emissão neste momento.</p></form>';
 }
 $h.='<div class="ui-acoes"><a class="ui-acao" href="/comercial/contratos?empresa='.$e.'">Voltar à gestão de contratos</a></div></section>';
 }
 }
 if($secao==='feriados'){
 $nomes=array_column($emp,'nome','id');$ids=array_map('intval',array_keys($nomes));$empresa=$_GET['empresa']??'todas';
 if($empresa!=='todas')$ids=[$e];
 $ed=[];foreach($emp as $x){try{Contratos::contexto($c,$u,$o,(int)$x['id'],'comercial.editar');$ed[]=(int)$x['id'];}catch(DomainException $ex){}}
 $formFeriado=static fn($acao)=>'<form method="post" action="/comercial/contratos"><input type="hidden" name="csrf" value="'.$esc(ProtecaoCsrf::token()).'"><input type="hidden" name="acao" value="'.$acao.'"><input type="hidden" name="id" value="0">';
 $inicio=$_GET['inicio']??date('Y-01-01');$fim=$_GET['fim']??'';$busca=$_GET['busca']??'';
 foreach([$inicio,$fim] as $dataFiltro)if(!is_string($dataFiltro)||($dataFiltro!==''&&(!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$dataFiltro)||!checkdate((int)substr($dataFiltro,5,2),(int)substr($dataFiltro,8,2),(int)substr($dataFiltro,0,4)))))throw new DomainException('Data de filtro inválida.');
 if(!is_string($busca)||mb_strlen($busca)>150||($inicio!==''&&$fim!==''&&$inicio>$fim))throw new DomainException('Filtro inválido.');
 $sql='SELECT empresa_id,data,descricao FROM feriados_empresas WHERE empresa_id IN ('.implode(',',array_fill(0,count($ids),'?')).')';$args=$ids;
 if($inicio!==''){$sql.=' AND data>=?';$args[]=$inicio;}
 if($fim!==''){$sql.=' AND data<=?';$args[]=$fim;}
 if($busca!==''){$sql.=' AND CONVERT(descricao USING utf8mb4) COLLATE utf8mb4_unicode_ci LIKE CONCAT(CHAR(37),REPLACE(REPLACE(REPLACE(CONVERT(? USING utf8mb4),CHAR(33),CHAR(33,33)),CHAR(37),CHAR(33,37)),CHAR(95),CHAR(33,95)),CHAR(37)) COLLATE utf8mb4_unicode_ci ESCAPE CHAR(33)';$args[]=$busca;}
 $pg=filter_var($_GET['pagina']??1,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>100000]]);if($pg===false)throw new DomainException('Página inválida.');
 $q=$db->prepare($sql.' ORDER BY data,empresa_id LIMIT 51 OFFSET '.(($pg-1)*50));$q->execute($args);$rows=$q->fetchAll(PDO::FETCH_ASSOC);
 $h='<section class="painel ui-cadastro"><h3>Calendário de feriados</h3><p>Vencimentos são deslocados para o próximo dia útil. A consulta padrão inicia no primeiro dia deste ano.</p>';
 $janelas='';
 $h.='<div class="ui-acoes">'.($ed?'<button type="button" class="ui-acao ui-novo" data-ui-painel aria-controls="feriado-novo" aria-expanded="false">+ Novo feriado</button>':'').'<button type="button" class="ui-acao" data-ui-painel aria-controls="feriado-filtros" aria-expanded="false">Filtrar</button><a class="ui-acao" href="/comercial/contratos?secao=feriados">Limpar filtros</a></div>';
 $h.='<section id="feriado-filtros" class="ui-painel ui-filtros" data-ui-aberto="'.(isset($_GET['inicio'])||isset($_GET['fim'])||isset($_GET['busca'])||$empresa!=='todas'?'true':'false').'"><h3>Filtros de consulta</h3><form method="get"><input type="hidden" name="secao" value="feriados">';if(count($nomes)>1){$h.='<label>Empresa<select name="empresa"><option value="todas">Todas as autorizadas</option>';foreach($nomes as $id=>$nome)$h.='<option value="'.(int)$id.'"'.((string)$empresa===(string)$id?' selected':'').'>'.$esc($nome).'</option>';$h.='</select></label>';}$h.='<label>Data inicial<input type="date" name="inicio" value="'.$esc($inicio).'"></label><label>Data final<input type="date" name="fim" value="'.$esc($fim).'"></label><label>Descrição<input name="busca" maxlength="150" value="'.$esc($busca).'"></label><button>Consultar</button></form></section>';
 if($ed)$h.='<section id="feriado-novo" class="ui-painel"><h3>Novo feriado</h3>'.$formFeriado('feriado_salvar');if($ed){if(count($ed)===1)$h.='<input type="hidden" name="empresa" value="'.$ed[0].'">';else{$h.='<label>Empresa responsável<select name="empresa" required><option value="">Selecione</option>';foreach($ed as $id)$h.='<option value="'.$id.'">'.$esc($nomes[$id]).'</option>';$h.='</select></label>';}$h.='<label>Data<input type="date" name="data" required></label><label>Descrição<input name="descricao" maxlength="150" required></label><div class="ui-acoes ui-rodape-formulario"><button type="button" class="ui-acao" data-ui-fechar>Cancelar</button><button class="ui-acao ui-novo">Salvar feriado</button></div></form></section>';}
 $h.='<div class="tabela-rolagem ui-listagem"><table><thead><tr><th>Data</th><th>Descrição</th><th>Empresa</th><th>Ações</th></tr></thead><tbody>';
 foreach(array_slice($rows,0,50) as $x){
 $eid=(int)$x['empresa_id'];$janela='feriado-'.$eid.'-'.$esc($x['data']);
 $h.='<tr><td>'.$esc(\Fulcrum\Nucleo\Formato::data($x['data'])).'</td><td>'.$esc($x['descricao']).'</td><td>'.$esc($nomes[$eid]).'</td><td>';
 if(in_array($eid,$ed,true)){
 $h.='<button type="button" class="acao-icone" data-icone="cancelar" data-janela="'.$janela.'" title="Remover feriado" aria-label="Remover feriado" aria-haspopup="dialog">Remover feriado</button>';
 $janelas.='<dialog id="'.$janela.'" class="janela-sobreposta" aria-labelledby="'.$janela.'-titulo"><header class="janela-sobreposta-cabecalho"><h3 id="'.$janela.'-titulo">Remover feriado</h3><button type="button" class="janela-fechar" aria-label="Fechar">×</button></header><section class="janela-sobreposta-corpo"><p>Confirme a remoção de '.$esc($x['data']).' — '.$esc($x['descricao']).'.</p>'.$formFeriado('feriado_remover').'<input type="hidden" name="empresa" value="'.$eid.'"><input type="hidden" name="data" value="'.$esc($x['data']).'"><div class="ui-acoes ui-rodape-formulario"><button>Confirmar remoção</button></div></form></section></dialog>';
 }
 $h.='</td></tr>';
 }
 if(!$rows)$h.='<tr><td colspan="4">Nenhum feriado encontrado.</td></tr>';
 $h.='</tbody></table></div>';
 foreach([$pg-1=>'Anterior',$pg+1=>'Próxima'] as $n=>$rotulo)if(($n>0&&$n<$pg)||($n>$pg&&count($rows)>50))$h.='<a class="ui-acao" href="/comercial/contratos?'.$esc(http_build_query(['secao'=>'feriados','empresa'=>$empresa,'inicio'=>$inicio,'fim'=>$fim,'busca'=>$busca,'pagina'=>$n,'_ui_filtro'=>is_string($_GET['_ui_filtro']??null)?$_GET['_ui_filtro']:''])).'">'.$rotulo.'</a> ';
 $h.='</section>'.$janelas;

 pagina($titulos[$secao],$h);return;}
 $campos=static function(array $v)use($db,$e,$esc):string{
 $h='';$camposHtml=[];
 foreach(['pessoa_id'=>['Cliente','pessoas','ativa=1 AND cliente=1'],'categoria_id'=>['Categoria de receita','categorias_financeiras',"ativa=1 AND natureza='RECEITA' AND tipo_categoria='ANALITICA'"],'centro_custo_id'=>['Centro de custo','centros_custo','ativo=1']] as $k=>[$label,$tab,$where]){
 $q=$db->prepare("SELECT id,nome FROM $tab WHERE empresa_id=? AND (($where) OR id=?) ORDER BY nome");$q->execute([$e,(int)($v[$k]??0)]);
 $h='<label>'.$label.'<select name="'.$k.'"'.($k==='centro_custo_id'?'':' required').'><option value="">Selecione</option>';
 foreach(($k==='categoria_id'?\Fulcrum\Modulos\Financeiro\Servicos\CategoriasFinanceiras::opcoes($db,$e,'RECEITA',(int)($v[$k]??0)):$q->fetchAll(PDO::FETCH_ASSOC)) as $x)$h.='<option value="'.(int)$x['id'].'"'.((int)$x['id']===(int)($v[$k]??0)?' selected':'').'>'.$esc($x['nome']).'</option>';
 $h.='</select></label>';$camposHtml[$k]=$h;
 }
 foreach(['numero'=>['Número','text',80],'descricao'=>['Descrição','text',180],'inicio'=>['Início','date',0],'termino'=>['Término (opcional)','date',0],'primeira_competencia'=>['Primeira competência (dia 01)','date',0],'dia_geracao'=>['Dia de geração','number',0],'dia_vencimento'=>['Dia de vencimento','number',0]] as $k=>[$label,$tipo,$max]){
 $camposHtml[$k]='<label>'.$label.'<input name="'.$k.'" type="'.$tipo.'" value="'.$esc($v[$k]??'').'"'.($max?' maxlength="'.$max.'"':'').($tipo==='number'?' min="1" max="31"':'').($k==='termino'?'':' required').(isset($v['id'])&&(($k==='primeira_competencia'&&!($v['permite_primeira_competencia']??false))||($k==='termino'&&($v['modalidade_cobranca']??'RECORRENTE')==='ANTECIPADA'))?' readonly':'').'></label>';
 }
 $h='<label>Mês de cobrança<select name="mes_cobranca" required>';
 foreach(['PROPRIO'=>'Próprio mês','SEGUINTE'=>'Mês seguinte'] as $k=>$l)$h.='<option value="'.$k.'"'.(($v['mes_cobranca']??'PROPRIO')===$k?' selected':'').'>'.$l.'</option>';
 $camposHtml['mes_cobranca']=$h.'</select></label>';
 $camposHtml['proporcional']='<label><input type="checkbox" name="proporcional" value="1"'.(!empty($v['proporcional'])?' checked':'').'> Cobrança proporcional</label>';
 return '<fieldset class="contrato-secao"><legend>1. Identificação do contrato</legend><div class="contrato-grade">'.$camposHtml['pessoa_id'].$camposHtml['numero'].$camposHtml['descricao'].$camposHtml['inicio'].$camposHtml['termino'].$camposHtml['primeira_competencia'].(isset($v['id'])&&($v['modalidade_cobranca']??'RECORRENTE')==='RECORRENTE'?'<label data-motivo-vigencia>Motivo da alteração de vigência (opcional)<input name="motivo_vigencia" maxlength="250"></label>':'').'</div></fieldset><fieldset class="contrato-secao"><legend>2. Configuração financeira</legend><div class="contrato-grade">'.$camposHtml['categoria_id'].$camposHtml['centro_custo_id'].$camposHtml['mes_cobranca'].$camposHtml['dia_geracao'].$camposHtml['dia_vencimento'].$camposHtml['proporcional'].'</div></fieldset>';
 };
 $anexo='<fieldset class="contrato-secao"><legend>4. Documentação (opcional)</legend><div class="contrato-grade contrato-documentacao"><label>Tipo<select name="anexo_tipo" required>';
 foreach(['CONTRATO'=>'Contrato','ADITIVO'=>'Aditivo','PROPOSTA'=>'Proposta','RENOVACAO'=>'Renovação','DISTRATO'=>'Distrato','OUTRO'=>'Outro'] as $k=>$l)$anexo.='<option value="'.$k.'">'.$l.'</option>';
 $anexo.='</select></label><label>Descrição<input name="anexo_descricao" maxlength="180"></label><label class="ui-anexo">Selecionar documento<input type="file" name="arquivo" accept=".pdf,.jpg,.jpeg,.png"><small>Formatos PDF, JPEG e PNG. Limite de 10 MiB. O envio é opcional.</small></label></div></fieldset>';
 if($secao==='editar'){
 $id=filter_var($_GET['contrato'],FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
 if(!$id)throw new DomainException('Contrato inválido.');
 ir('/comercial/contratos?empresa='.$e.'&contrato='.$id);return;
 }
 if($secao==='novo'){
 $pagamento='';
 if($editar&&$cobrar){
 $q=$db->prepare('SELECT id,nome FROM vendas_formas_pagamento WHERE empresa_id=? AND ativo=1 ORDER BY nome');$q->execute([$e]);
 $pagamento='<fieldset class="contrato-secao"><legend>4. Pagamento e parcelas</legend><div class="contrato-grade"><label>Modalidade<select name="modalidade_cobranca"><option value="RECORRENTE">Recorrente por competência</option><option value="ANTECIPADA">Gerar cobranças em lote ao salvar</option></select></label><label>Forma de pagamento<select name="plano_parcelas[forma_pagamento_id]"><option value="">Selecione</option>';
 foreach($q->fetchAll(PDO::FETCH_ASSOC) as $f)$pagamento.='<option value="'.(int)$f['id'].'">'.$esc($f['nome']).'</option>';
 $pagamento.='</select></label><label>Quantidade de parcelas<input type="number" min="1" max="120" name="plano_parcelas[quantidade]" value="12"></label><label>Primeiro vencimento<input type="date" name="plano_parcelas[primeiro_vencimento]"></label><label>Intervalo em dias (0 = mensal)<input type="number" min="0" max="365" name="plano_parcelas[intervalo]" value="0"></label><label>Distribuição<select name="plano_parcelas[modo]"><option value="REPETIR">Repetir valor</option><option value="DIVIDIR">Dividir valor</option></select></label></div><p>Selecione Gerar cobranças em lote ao salvar para lançar todas as parcelas no Contas a Receber. Na modalidade recorrente, as cobranças são geradas por competência. O parcelamento antecipado exige prazo determinado.</p><div data-previa-parcelas hidden><h3>Prévia das cobranças em lote</h3><button type="button" data-restaurar-parcelas>Restaurar prévia</button> <button type="button" data-adicionar-parcela>Adicionar parcela</button><p data-estado-parcelas role="status"></p><div class="ui-listagem"><table><thead><tr><th>Parcela</th><th>Vencimento</th><th>Valor</th><th>Forma de pagamento</th><th>Plano de contas</th><th>Centro de custo</th><th>Observação</th><th>Ações</th></tr></thead><tbody data-linhas-parcelas></tbody></table></div><p>Total: <output data-total-parcelas></output></p><small>Edite vencimentos, valores, formas de pagamento, plano de contas, centro de custo e observações. Após personalizar, alterações no plano geral exigem restaurar a prévia com confirmação. O total deve ser preservado.</small></div></fieldset>';
 }
 if($editar&&!$cobrar)$pagamento='<fieldset class="contrato-secao"><legend>4. Pagamento e parcelas</legend><p role="status">A geração de parcelas financeiras ao salvar não está disponível para seu perfil nesta empresa. Solicite ao administrador a revisão das permissões de cobrança contratual e edição financeira.</p></fieldset>';
 $itensHtml='';
 if($editar&&\Fulcrum\Nucleo\Ambiente::obter('ESTOQUE_HABILITADO','false')==='true'){
 $termoServico=$_GET['busca_servico']??'';
 if(!is_string($termoServico))throw new DomainException('Pesquisa inválida.');
 $catalogo=\Fulcrum\Modulos\Estoque\Servicos\Servicos::pesquisarParaContrato($c,$u,$o,$e,$termoServico);

 $itensHtml='<fieldset class="contrato-secao contrato-catalogo" data-catalogo-contrato="'.$e.'"><legend>Serviços contratados (opcional)</legend><div class="contrato-busca"><label>Pesquisar serviço por nome ou código<input type="search" class="busca-catalogo-contrato" maxlength="180"></label><button type="button" class="pesquisar-catalogo-contrato">Pesquisar</button></div><p class="estado-catalogo-contrato" role="status"></p><p>Selecione os serviços e informe os valores negociados. Quando houver itens, a mensalidade será calculada pelo servidor.</p><div class="contrato-itens-cabecalho" aria-hidden="true"><span>Serviço</span><span>Quantidade</span><span>Valor unitário</span><span>Desconto</span><span>Total</span><span>Ações</span></div><p data-contrato-vazio hidden role="status">Nenhum serviço adicionado.</p>';
 for($n=0;$n<10;$n++){
 $prefixo='linhas_servicos['.$n.']';
 $itensHtml.='<div class="contrato-item" data-contrato-item><label>Serviço '.($n+1).'<select name="'.$prefixo.'[servico_id]"><option value="">Não utilizar</option>';
 foreach($catalogo as $servico)$itensHtml.='<option data-preco="'.$esc($servico['preco']).'" value="'.(int)$servico['id'].'">'.$esc(($servico['codigo_interno']??'').' '.$servico['nome'].' / '.$servico['unidade_cobranca']).' — '.$esc(\Fulcrum\Nucleo\Formato::moeda($servico['preco'])).'</option>';
 $itensHtml.='</select></label><label>Quantidade<input type="number" min="0.0001" step="0.0001" name="'.$prefixo.'[quantidade]" value="1"></label><label>Preço negociado (vazio: catálogo)<input type="number" data-moeda-br min="0" step="0.01" name="'.$prefixo.'[preco]"></label><label>Desconto<input type="number" data-moeda-br min="0" step="0.01" name="'.$prefixo.'[desconto]" value="0"></label><label>Total do serviço<output data-contrato-item-total>—</output></label><button type="button" class="ui-acao" data-contrato-remover hidden>Remover serviço</button></div>';
 }
 $itensHtml.='<div class="ui-acoes"><button type="button" class="ui-acao" data-contrato-adicionar hidden>+ Adicionar serviço</button></div><div class="contrato-grade"><label>Acréscimo global (R$)<input name="acrescimo_global" type="number" data-moeda-br min="0" step="0.01" value="0"></label><label>Acréscimo percentual (%) — alternativo<input name="acrescimo_percentual" type="number" min="0" max="100" step="0.01"></label><label>Desconto global (R$)<input name="desconto_global" type="number" data-moeda-br min="0" step="0.01" value="0"></label><label>Desconto percentual (%) — alternativo<input name="desconto_percentual" type="number" min="0" max="100" step="0.01"></label></div><p>Para cada ajuste, informe valor em reais ou percentual sobre o subtotal, não ambos.</p></fieldset>';
 }
 if($editar)$h.='<div class="ui-cadastro contrato-formulario">'.$form('salvar').$campos(['dia_geracao'=>1,'dia_vencimento'=>10]).'<fieldset class="contrato-secao"><legend>3. Serviços e valores</legend><label>Mensalidade fixa (quando não houver serviços)<input name="valor" type="number" data-moeda-br min="0.01" step="0.01"></label>'.$itensHtml.'<div class="contrato-resumo"><strong>Valor base estimado</strong><output data-contrato-total aria-live="polite">Informe os valores</output><small>O servidor confirma os valores ao salvar.</small></div></fieldset>'.$pagamento.str_replace('4. Documentação','5. Documentação',$anexo).'<div class="ui-acoes contrato-acoes ui-rodape-formulario"><a class="ui-acao" href="/comercial/contratos?secao=consulta">Cancelar</a><button class="ui-acao ui-novo">Salvar contrato</button></div></form></div>';
 else $h.='<p>Sem autorização para cadastrar contratos nesta empresa.</p>';
 pagina($titulos[$secao],$h);return;}
 $pagina=filter_var($_GET['pagina']??1,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>100000]]);
 if($pagina===false)throw new DomainException('Página inválida.');
 $busca=trim((string)($_GET['busca']??''));$estado=(string)($_GET['estado']??'');
 if(mb_strlen($busca)>100||!in_array($estado,['','ATIVO','SUSPENSO','ENCERRADO','CANCELADO'],true))throw new DomainException('Filtro inválido.');
 $detalhe=filter_var($_GET['contrato']??0,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
 if($detalhe===false)throw new DomainException('Contrato inválido.');
 $carteiraEmpresa=($_GET['carteira_empresa']??'')==='todas'?'todas':$e;
 $base='/comercial/contratos?'.http_build_query(['empresa'=>$carteiraEmpresa,'busca'=>$busca,'estado'=>$estado,'pagina'=>$pagina]);
 $h.='<div class="ui-cadastro">';
 if(!$detalhe){
 $h.='<div class="ui-acoes">'.($editar?'<a class="ui-acao ui-novo" href="/comercial/contratos?secao=novo&amp;empresa='.$e.'">+ Novo contrato</a>':'').'<button type="button" class="ui-acao" data-ui-painel aria-controls="contratos-filtros" aria-expanded="false">Filtrar</button><a class="ui-acao" href="/comercial/contratos?secao=consulta&amp;empresa='.$e.'">Limpar filtros</a></div><section class="ui-painel ui-filtros" id="contratos-filtros" data-ui-aberto="'.($busca!==''||$estado!==''?'true':'false').'"><form method="get"><input type="hidden" name="empresa" value="'.$e.'"><label>Pesquisar contrato ou cliente<input name="busca" maxlength="100" value="'.$esc($busca).'"></label><label>Situação<select name="estado">';
 foreach([''=>'Todas','ATIVO'=>'Ativo','SUSPENSO'=>'Suspenso','ENCERRADO'=>'Encerrado','CANCELADO'=>'Cancelado'] as $k=>$l)$h.='<option value="'.$k.'"'.($estado===$k?' selected':'').'>'.$l.'</option>';
 $h.='</select></label><button>Pesquisar</button></form></section>';
 }
 $sql='SELECT c.*,p.nome cliente FROM contratos c JOIN pessoas p ON p.empresa_id=c.empresa_id AND p.id=c.pessoa_id WHERE c.empresa_id=?';$args=[$e];
 if($detalhe){$sql.=' AND c.id=?';$args[]=$detalhe;}
 else{
 if($estado!==''){$sql.=' AND c.situacao=?';$args[]=$estado;}
 if($busca!==''){$sql.=' AND (CONVERT(c.numero USING utf8mb4) COLLATE utf8mb4_unicode_ci LIKE CONCAT(CHAR(37),REPLACE(REPLACE(REPLACE(CONVERT(? USING utf8mb4),CHAR(33),CHAR(33,33)),CHAR(37),CHAR(33,37)),CHAR(95),CHAR(33,95)),CHAR(37)) COLLATE utf8mb4_unicode_ci ESCAPE CHAR(33) OR CONVERT(c.descricao USING utf8mb4) COLLATE utf8mb4_unicode_ci LIKE CONCAT(CHAR(37),REPLACE(REPLACE(REPLACE(CONVERT(? USING utf8mb4),CHAR(33),CHAR(33,33)),CHAR(37),CHAR(33,37)),CHAR(95),CHAR(33,95)),CHAR(37)) COLLATE utf8mb4_unicode_ci ESCAPE CHAR(33) OR CONVERT(p.nome USING utf8mb4) COLLATE utf8mb4_unicode_ci LIKE CONCAT(CHAR(37),REPLACE(REPLACE(REPLACE(CONVERT(? USING utf8mb4),CHAR(33),CHAR(33,33)),CHAR(37),CHAR(33,37)),CHAR(95),CHAR(33,95)),CHAR(37)) COLLATE utf8mb4_unicode_ci ESCAPE CHAR(33))';array_push($args,$busca,$busca,$busca);}
 }
 $offset=$detalhe?0:($pagina-1)*20;
 $q=$db->prepare($sql.' ORDER BY c.id DESC LIMIT 21 OFFSET '.$offset);$q->execute($args);$linhas=$q->fetchAll(PDO::FETCH_ASSOC);
 if($detalhe)$h.='<div class="ui-acoes" style="justify-content:flex-end"><a class="ui-acao" href="'.$esc($base).'">Voltar à carteira</a></div>';
 if(!$linhas)$h.='<p>Nenhum contrato encontrado.</p>';
 if(!$detalhe&&$linhas)$h.='<div class="tabela-rolagem ui-listagem"><table><thead><tr><th>Número</th><th>Descrição</th><th>Cliente</th><th>Situação</th><th>Ações</th></tr></thead><tbody>';
 foreach(array_slice($linhas,0,20) as $v){
 if(!$detalhe){
 $h.='<tr><td>'.$esc($v['numero']).'</td><td>'.$esc($v['descricao']).'</td><td>'.$esc($v['cliente']).'</td><td>'.$esc($v['situacao']).'</td><td><a class="acao-icone" data-icone="ver" title="Abrir contrato" aria-label="Abrir contrato" href="'.$esc($base.'&contrato='.(int)$v['id']).'">Abrir contrato</a></td></tr>';continue;
 }
 $id=(int)$v['id'];$h.='<section class="painel"><h3>'.$esc($v['numero']).' — '.$esc($v['descricao']).'</h3><p>'.$esc($v['cliente']).' | <strong>'.$esc($v['situacao']).'</strong> | '.$esc(date('d/m/Y',strtotime($v['inicio']))).' a '.$esc($v['termino']?date('d/m/Y',strtotime($v['termino'])):'prazo indeterminado').'</p>';
 $abasContrato=['dados'=>'Dados gerais','servicos'=>'Serviços','cobrancas'=>'Cobranças','documentos'=>'Documentos','historico'=>'Histórico'];
 $abaContrato=$_GET['aba']??'dados';
 if(!is_string($abaContrato)||!isset($abasContrato[$abaContrato]))throw new DomainException('Aba inválida.');
 $h.='<nav class="ui-acoes" aria-label="Seções do contrato">';
 foreach($abasContrato as $chave=>$rotulo)$h.='<a class="ui-acao'.($abaContrato===$chave?' ui-novo':'').'"'.($abaContrato===$chave?' aria-current="page"':'').' href="'.$esc('/comercial/contratos?'.http_build_query(['empresa'=>$e,'contrato'=>$id,'aba'=>$chave,'carteira_empresa'=>$carteiraEmpresa,'busca'=>$busca,'estado'=>$estado,'pagina'=>$pagina])).'">'.$esc($rotulo).'</a>';
 $h.='</nav>';

 if($abaContrato==='dados'){
 $q=$db->prepare('SELECT * FROM contratos WHERE empresa_id=? AND id=?');$q->execute([$e,$id]);$cadastro=$q->fetch(PDO::FETCH_ASSOC);
 if(!$cadastro)throw new DomainException('Contrato indisponível.');
 $podeEditar=$editar&&in_array($v['situacao'],['ATIVO','SUSPENSO'],true);
 if($podeEditar&&$cadastro['modalidade_cobranca']==='RECORRENTE'){
 $q=$db->prepare('SELECT (SELECT COUNT(*) FROM contratos_cobrancas WHERE empresa_id=? AND contrato_id=?)+(SELECT COUNT(*) FROM contratos_parcelas WHERE empresa_id=? AND contrato_id=?) AS cobrancas,(SELECT COUNT(*) FROM contratos_valores WHERE empresa_id=? AND contrato_id=?) AS valores');
 $q->execute([$e,$id,$e,$id,$e,$id]);$historico=$q->fetch(PDO::FETCH_ASSOC);
 $cadastro['permite_primeira_competencia']=(int)$historico['cobrancas']===0&&(int)$historico['valores']===1;
 }
 $h.='<div class="ui-cadastro contrato-formulario">';
 if($podeEditar)$h.=$form('salvar',$id).$campos($cadastro).'<div class="ui-acoes contrato-acoes ui-rodape-formulario"><button class="ui-acao ui-novo">Salvar alterações</button></div></form>';
 else $h.='<p>Somente consulta.</p><fieldset disabled>'.$campos($cadastro).'</fieldset>';
 $h.='</div>';
 if($editar&&in_array($v['situacao'],['ATIVO','SUSPENSO'],true)){
 $h.='<section class="painel ui-alteracao-situacao"><h3>Alterar situação</h3>'.$form('situacao',$id).'<div class="ui-alteracao-situacao-campos"><label>Nova situação<select name="situacao" required>';
 foreach(['ATIVO'=>'Reativar','SUSPENSO'=>'Suspender','ENCERRADO'=>'Encerrar','CANCELADO'=>'Cancelar'] as $k=>$l)if(Contratos::transicao($v['situacao'],$k))$h.='<option value="'.$k.'">'.$l.'</option>';
 $h.='</select></label><label>Motivo<textarea name="motivo" rows="3" maxlength="250" required placeholder="Informe o motivo da alteração da situação contratual."></textarea></label></div><div class="ui-alteracao-situacao-aviso"><strong>Atenção às consequências da alteração</strong><p>Encerramento e cancelamento são definitivos. Cobranças já emitidas permanecem exigíveis; parcelas antecipadas sem histórico de baixa podem ser canceladas individualmente nesta consulta, mediante autorização e justificativa.</p></div><label class="ui-alteracao-situacao-confirmacao"><input type="checkbox" name="confirmar" value="1" required> Confirmo a alteração de situação.</label><div class="ui-acoes ui-rodape-formulario"><button class="ui-acao ui-novo">Alterar situação</button></div></form></section>';
 }
 }
 if($abaContrato==='servicos'){
 if(\Fulcrum\Nucleo\Ambiente::obter('ESTOQUE_HABILITADO','false')==='true'){
 $competencia=date('Y-m-01');
 $composicao=\Fulcrum\Modulos\Comercial\Servicos\RevisaoComposicao::vigente($db,$e,$id,$competencia);
 $itens=$composicao['itens'];
 $h.='<section class="painel"><h3>Serviços contratados — '.$esc(\Fulcrum\Nucleo\Formato::competencia($competencia)).'</h3>';
 if($itens){
 $h.='<div class="tabela-rolagem"><table><thead><tr><th>Serviço</th><th>Quantidade</th><th>Preço (R$)</th><th>Desconto (R$)</th><th>Total (R$)</th></tr></thead><tbody>';
 foreach($itens as $item)$h.='<tr><td>'.$esc($item['nome']).'<p>'.$esc($item['descricao']??'').'</p></td><td>'.$esc(\Fulcrum\Nucleo\Formato::numero($item['quantidade'],4)).'</td><td>'.$esc(\Fulcrum\Nucleo\Formato::numero($item['preco'])).'</td><td>'.$esc(\Fulcrum\Nucleo\Formato::numero($item['desconto'])).'</td><td>'.$esc(\Fulcrum\Nucleo\Formato::numero($item['total'])).'</td></tr>';
 $h.='</tbody></table></div>';
 }else $h.='<p>Nenhum serviço vinculado à composição nesta competência.</p>';
 $h.='<p>Acréscimo: '.$esc(\Fulcrum\Nucleo\Formato::moeda($composicao['acrescimo']??0)).' | Desconto: '.$esc(\Fulcrum\Nucleo\Formato::moeda($composicao['desconto']??0)).'</p><p>A composição não substitui o histórico de mensalidades e reajustes.</p></section>';
 if($editar&&$v['modalidade_cobranca']==='RECORRENTE'&&in_array($v['situacao'],['ATIVO','SUSPENSO'],true)){
 $q=$db->prepare('SELECT (SELECT COUNT(*) FROM contratos_cobrancas WHERE empresa_id=? AND contrato_id=?)+(SELECT COUNT(*) FROM contratos_parcelas WHERE empresa_id=? AND contrato_id=?) AS cobrancas,(SELECT COUNT(*) FROM contratos_valores WHERE empresa_id=? AND contrato_id=?) AS valores');
 $q->execute([$e,$id,$e,$id,$e,$id]);$estadoRevisao=$q->fetch(PDO::FETCH_ASSOC);
 $inicial=(int)$estadoRevisao['cobrancas']===0&&(int)$estadoRevisao['valores']===1;
 $q=$db->prepare('SELECT id,nome,preco FROM estoque_servicos WHERE empresa_id=? AND ativo=1 ORDER BY nome,id');$q->execute([$e]);$catalogo=$q->fetchAll(PDO::FETCH_ASSOC);
 $q=$db->prepare('SELECT MAX(competencia) FROM contratos_valores WHERE empresa_id=? AND contrato_id=?');$q->execute([$e,$id]);$ultima=$q->fetchColumn();
 $baseEdicao=\Fulcrum\Modulos\Comercial\Servicos\RevisaoComposicao::vigente($db,$e,$id,$ultima?:$competencia);
 $linhas=$baseEdicao['itens'];
 if(count($linhas)>100)$h.='<p>Composição excede o limite de edição desta interface.</p>';
 elseif($catalogo){
 $h.='<section class="painel"><h3>Revisar serviços</h3>'.$form('prever_revisao_servicos',$id).'<input type="hidden" name="modo_revisao" value="'.($inicial?'inicial':'futura').'">';
 if(!$inicial){$minimo=max($competencia,(new DateTimeImmutable($ultima))->modify('+1 month')->format('Y-m-01'));$h.='<label>Competência de início (dia 01)<input type="date" name="competencia" min="'.$esc($minimo).'" value="'.$esc($minimo).'" required></label>';}
 $h.='<p>Selecione “Não utilizar” para excluir um serviço. Cobranças emitidas serão avaliadas na simulação.</p><div class="tabela-rolagem"><table><thead><tr><th>Serviço</th><th>Quantidade</th><th>Preço unitário</th><th>Desconto</th></tr></thead><tbody>';
 for($n=0;$n<min(100,max(10,count($linhas)+5));$n++){
 $item=$linhas[$n]??[];$prefixo='linhas_servicos['.$n.']';$atual=(int)($item['servico_id']??0);
 $h.='<tr><td><select aria-label="Serviço '.($n+1).'" name="'.$prefixo.'[servico_id]"><option value="">Não utilizar</option>';
 if($atual&&!in_array($atual,array_map('intval',array_column($catalogo,'id')),true))$h.='<option selected value="'.$atual.'">'.$esc($item['nome']).' (inativo)</option>';
 foreach($catalogo as $servico)$h.='<option value="'.(int)$servico['id'].'"'.($atual===(int)$servico['id']?' selected':'').'>'.$esc($servico['nome']).' — '.$esc(\Fulcrum\Nucleo\Formato::moeda($servico['preco'])).'</option>';
 $h.='</select></td><td><input aria-label="Quantidade" type="number" min="0.0001" step="0.0001" name="'.$prefixo.'[quantidade]" value="'.$esc($item['quantidade']??'1').'"></td><td><input aria-label="Preço unitário" type="number" data-moeda-br min="0" step="0.01" name="'.$prefixo.'[preco]" value="'.$esc($item['preco']??'').'"></td><td><input aria-label="Desconto" type="number" data-moeda-br min="0" step="0.01" name="'.$prefixo.'[desconto]" value="'.$esc($item['desconto']??'0').'"></td></tr>';
 }
 $h.='</tbody></table></div><div class="contrato-grade">';
 foreach(['acrescimo'=>'Acréscimo','desconto'=>'Desconto'] as $tipo=>$rotulo){
 $taxa=$baseEdicao[$tipo.'_percentual']??null;
 $h.='<label>'.$rotulo.' global (R$)<input type="number" data-moeda-br min="0" step="0.01" name="'.$tipo.'_global" value="'.$esc($taxa===null?($baseEdicao[$tipo]??0):0).'"></label><label>'.$rotulo.' percentual (%)<input type="number" min="0" max="100" step="0.01" name="'.$tipo.'_percentual" value="'.$esc($taxa??'').'"></label>';
 }
 $h.='</div><label>Motivo<textarea name="motivo" maxlength="250"></textarea></label><div class="ui-acoes ui-rodape-formulario"><button class="ui-acao ui-novo">Simular revisão</button></div></form></section>';
 }
 }
 }else $h.='<p>Cadastro de serviços indisponível neste ambiente.</p>';
 }
 if($abaContrato==='cobrancas'){
 if($cobrar&&$v['situacao']==='ATIVO'&&$v['modalidade_cobranca']==='RECORRENTE')$h.='<section class="painel"><h3>Gerar cobrança individual</h3>'.$form('cobrar',$id).'<label>Competência (dia 01)<input type="date" name="competencia" required></label><div class="ui-acoes ui-rodape-formulario"><button class="ui-acao ui-novo">Gerar cobrança individual</button></div></form></section>';
 if($editar&&$cobrar&&$v['situacao']==='ATIVO'&&$v['modalidade_cobranca']==='RECORRENTE'){
 $h.='<section class="painel"><h3>Gerar cobranças em lote</h3>';
 try{$baseParcela=\Fulcrum\Modulos\Comercial\Servicos\ParcelamentoContratual::baseExistente($db,$e,$id);}catch(DomainException $ex){$baseParcela=null;$h.='<p>'.$esc($ex->getMessage()).'</p>';}
 if($baseParcela!==null){
 $ini=new DateTimeImmutable($baseParcela['competencia']);$fim=$v['termino']===null?null:new DateTimeImmutable($v['termino']);$n=$fim===null?12:((int)$fim->format('Y')-(int)$ini->format('Y'))*12+(int)$fim->format('m')-(int)$ini->format('m')+1;
 $q=$db->prepare('SELECT id,nome FROM vendas_formas_pagamento WHERE empresa_id=? AND ativo=1 ORDER BY nome');$q->execute([$e]);$formas=$q->fetchAll(PDO::FETCH_ASSOC);
 if($n<1||$n>120||!$formas){$h.='<p>Vigência ou formas de pagamento indisponíveis para parcelamento.</p>';}
 else{
 $h.=$form('prever_parcelamento_existente',$id).'<p>Valor base: '.$esc(\Fulcrum\Nucleo\Formato::moeda($baseParcela['valor'])).' | Cobranças preservadas: '.$baseParcela['historico'].' | Próxima competência: '.$esc(\Fulcrum\Nucleo\Formato::competencia($baseParcela['competencia'])).'</p>'.($fim===null?'<label>Quantidade de cobranças<input type="number" name="plano_parcelas[quantidade]" min="1" max="120" value="12" required></label>':'<p>Competências restantes: '.$n.'</p><input type="hidden" name="plano_parcelas[quantidade]" value="'.$n.'">').'<label>Primeiro vencimento<input type="date" name="plano_parcelas[primeiro_vencimento]" required></label><label>Intervalo em dias (0 = mensal)<input type="number" name="plano_parcelas[intervalo]" min="0" max="365" value="0" required></label><label>Distribuição<select name="plano_parcelas[modo]"><option value="REPETIR">Repetir valor</option>'.(($baseParcela['historico']||$fim===null)?'':'<option value="DIVIDIR">Dividir valor</option>').'</select></label><label>Forma de pagamento<select name="plano_parcelas[forma_pagamento_id]" required>';
 foreach($formas as $f)$h.='<option value="'.(int)$f['id'].'">'.$esc($f['nome']).'</option>';
 $h.='</select></label><div class="ui-acoes ui-rodape-formulario"><button class="ui-acao ui-novo">Conferir parcelas</button></div></form>';
 }}
 $h.='</section>';
 }
 {
 $s=$db->prepare('SELECT cp.numero,cp.forma_pagamento_id,cp.observacao,t.categoria_id,t.centro_custo_id,(SELECT COUNT(*) FROM baixas_financeiras bh WHERE bh.empresa_id=p.empresa_id AND bh.parcela_id=p.id) AS historico,f.nome AS forma_pagamento,p.vencimento,p.valor,p.titulo_id,t.cancelado,COALESCE((SELECT SUM(CASE WHEN b.estorno_de IS NULL THEN b.principal ELSE -b.principal END) FROM baixas_financeiras b WHERE b.empresa_id=p.empresa_id AND b.parcela_id=p.id),0) AS liquidado FROM contratos_parcelas cp JOIN vendas_formas_pagamento f ON f.empresa_id=cp.empresa_id AND f.id=cp.forma_pagamento_id JOIN parcelas_financeiras p ON p.empresa_id=cp.empresa_id AND p.id=cp.parcela_id JOIN titulos_financeiros t ON t.empresa_id=p.empresa_id AND t.id=p.titulo_id WHERE cp.empresa_id=? AND cp.contrato_id=? ORDER BY cp.numero');
 $s->execute([$e,$id]);$parcelas=$s->fetchAll(PDO::FETCH_ASSOC);
 $formasManutencao=[];$categoriasManutencao=[];$centrosManutencao=[];
 if($editar&&$cobrar&&in_array($v['situacao'],['ATIVO','SUSPENSO'],true)){
 $q=$db->prepare('SELECT id,nome FROM vendas_formas_pagamento WHERE empresa_id=? AND ativo=1 ORDER BY nome');$q->execute([$e]);$formasManutencao=$q->fetchAll(PDO::FETCH_ASSOC);
 $q=$db->prepare("SELECT id,nome FROM categorias_financeiras WHERE empresa_id=? AND ativa=1 AND natureza='RECEITA' AND tipo_categoria='ANALITICA' ORDER BY nome");$q->execute([$e]);$categoriasManutencao=\Fulcrum\Modulos\Financeiro\Servicos\CategoriasFinanceiras::opcoes($db,$e,'RECEITA');
 $q=$db->prepare('SELECT id,nome FROM centros_custo WHERE empresa_id=? AND ativo=1 ORDER BY nome');$q->execute([$e]);$centrosManutencao=$q->fetchAll(PDO::FETCH_ASSOC);
 }

 $emitido=0;$liquidado=0;$vencido=0;$cancelado=0;
 foreach($parcelas as $p){
 $pv=\Fulcrum\Modulos\Financeiro\Servicos\Titulos::centavos((string)$p['valor']);
 $pl=\Fulcrum\Modulos\Financeiro\Servicos\Titulos::centavos((string)$p['liquidado']);
 if($p['cancelado']){$cancelado+=$pv;continue;}
 $emitido+=$pv;$liquidado+=$pl;
 if($p['vencimento']<date('Y-m-d'))$vencido+=max(0,$pv-$pl);
 }
 $h.='<section class="contrato-secao"><h3>Resumo financeiro das parcelas</h3><div class="contrato-grade">';
 foreach(['Total das parcelas registradas'=>$emitido+$cancelado,'Emitido (sem cancelados)'=>$emitido,'Principal liquidado'=>$liquidado,'Saldo em aberto'=>max(0,$emitido-$liquidado),'Saldo vencido'=>$vencido,'Cancelado'=>$cancelado] as $rotulo=>$montante)$h.='<div><strong>'.$esc($rotulo).'</strong><p>'.$esc(\Fulcrum\Nucleo\Formato::moeda(\Fulcrum\Modulos\Financeiro\Servicos\Titulos::decimal($montante))).'</p></div>';
 $h.='</div></section>';
 $h.='<section class="contrato-secao"><h3>Cobranças geradas em lote</h3><div class="tabela-rolagem ui-listagem"><table><thead><tr><th>Parcela</th><th>Vencimento</th><th>Valor</th><th>Título</th><th>Forma de pagamento</th><th>Principal liquidado</th><th>Saldo a receber</th><th>Situação</th><th>Observação</th><th>Manutenção</th></tr></thead><tbody>';
 foreach($parcelas as $p){$h.='<tr><td>'.(int)$p['numero'].'</td><td>'.$esc(\Fulcrum\Nucleo\Formato::data($p['vencimento'])).'</td><td>'.$esc(\Fulcrum\Nucleo\Formato::moeda($p['valor'])).'</td><td>#'.(int)$p['titulo_id'].'</td><td>'.$esc($p['forma_pagamento']).'</td><td>'.$esc(\Fulcrum\Nucleo\Formato::moeda($p['liquidado'])).'</td><td>'.$esc(\Fulcrum\Nucleo\Formato::moeda(\Fulcrum\Modulos\Financeiro\Servicos\Titulos::decimal($p['cancelado']?0:max(0,\Fulcrum\Modulos\Financeiro\Servicos\Titulos::centavos((string)$p['valor'])-\Fulcrum\Modulos\Financeiro\Servicos\Titulos::centavos((string)$p['liquidado']))))).'</td><td>'.($p['cancelado']?'Cancelado':($p['liquidado']>=$p['valor']?'Liquidado':($p['liquidado']>0?($p['vencimento']<date('Y-m-d')?'Parcial vencido':'Parcial'):($p['vencimento']<date('Y-m-d')?'Vencido':'Em aberto')))).'</td><td>'.$esc($p['observacao']??'').'</td><td>';
 if($formasManutencao&&!$p['cancelado']&&!(int)$p['historico']){
 $h.='<section class="painel"><h3>Alterar parcela</h3>'.$form('alterar_parcela',$id).'<input type="hidden" name="numero" value="'.(int)$p['numero'].'"><label>Vencimento<input type="date" name="vencimento" required value="'.$esc($p['vencimento']).'"></label><label>Forma de pagamento<select name="forma_pagamento_id" required>';
 foreach($formasManutencao as $f)$h.='<option value="'.(int)$f['id'].'"'.((int)$f['id']===(int)$p['forma_pagamento_id']?' selected':'').'>'.$esc($f['nome']).'</option>';
 $h.='</select></label><label>Valor (R$)<input type="number" data-moeda-br name="valor" min="0.01" step="0.01" required value="'.$esc($p['valor']).'"></label><label>Categoria financeira<select name="categoria_id"><option value="">Manter atual</option>';
 foreach($categoriasManutencao as $f)$h.='<option value="'.(int)$f['id'].'"'.((int)$f['id']===(int)$p['categoria_id']?' selected':'').'>'.$esc($f['nome']).'</option>';
 $h.='</select></label><label>Centro de custo<select name="centro_custo_id"><option value="">Manter atual</option><option value="0"'.($p['centro_custo_id']===null?' selected':'').'>Nenhum</option>';
 foreach($centrosManutencao as $f)$h.='<option value="'.(int)$f['id'].'"'.((int)$f['id']===(int)$p['centro_custo_id']?' selected':'').'>'.$esc($f['nome']).'</option>';
 $h.='</select></label><label>Motivo<textarea name="motivo" maxlength="250" required></textarea></label><div class="ui-acoes ui-rodape-formulario"><button class="ui-acao ui-novo">Salvar alteração</button></div></form></section>';
 }
 if($editar&&$cobrar&&!$p['cancelado']&&!(int)$p['historico']){
 $h.='<section class="painel ui-alteracao-situacao"><h3>Cancelar parcela</h3>'.$form('cancelar_parcela',$id).'<input type="hidden" name="numero" value="'.(int)$p['numero'].'"><label>Motivo<textarea rows="3" name="motivo" maxlength="250" required></textarea></label><div class="ui-alteracao-situacao-aviso"><strong>Atenção às consequências da operação</strong><p>O título financeiro será cancelado, mantendo o vínculo e o histórico.</p></div><label class="ui-alteracao-situacao-confirmacao"><input type="checkbox" name="confirmar" value="1" required> Confirmo o cancelamento.</label><div class="ui-acoes ui-rodape-formulario"><button class="ui-acao">Cancelar parcela</button></div></form></section>';
 }else $h.='Indisponível';
 $h.='</td></tr>';}
 if(!$parcelas)$h.='<tr><td colspan="10">Nenhuma parcela vinculada.</td></tr>';
 $h.='</tbody></table></div></section>';
 }
 $s=$db->prepare('SELECT cc.competencia,cc.titulo_id,t.valor,t.cancelado,p.vencimento,(SELECT COUNT(*) FROM baixas_financeiras b WHERE b.empresa_id=p.empresa_id AND b.parcela_id=p.id) AS historico,COALESCE((SELECT SUM(CASE WHEN b.estorno_de IS NULL THEN b.principal ELSE -b.principal END) FROM baixas_financeiras b WHERE b.empresa_id=p.empresa_id AND b.parcela_id=p.id),0) AS liquidado FROM contratos_cobrancas cc JOIN titulos_financeiros t ON t.empresa_id=cc.empresa_id AND t.id=cc.titulo_id JOIN parcelas_financeiras p ON p.empresa_id=t.empresa_id AND p.titulo_id=t.id WHERE cc.empresa_id=? AND cc.contrato_id=? ORDER BY cc.competencia DESC LIMIT 60');$s->execute([$e,$id]);
 $h.='<section class="painel"><h3>Histórico de cobranças recorrentes (até 60)</h3><div class="tabela-rolagem ui-listagem"><table><thead><tr><th>Competência</th><th>Título</th><th>Vencimento</th><th>Valor</th><th>Principal liquidado</th><th>Saldo a receber</th><th>Situação</th><th>Manutenção</th></tr></thead><tbody>';
 $linhasCobranca=$s->fetchAll(PDO::FETCH_ASSOC);
 foreach($linhasCobranca as $x){
 $saldo=$x['cancelado']?0:max(0,\Fulcrum\Modulos\Financeiro\Servicos\Titulos::centavos((string)$x['valor'])-\Fulcrum\Modulos\Financeiro\Servicos\Titulos::centavos((string)$x['liquidado']));
 $h.='<tr><td>'.$esc(\Fulcrum\Nucleo\Formato::competencia($x['competencia'])).'</td><td>#'.(int)$x['titulo_id'].'</td><td>'.$esc(\Fulcrum\Nucleo\Formato::data($x['vencimento'])).'</td><td>'.$esc(\Fulcrum\Nucleo\Formato::moeda($x['valor'])).'</td><td>'.$esc(\Fulcrum\Nucleo\Formato::moeda($x['liquidado'])).'</td><td>'.$esc(\Fulcrum\Nucleo\Formato::moeda(\Fulcrum\Modulos\Financeiro\Servicos\Titulos::decimal($saldo))).'</td><td>'.($x['cancelado']?'Cancelado':($saldo===0?'Liquidado':((float)$x['liquidado']>0?($x['vencimento']<date('Y-m-d')?'Parcial vencido':'Parcial'):($x['vencimento']<date('Y-m-d')?'Vencido':'Em aberto')))).'</td><td>';
 if($editar&&$cobrar&&!$x['cancelado']&&!(int)$x['historico']){
 $campo='<input type="hidden" name="competencia" value="'.$esc($x['competencia']).'">';
 if(in_array($v['situacao'],['ATIVO','SUSPENSO'],true))$h.='<section class="painel ui-alteracao-situacao"><h3>Alterar cobrança</h3>'.$form('alterar_cobranca',$id).$campo.'<div class="ui-alteracao-situacao-campos ui-alteracao-situacao-duas-colunas"><label>Valor<input type="number" data-moeda-br name="valor" min="0.01" step="0.01" required value="'.$esc($x['valor']).'"></label><label>Vencimento<input type="date" name="vencimento" required value="'.$esc($x['vencimento']).'"></label><label class="ui-alteracao-situacao-linha-inteira">Motivo<textarea rows="3" name="motivo" maxlength="250" required></textarea></label></div><div class="ui-acoes ui-rodape-formulario"><button class="ui-acao ui-novo">Salvar alteração</button></div></form></section>';
 $h.='<section class="painel ui-alteracao-situacao"><h3>Cancelar cobrança</h3>'.$form('cancelar_cobranca',$id).$campo.'<label>Motivo<textarea rows="3" name="motivo" maxlength="250" required></textarea></label><div class="ui-alteracao-situacao-aviso"><strong>Atenção às consequências da operação</strong><p>A competência permanecerá registrada e não será gerada novamente.</p></div><label class="ui-alteracao-situacao-confirmacao"><input type="checkbox" name="confirmar" value="1" required> Confirmo o cancelamento.</label><div class="ui-acoes ui-rodape-formulario"><button class="ui-acao">Cancelar cobrança</button></div></form></section>';
 }else $h.='Indisponível';
 $h.='</td></tr>';
 }
 if(!$linhasCobranca)$h.='<tr><td colspan="8">Nenhuma cobrança emitida.</td></tr>';
 $h.='</tbody></table></div></section>';
 }
 if($abaContrato==='documentos'){
 $h.='<section class="painel"><h3>Documentos e anexos</h3>';
 foreach(\Fulcrum\Modulos\Comercial\Servicos\Documentos::listar($c,$u,$o,$e,$id) as $doc){
 $did=(int)$doc['id'];$h.='<p>'.$esc($doc['nome_original']).' — '.$esc($doc['tipo']).' — '.$esc($doc['descricao']).' — '.($doc['arquivado_em']?'Arquivado':'Ativo').' <a class="acao-icone" data-icone="baixar" title="Baixar documento" aria-label="Baixar documento" href="/comercial/documentos/baixar?empresa='.$e.'&amp;contrato='.$id.'&amp;documento='.$did.'">Baixar</a></p>';
 if($editar){
 $acaoDoc=$doc['arquivado_em']?'restaurar':'arquivar';$rotuloDoc=$doc['arquivado_em']?'Restaurar':'Arquivar';$janelaDoc='doc-contrato-'.$id.'-'.$did;
 $h.='<button type="button" class="acao-icone" data-icone="'.$acaoDoc.'" data-janela="'.$janelaDoc.'" title="'.$rotuloDoc.' documento" aria-label="'.$rotuloDoc.' documento" aria-haspopup="dialog">'.$rotuloDoc.'</button>';
 $h.='<dialog id="'.$janelaDoc.'" class="janela-sobreposta" aria-labelledby="'.$janelaDoc.'-titulo"><header class="janela-sobreposta-cabecalho"><h3 id="'.$janelaDoc.'-titulo">'.$rotuloDoc.' documento</h3><button type="button" class="janela-fechar" aria-label="Fechar">×</button></header><section class="janela-sobreposta-corpo"><p>Confirme a operação para '.$esc($doc['nome_original']).'.</p>'.$form($acaoDoc,$id).'<input type="hidden" name="documento" value="'.$did.'"><div class="ui-acoes ui-rodape-formulario"><button>Confirmar '.$rotuloDoc.'</button></div></form></section></dialog>';
 }
 }
 if($editar)$h.=$form('anexar',$id).str_replace(['name="arquivo"','name="anexo_descricao"','Documento opcional','O envio é opcional.'],['name="arquivo" required','name="anexo_descricao" required','Documento','O envio é obrigatório.'],$anexo).'<div class="ui-acoes ui-rodape-formulario"><button class="ui-acao ui-novo">Anexar documento</button></div></form>';
 $h.='</section>';
 }
 if($abaContrato==='historico'){
 $s=$db->prepare('SELECT competencia,valor FROM contratos_valores WHERE empresa_id=? AND contrato_id=? ORDER BY competencia DESC LIMIT 24');$s->execute([$e,$id]);
 $h.='<section class="painel"><h3>Histórico de mensalidades</h3><div class="ui-listagem tabela-rolagem"><table><thead><tr><th>Competência</th><th>Valor mensal (R$)</th></tr></thead><tbody>';
 foreach($s->fetchAll(PDO::FETCH_ASSOC) as $x)$h.='<tr><td>'.$esc(\Fulcrum\Nucleo\Formato::competencia($x['competencia'])).'</td><td>'.$esc(\Fulcrum\Nucleo\Formato::numero($x['valor'])).'</td></tr>';
 $h.='</tbody></table></div></section>';
 $s=$db->prepare('SELECT competencia,anterior,nova,motivo,criado_em FROM contratos_revisoes_composicao WHERE empresa_id=? AND contrato_id=? ORDER BY id DESC LIMIT 50');$s->execute([$e,$id]);
 $h.='<section class="painel"><h3>Revisões dos serviços</h3><div class="ui-listagem tabela-rolagem"><table><thead><tr><th>Registro</th><th>Competência</th><th>Valor anterior</th><th>Novo valor</th><th>Motivo</th></tr></thead><tbody>';
 $revisoes=$s->fetchAll(PDO::FETCH_ASSOC);
 foreach($revisoes as $x){$antes=json_decode($x['anterior'],true,512,JSON_THROW_ON_ERROR);$depois=json_decode($x['nova'],true,512,JSON_THROW_ON_ERROR);$h.='<tr><td>'.$esc(\Fulcrum\Nucleo\Formato::data($x['criado_em'])).'</td><td>'.$esc(\Fulcrum\Nucleo\Formato::competencia($x['competencia'])).'</td><td>'.$esc(\Fulcrum\Nucleo\Formato::moeda($antes['total']??null)).'</td><td>'.$esc(\Fulcrum\Nucleo\Formato::moeda($depois['total']??null)).'</td><td>'.$esc($x['motivo']??'').'</td></tr>';}
 if(!$revisoes)$h.='<tr><td colspan="5">Nenhuma revisão registrada.</td></tr>';
 $h.='</tbody></table></div></section>';
 $podeEditar=$editar&&in_array($v['situacao'],['ATIVO','SUSPENSO'],true);
 if($podeEditar){
 if(($v['modalidade_cobranca']??'RECORRENTE')==='RECORRENTE')$h.='<section class="painel"><h3>Reajustar mensalidade</h3>'.$form('reajustar',$id).'<label>Competência (dia 01)<input type="date" name="competencia" required></label><label>Novo valor<input type="number" data-moeda-br name="valor" min="0.01" step="0.01" required></label><div class="ui-acoes ui-rodape-formulario"><button class="ui-acao ui-novo">Registrar reajuste</button></div></form></section>';
 elseif($cobrar)$h.='<section class="painel"><h3>Reajustar parcelas antecipadas</h3>'.$form('prever_reajuste_antecipado',$id)
 .'<label>Primeira competência (dia 01)<input type="date" name="competencia" required></label>'
 .'<label>Reajuste (%)<input name="taxa" type="number" min="0.01" max="100" step="0.01" required></label>'
 .'<label>Motivo<textarea name="motivo" maxlength="250" required></textarea></label>'
 .'<p>O reajuste inclui parcelas a vencer, em aberto e sem histórico de baixa.</p><div class="ui-acoes ui-rodape-formulario"><button class="ui-acao ui-novo">Conferir reajuste</button></div></form></section>';
 }
 $s=$db->prepare('SELECT anterior,nova,motivo,criado_em FROM contratos_situacoes WHERE empresa_id=? AND contrato_id=? ORDER BY id DESC LIMIT 50');$s->execute([$e,$id]);
 $h.='<section class="painel"><h3>Histórico de situações (até 50)</h3>';
 foreach($s->fetchAll(PDO::FETCH_ASSOC) as $x)$h.='<p>'.$esc($x['criado_em']).' — '.$esc($x['anterior']).' → '.$esc($x['nova']).' — '.$esc($x['motivo']).'</p>';
 $h.='</section>';
 $s=$db->prepare('SELECT termino_anterior,termino_novo,motivo,criado_em FROM contratos_renovacoes WHERE empresa_id=? AND contrato_id=? ORDER BY id DESC LIMIT 50');$s->execute([$e,$id]);
 $h.='<section class="painel"><h3>Histórico de renovações</h3>';
 foreach($s->fetchAll(PDO::FETCH_ASSOC) as $x)$h.='<p>'.$esc($x['criado_em']).' — '.$esc($x['termino_anterior']).' → '.$esc($x['termino_novo']??'Indeterminado').' — '.$esc($x['motivo']).'</p>';
 $h.='</section>';
 if($editar&&($v['modalidade_cobranca']??'RECORRENTE')==='RECORRENTE'&&$v['termino']!==null&&in_array($v['situacao'],['ATIVO','SUSPENSO'],true)){
 $h.='<section class="painel ui-alteracao-situacao"><h3>Renovar contrato</h3>'.$form('renovar',$id).'<input type="hidden" name="termino_esperado" value="'.$esc($v['termino']).'"><div class="ui-alteracao-situacao-campos"><label>Novo término (vazio para prazo indeterminado)<input type="date" name="termino_novo"></label><label>Motivo<textarea rows="3" name="motivo" maxlength="250" required></textarea></label></div>'.$anexo.'<div class="ui-alteracao-situacao-aviso"><strong>Atenção às consequências da operação</strong><p>A renovação não reativa contratos suspensos nem altera cobranças emitidas.</p></div><label class="ui-alteracao-situacao-confirmacao"><input type="checkbox" name="confirmar" value="1" required> Confirmo a nova vigência.</label><div class="ui-acoes ui-rodape-formulario"><button class="ui-acao ui-novo">Renovar</button></div></form></section>';
 }
 if($editar&&$cobrar&&$v['modalidade_cobranca']==='ANTECIPADA'&&$v['situacao']==='ATIVO'&&$v['termino']!==null){
 $q=$db->prepare('SELECT id,nome FROM vendas_formas_pagamento WHERE empresa_id=? AND ativo=1 ORDER BY nome');
 $q->execute([$e]);
 $h.='<section class="painel ui-alteracao-situacao contrato-formulario"><h3>Renovar com novo plano de parcelas</h3>'.$form('renovar',$id).'<input type="hidden" name="termino_esperado" value="'.$esc($v['termino']).'">';
 $h.='<input type="hidden" name="plano_parcelas[termino_anterior]" value="'.$esc($v['termino']).'">';
 $h.='<div class="contrato-grade ui-alteracao-situacao-campos ui-alteracao-situacao-duas-colunas"><label>Novo término<input type="date" name="termino_novo" required></label>';
 $h.='<label>Valor a dividir ou repetir<input type="number" data-moeda-br name="plano_parcelas[valor]" min="0.01" step="0.01" required></label>';
 $h.='<label>Distribuição<select name="plano_parcelas[modo]"><option value="DIVIDIR">Dividir valor</option><option value="REPETIR">Repetir valor</option></select></label>';
 $h.='<label>Quantidade<input type="number" name="plano_parcelas[quantidade]" value="1" min="1" max="120" required></label>';
 $h.='<label>Primeiro vencimento<input type="date" name="plano_parcelas[primeiro_vencimento]" required></label>';
 $h.='<label>Intervalo em dias (0 = mensal)<input type="number" name="plano_parcelas[intervalo]" value="0" min="0" max="365" required></label>';
 $h.='<label>Forma de pagamento<select name="plano_parcelas[forma_pagamento_id]" required><option value="">Selecione</option>';
 foreach($q->fetchAll(PDO::FETCH_ASSOC) as $f)$h.='<option value="'.(int)$f['id'].'">'.$esc($f['nome']).'</option>';
 $h.='</select></label></div><div class="ui-alteracao-situacao-aviso"><strong>Atenção à geração das parcelas</strong><p>As novas competências começam no mês seguinte ao término anterior. As parcelas já emitidas são preservadas.</p></div>';
 $h.='<label>Motivo<textarea rows="3" name="motivo" maxlength="250" required></textarea></label>'.$anexo;
 $h.='<label class="ui-alteracao-situacao-confirmacao"><input type="checkbox" name="confirmar" value="1" required> Confirmo a renovação e a geração das novas parcelas.</label><div class="ui-acoes ui-rodape-formulario"><button class="ui-acao ui-novo">Renovar e gerar parcelas</button></div></form></section>';
 }
 }
 $h.='</section>';
 }
 if(!$detalhe){
 if($linhas)$h.='</tbody></table></div>';
 $h.='<p>Página '.$pagina.'</p>';
 if($pagina>1)$h.='<a href="'.$esc('/comercial/contratos?'.http_build_query(['empresa'=>$e,'busca'=>$busca,'estado'=>$estado,'pagina'=>$pagina-1])).'">Anterior</a> ';
 if(count($linhas)>20)$h.='<a href="'.$esc('/comercial/contratos?'.http_build_query(['empresa'=>$e,'busca'=>$busca,'estado'=>$estado,'pagina'=>$pagina+1])).'">Próxima</a>';
 }
 pagina($detalhe?'Contrato':'Contratos',$h.'</div>');
 }catch(DomainException $x){http_response_code(403);pagina('Consulta indisponível','<a href="/">Voltar</a>');}
});
$r->adicionar('POST','/comercial/contratos',static function():void{
 if(!Autenticacao::autenticado())ir('/login');
 if(!ProtecaoCsrf::validar(is_string($_POST['csrf']??null)?$_POST['csrf']:null)){http_response_code(403);return;}
 $e=filter_var($_POST['empresa']??null,FILTER_VALIDATE_INT);$id=filter_var($_POST['id']??null,FILTER_VALIDATE_INT);
 if(!$e||$e<1||$id===false||$id<0){http_response_code(400);return;}
 try{
 $c=BancoDados::central();$u=(int)$_SESSION['usuario_id'];$o=(int)($_SESSION['organizacao_id']??0);
 Contratos::contexto($c,$u,$o,$e,'comercial.consultar');
 $acao=$_POST['acao']??'';
 $retornoCarteira=[];
 if($id){
 $retornoCarteira=['carteira_empresa'=>($_POST['carteira_empresa']??'')==='todas'?'todas':$e,'busca'=>is_string($_POST['carteira_busca']??null)?mb_substr($_POST['carteira_busca'],0,100):'','estado'=>in_array($_POST['carteira_estado']??'',['ATIVO','SUSPENSO','ENCERRADO','CANCELADO'],true)?$_POST['carteira_estado']:'','pagina'=>filter_var($_POST['carteira_pagina']??1,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>100000]])?:1];
 }
 $contextoUrl=$retornoCarteira?'&amp;'.htmlspecialchars(http_build_query($retornoCarteira),ENT_QUOTES,'UTF-8'):'';
 $contextoCampos='';foreach($retornoCarteira as $k=>$v){$nome=$k==='carteira_empresa'?$k:'carteira_'.$k;$contextoCampos.='<input type="hidden" name="'.$nome.'" value="'.htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8').'">';}

 if($acao==='salvar'){
 $dados=$_POST;unset($dados['itens']);
 foreach(['acrescimo_percentual','desconto_percentual'] as $campo)if(($dados[$campo]??null)==='')unset($dados[$campo]);
 if(isset($_POST['linhas_servicos'])){
 if($id||\Fulcrum\Nucleo\Ambiente::obter('ESTOQUE_HABILITADO','false')!=='true'||!is_array($_POST['linhas_servicos'])||count($_POST['linhas_servicos'])>10)throw new DomainException('Itens indisponíveis.');
 $itens=[];
 foreach($_POST['linhas_servicos'] as $linha){
 if(!is_array($linha)||!is_string($linha['servico_id']??null))throw new DomainException('Item inválido.');
 if($linha['servico_id']==='')continue;
 foreach(['quantidade','preco','desconto'] as $campo)if(!is_string($linha[$campo]??null))throw new DomainException('Item inválido.');
 if($linha['preco']==='')unset($linha['preco']);
 $itens[]=$linha;
 }
 if($itens)$dados['itens']=$itens;
 }
 Contratos::salvar($c,$u,$o,$e,$dados,$id?:null,\Fulcrum\Modulos\Comercial\Servicos\Documentos::opcional($_FILES['arquivo']??[],$_POST));
 }
 elseif(in_array($acao,['revisar_servicos','prever_revisao_servicos'],true)&&$id){
 if(\Fulcrum\Nucleo\Ambiente::obter('ESTOQUE_HABILITADO','false')!=='true'||($acao==='revisar_servicos'&&($_POST['confirmar']??'')!=='1'))throw new DomainException('Confirme a revisão dos serviços.');
 $linhas=$_POST['linhas_servicos']??null;
 if(!is_array($linhas)||count($linhas)>100)throw new DomainException('Composição inválida.');
 $dados=$_POST;$dados['itens']=[];
 foreach($linhas as $linha){
 if(!is_array($linha)||!is_string($linha['servico_id']??null))throw new DomainException('Serviço inválido.');
 if($linha['servico_id']==='')continue;
 foreach(['quantidade','preco','desconto'] as $campo)if(!is_string($linha[$campo]??null))throw new DomainException('Item inválido.');
 if($linha['preco']==='')unset($linha['preco']);
 $dados['itens'][]=$linha;
 }
 $modo=$_POST['modo_revisao']??null;
 $serv=\Fulcrum\Modulos\Comercial\Servicos\RevisaoComposicao::class;
 if($acao==='prever_revisao_servicos'){
 if(!in_array($modo,['inicial','futura'],true))throw new DomainException('Modo inválido.');
 $db=Contratos::contexto($c,$u,$o,$e,'comercial.editar');
 $q=$db->prepare('SELECT primeira_competencia FROM contratos WHERE empresa_id=? AND id=?');$q->execute([$e,$id]);
 $competencia=$modo==='inicial'?$q->fetchColumn():($_POST['competencia']??null);
 if(!is_string($competencia))throw new DomainException('Competência inválida.');
 $previa=$serv::prever($c,$u,$o,$e,$id,$competencia,$dados);
 $esc=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
 $h='<section class="painel"><h3>Resumo da revisão</h3><p>Competência: '.$esc(\Fulcrum\Nucleo\Formato::competencia($competencia)).'</p><p>Valor anterior: '.$esc(\Fulcrum\Nucleo\Formato::moeda($previa['anterior'])).' | Novo valor: '.$esc(\Fulcrum\Nucleo\Formato::moeda($previa['nova']['total'])).'</p><table><thead><tr><th>Competência</th><th>Valor atual</th><th>Valor proposto</th><th>Situação</th></tr></thead><tbody>';
 foreach($previa['cobrancas'] as $linha)$h.='<tr><td>'.$esc(\Fulcrum\Nucleo\Formato::competencia($linha['competencia'])).'</td><td>'.$esc(\Fulcrum\Nucleo\Formato::moeda($linha['anterior'])).'</td><td>'.$esc(\Fulcrum\Nucleo\Formato::moeda($linha['proposto'])).'</td><td>'.($linha['elegivel']?'Elegível para atualização':'Protegida').'</td></tr>';
 $h.='</tbody></table><p>Somente cobranças elegíveis serão atualizadas; as demais permanecerão intactas.</p>';
 if($modo==='futura'||!$previa['cobrancas']){
 $h.='<form method="post" action="/comercial/contratos">'.$contextoCampos;
 foreach(['csrf'=>ProtecaoCsrf::token(),'empresa'=>$e,'id'=>$id,'acao'=>'revisar_servicos','modo_revisao'=>$modo,'competencia'=>$competencia,'assinatura_revisao'=>$serv::assinatura($e,$id,$u,$competencia,$previa['anterior'],$previa['nova'],$dados['motivo']??null,$previa['cobrancas'])] as $k=>$val)$h.='<input type="hidden" name="'.$k.'" value="'.$esc($val).'">';
 foreach(['motivo','acrescimo_global','desconto_global','acrescimo_percentual','desconto_percentual'] as $k)if(is_string($dados[$k]??null))$h.='<input type="hidden" name="'.$k.'" value="'.$esc($dados[$k]).'">';
 foreach($dados['itens'] as $i=>$item)foreach(['servico_id','quantidade','preco','desconto'] as $k)$h.='<input type="hidden" name="linhas_servicos['.$i.']['.$k.']" value="'.$esc($item[$k]??'').'">';
 $h.='<label><input type="checkbox" name="confirmar" value="1" required> Confirmo a revisão.</label><div class="ui-acoes ui-rodape-formulario"><button class="ui-acao ui-novo">Salvar revisão</button></div></form>';
 }
 $h.='<a class="ui-acao" href="/comercial/contratos?empresa='.$e.'&amp;contrato='.$id.'&amp;aba=servicos'.$contextoUrl.'">Voltar</a></section>';
 pagina('Prévia da revisão dos serviços',$h);return;
 }
 if($modo==='inicial')$serv::salvarInicial($c,$u,$o,$e,$id,$dados);
 elseif($modo==='futura'&&is_string($_POST['competencia']??null))$serv::salvarFutura($c,$u,$o,$e,$id,$_POST['competencia'],$dados);
 else throw new DomainException('Modo de revisão inválido.');
 }
 elseif($id&&in_array($acao,['prever_parcelamento_existente','gerar_parcelamento_existente'],true)){
 $plano=$_POST['plano_parcelas']??null;if(!is_array($plano))throw new DomainException('Plano inválido.');
 $serv=\Fulcrum\Modulos\Comercial\Servicos\ParcelamentoContratual::class;
 if($acao==='gerar_parcelamento_existente'){
 if(($_POST['confirmar']??'')!=='1'||!is_array($_POST['parcelas_contrato']??null))throw new DomainException('Confirme as parcelas.');
 $assinatura=$_POST['assinatura_previa']??null;if(!is_string($assinatura)||!preg_match('/^[a-f0-9]{64}$/D',$assinatura))throw new DomainException('Prévia inválida.');
 $serv::gerarExistente($c,$u,$o,$e,$id,$plano,$_POST['parcelas_contrato'],$assinatura);
 }else{
 $db=Contratos::contexto($c,$u,$o,$e,'comercial.editar');Contratos::contexto($c,$u,$o,$e,'comercial.cobrar');Contratos::contexto($c,$u,$o,$e,'financeiro.editar');
 $baseParcela=$serv::baseExistente($db,$e,$id);
 if(($baseParcela['historico']||$baseParcela['termino']===null)&&($plano['modo']??null)!=='REPETIR')throw new DomainException('Utilize repetição do valor vigente.');
 $ps=$serv::configurar($baseParcela['valor'],$baseParcela['competencia'],$plano);
 if($baseParcela['termino']!==null&&substr($ps[count($ps)-1]['competencia'],0,7)!==substr($baseParcela['termino'],0,7))throw new DomainException('Plano não cobre as competências restantes.');
 $esc=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
 $h='<form method="post" action="/comercial/contratos">'.$contextoCampos;
 foreach(['csrf'=>ProtecaoCsrf::token(),'empresa'=>$e,'id'=>$id,'acao'=>'gerar_parcelamento_existente','assinatura_previa'=>$serv::assinaturaPrevia($baseParcela,$plano)] as $k=>$val)$h.='<input type="hidden" name="'.$k.'" value="'.$esc($val).'">';
 foreach(['quantidade','primeiro_vencimento','intervalo','modo','forma_pagamento_id'] as $k)$h.='<input type="hidden" name="plano_parcelas['.$k.']" value="'.$esc($plano[$k]??0).'">';
 $q=$db->prepare('SELECT id,nome FROM vendas_formas_pagamento WHERE empresa_id=? AND ativo=1 ORDER BY nome');$q->execute([$e]);$formas=$q->fetchAll(PDO::FETCH_ASSOC);
 if(!in_array((int)$plano['forma_pagamento_id'],array_map('intval',array_column($formas,'id')),true))throw new DomainException('Forma de pagamento indisponível.');
 $q=$db->prepare("SELECT id,nome FROM categorias_financeiras WHERE empresa_id=? AND ativa=1 AND natureza='RECEITA' AND tipo_categoria='ANALITICA' ORDER BY nome");$q->execute([$e]);$cats=\Fulcrum\Modulos\Financeiro\Servicos\CategoriasFinanceiras::opcoes($db,$e,'RECEITA');
 $q=$db->prepare('SELECT id,nome FROM centros_custo WHERE empresa_id=? AND ativo=1 ORDER BY nome');$q->execute([$e]);$centros=$q->fetchAll(PDO::FETCH_ASSOC);
 $q=$db->prepare('SELECT categoria_id,centro_custo_id FROM contratos WHERE empresa_id=? AND id=?');$q->execute([$e,$id]);$classificacao=$q->fetch(PDO::FETCH_ASSOC);
 $h.='<div class="ui-listagem"><table><thead><tr><th>Competência</th><th>Vencimento</th><th>Valor</th><th>Forma de pagamento</th><th>Plano de contas</th><th>Centro de custo</th><th>Observação</th></tr></thead><tbody>';
 foreach($ps as $i=>$p){
 $h.='<tr><td>'.$esc(\Fulcrum\Nucleo\Formato::competencia($p['competencia'])).'</td><td><input aria-label="Vencimento" type="date" required name="parcelas_contrato['.$i.'][vencimento]" value="'.$esc($p['vencimento']).'"></td><td><input aria-label="Valor" type="number" data-moeda-br required min="0.01" step="0.01" name="parcelas_contrato['.$i.'][valor]" value="'.$esc($p['valor']).'"></td><td><select aria-label="Forma de pagamento" name="parcelas_contrato['.$i.'][forma_pagamento_id]" required>';
 foreach($formas as $f)$h.='<option value="'.(int)$f['id'].'"'.((int)$f['id']===(int)$p['forma_pagamento_id']?' selected':'').'>'.$esc($f['nome']).'</option>';
 $h.='</select></td><td><select aria-label="Plano de contas" name="parcelas_contrato['.$i.'][categoria_id]" required>';
 foreach($cats as $f)$h.='<option value="'.(int)$f['id'].'"'.((int)$f['id']===(int)$classificacao['categoria_id']?' selected':'').'>'.$esc($f['nome']).'</option>';
 $h.='</select></td><td><select aria-label="Centro de custo" name="parcelas_contrato['.$i.'][centro_custo_id]"><option value="0">Sem centro de custo</option>';
 foreach($centros as $f)$h.='<option value="'.(int)$f['id'].'"'.((int)$f['id']===(int)$classificacao['centro_custo_id']?' selected':'').'>'.$esc($f['nome']).'</option>';
 $h.='</select></td><td><input aria-label="Observação" name="parcelas_contrato['.$i.'][observacao]" maxlength="250"></td></tr>';
 }
 $h.='</tbody></table></div><p>O total original deve ser preservado. A confirmação gera os títulos financeiros. Contratos por prazo indeterminado permanecem recorrentes.</p><label><input type="checkbox" name="confirmar" value="1" required> Confirmo a geração.</label><div class="ui-acoes ui-rodape-formulario"><a class="ui-acao" href="/comercial/contratos?empresa='.$e.'&amp;contrato='.$id.$contextoUrl.'">Cancelar</a><button class="ui-acao ui-novo">Gerar cobranças em lote</button></div></form>';
 pagina('Prévia das cobranças em lote',$h);return;
 }}
 elseif($id&&in_array($acao,['alterar_cobranca','cancelar_cobranca'],true)){
 $cancelar=$acao==='cancelar_cobranca';
 $competencia=$_POST['competencia']??null;$motivo=$_POST['motivo']??null;$valor=$_POST['valor']??null;$vencimento=$_POST['vencimento']??null;
 if(!is_string($competencia)||!is_string($motivo)||($cancelar&&($_POST['confirmar']??'')!=='1')||(!$cancelar&&(!is_string($valor)||!is_string($vencimento))))throw new DomainException('Confira os dados da cobrança.');
 Cobrancas::manter($c,$u,$o,$e,$id,$competencia,$motivo,$cancelar?null:$valor,$cancelar?null:$vencimento,$cancelar);
 }
 elseif($acao==='cancelar_parcela'&&$id){
 $numero=filter_var($_POST['numero']??null,FILTER_VALIDATE_INT);
 if(!$numero||!is_string($_POST['motivo']??null)||($_POST['confirmar']??'')!=='1')throw new DomainException('Confirme o cancelamento e informe o motivo.');
 \Fulcrum\Modulos\Comercial\Servicos\ManutencaoParcela::cancelar($c,$u,$o,$e,$id,$numero,$_POST['motivo']);
 }
 elseif($acao==='alterar_parcela'&&$id){
 $numero=filter_var($_POST['numero']??null,FILTER_VALIDATE_INT);$forma=filter_var($_POST['forma_pagamento_id']??null,FILTER_VALIDATE_INT);
 $categoria=($_POST['categoria_id']??'')===''?null:filter_var($_POST['categoria_id'],FILTER_VALIDATE_INT);$centro=($_POST['centro_custo_id']??'')===''?null:filter_var($_POST['centro_custo_id'],FILTER_VALIDATE_INT);
 if($categoria===false||$centro===false||!is_string($_POST['valor']??null))throw new DomainException('Classificação ou valor inválido.');
 if(!$numero||!$forma||!is_string($_POST['vencimento']??null)||!is_string($_POST['motivo']??null))throw new DomainException('Dados da parcela inválidos.');
 \Fulcrum\Modulos\Comercial\Servicos\ManutencaoParcela::alterar($c,$u,$o,$e,$id,$numero,$_POST['vencimento'],$forma,$_POST['motivo'],$_POST['valor'],$categoria,$centro);
 }
 elseif($acao==='anexar'&&$id)\Fulcrum\Modulos\Comercial\Servicos\Documentos::anexar($c,$u,$o,$e,$id,$_FILES['arquivo']??[],(string)($_POST['anexo_tipo']??''),(string)($_POST['anexo_descricao']??''));
 elseif(in_array($acao,['arquivar','restaurar'],true)&&$id){
 $did=filter_var($_POST['documento']??null,FILTER_VALIDATE_INT);if(!$did||$did<1)throw new DomainException('Documento inválido.');
 \Fulcrum\Modulos\Comercial\Servicos\Documentos::arquivar($c,$u,$o,$e,$id,$did,$acao==='arquivar');
 }
 elseif(in_array($acao,['feriado_salvar','feriado_remover'],true)){
 $db=Contratos::contexto($c,$u,$o,$e,'comercial.editar');
 $data=\Fulcrum\Modulos\Comercial\Servicos\CalendarioContratual::data((string)($_POST['data']??''))->format('Y-m-d');
 $desc=trim((string)($_POST['descricao']??''));
 if($acao==='feriado_salvar'&&($desc===''||!mb_check_encoding($desc,'UTF-8')||mb_strlen($desc)>150))throw new DomainException('Descrição inválida.');
 $db->beginTransaction();
 try{
 if($acao==='feriado_salvar')$db->prepare('INSERT INTO feriados_empresas(empresa_id,data,descricao) VALUES(?,?,?) ON DUPLICATE KEY UPDATE descricao=VALUES(descricao)')->execute([$e,$data,$desc]);
 else $db->prepare('DELETE FROM feriados_empresas WHERE empresa_id=? AND data=?')->execute([$e,$data]);
 \Fulcrum\Nucleo\Permissoes::auditar($db,$u,'comercial.'.$acao,'empresa='.$e.' data='.$data);
 $db->commit();
 }catch(\Throwable $x){if($db->inTransaction())$db->rollBack();throw $x;}
 }
 elseif($acao==='lote'){
 if(($_POST['confirmar']??'')!=='1')throw new DomainException('Confirme o processamento.');
 $selecionados=$_POST['contratos_selecionados']??null;if(!is_array($selecionados)||!$selecionados)throw new DomainException('Selecione os contratos para emissão.');
 $res=Cobrancas::lote($c,$u,$o,$e,$selecionados);
 $h='<p>Emitidos: '.(int)$res['emitidos'].' | Ignorados: '.(int)$res['ignorados'].' | Falhas: '.count($res['falhas']).'</p>';
 foreach($res['falhas'] as $f)$h.='<p>Contrato #'.(int)$f['contrato'].' — '.htmlspecialchars($f['motivo'],ENT_QUOTES,'UTF-8').'</p>';
 pagina('Resultado do processamento',$h.'<a href="/comercial/contratos?empresa='.$e.'">Voltar</a>');return;
 }
 elseif($acao==='renovar'&&$id){
 if(($_POST['confirmar']??'')!=='1')throw new DomainException('Confirme a renovação.');
 $fim=(string)($_POST['termino_novo']??'');
 $esperado=$_POST['termino_esperado']??null;if(!is_string($esperado)||$esperado==='')throw new DomainException('Reabra o contrato para confirmar a vigência.');
 Contratos::renovar($c,$u,$o,$e,$id,$fim===''?null:$fim,(string)($_POST['motivo']??''),\Fulcrum\Modulos\Comercial\Servicos\Documentos::opcional($_FILES['arquivo']??[],$_POST),$_POST['plano_parcelas']??null,$esperado);
 }
 elseif($acao==='situacao'&&$id){if(($_POST['confirmar']??'')!=='1')throw new DomainException('Confirme a alteração.');Contratos::situacao($c,$u,$o,$e,$id,(string)($_POST['situacao']??''),(string)($_POST['motivo']??''));}
 elseif($id&&in_array($acao,['prever_reajuste_antecipado','aplicar_reajuste_antecipado'],true)){
 $aplicar=$acao==='aplicar_reajuste_antecipado';
 $competencia=$_POST['competencia']??null;$taxa=$_POST['taxa']??null;$motivo=$_POST['motivo']??null;
 $chave=$aplicar?($_POST['chave']??''):null;
 if(!is_string($competencia)||!is_string($taxa)||!is_string($motivo)||($aplicar&&(!is_string($chave)||($_POST['confirmar']??'')!=='1')))throw new DomainException('Confira os dados e confirme o reajuste.');
 $r=ReajusteAntecipado::executar($c,$u,$o,$e,$id,$competencia,$taxa,$motivo,$chave);
 if(!$aplicar){
 $esc=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
 $voltar='<a href="/comercial/contratos?empresa='.$e.'&amp;contrato='.$id.$contextoUrl.'">Voltar ao contrato</a>';
 if(!$r['linhas']){pagina('Prévia do reajuste','<p>Nenhuma parcela elegível com alteração de valor.</p>'.$voltar);return;}
 $h='<p>Reajuste de '.$esc($r['taxa']).'% a partir de '.$esc($competencia).'. Impacto total de '.$esc(\Fulcrum\Nucleo\Formato::moeda($r['impacto'])).'.</p><p>Motivo: '.$esc($r['motivo']).'</p>';
 $h.='<div class="tabela-rolagem ui-listagem"><table><thead><tr><th>Parcela</th><th>Competência</th><th>Vencimento</th><th>Valor atual</th><th>Novo valor</th></tr></thead><tbody>';
 foreach($r['linhas'] as $l)$h.='<tr><td>'.(int)$l['numero'].'</td><td>'.$esc(\Fulcrum\Nucleo\Formato::competencia($l['competencia'])).'</td><td>'.$esc(\Fulcrum\Nucleo\Formato::data($l['vencimento'])).'</td><td>'.$esc(\Fulcrum\Nucleo\Formato::moeda($l['antes'])).'</td><td>'.$esc(\Fulcrum\Nucleo\Formato::moeda($l['depois'])).'</td></tr>';
 $h.='</tbody></table></div><form method="post" action="/comercial/contratos">'.$contextoCampos;
 foreach(['csrf'=>ProtecaoCsrf::token(),'empresa'=>$e,'id'=>$id,'acao'=>'aplicar_reajuste_antecipado','competencia'=>$competencia,'taxa'=>$r['taxa'],'motivo'=>$r['motivo'],'chave'=>$r['chave']] as $k=>$valor)$h.='<input type="hidden" name="'.$k.'" value="'.$esc($valor).'">';
 $h.='<label><input type="checkbox" name="confirmar" value="1" required> Confirmo os valores apresentados.</label><div class="ui-acoes ui-rodape-formulario"><button class="ui-acao ui-novo">Aplicar reajuste</button></div></form>';
 pagina('Prévia do reajuste',$h.$voltar);return;
 }
 }
 elseif($acao==='reajustar'&&$id)Contratos::reajustar($c,$u,$o,$e,$id,(string)($_POST['competencia']??''),(string)($_POST['valor']??''));
 elseif($acao==='cobrar'&&$id){$t=Cobrancas::gerar($c,$u,$o,$e,$id,(string)($_POST['competencia']??''));pagina('Resultado da cobrança','<p>'.($t===null?'Nenhuma nova cobrança elegível.':'Título financeiro #'.(int)$t).'</p><a href="/comercial/contratos?empresa='.$e.'&amp;contrato='.$id.'&amp;aba=cobrancas'.$contextoUrl.'">Voltar às cobranças</a>');return;}
 else throw new DomainException('Operação inválida.');
 $abaRetorno=match($acao){
 'revisar_servicos'=>'servicos',
 'gerar_parcelamento_existente','alterar_cobranca','cancelar_cobranca','alterar_parcela','cancelar_parcela','cobrar'=>'cobrancas',
 'anexar','arquivar','restaurar'=>'documentos',
 'renovar','reajustar','aplicar_reajuste_antecipado'=>'historico',
 default=>'dados'};
 ir('/comercial/contratos?empresa='.$e.(in_array($acao,['feriado_salvar','feriado_remover'],true)?'&secao=feriados':($id?'&contrato='.$id.'&aba='.$abaRetorno.($retornoCarteira?'&'.http_build_query($retornoCarteira):''):'')));
 }catch(DomainException $x){http_response_code(400);pagina('Operação recusada','<p>'.htmlspecialchars($x->getMessage(),ENT_QUOTES,'UTF-8').'</p><a href="/comercial/contratos?empresa='.$e.'">Voltar</a>');}
});
