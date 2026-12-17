<?php
declare(strict_types=1);
use Fulcrum\Nucleo\{Autenticacao,BancoDados,ProtecaoCsrf,Ambiente};
use Fulcrum\Modulos\Financeiro\Servicos\CadastrosBasicos;
use Fulcrum\Modulos\Vendas\Servicos\{Rascunhos,Catalogo,Finalizacao,Cancelamento,FormasPagamento,Configuracoes};
$r->adicionar('GET','/vendas',static function():void{
 if(!Autenticacao::autenticado())ir('/login');
 if(Ambiente::obter('VENDAS_HABILITADAS','false')!=='true'){http_response_code(404);return;}
 try{
 $c=BancoDados::central();$u=(int)$_SESSION['usuario_id'];$o=(int)($_SESSION['organizacao_id']??0);
 [$db,$emp]=CadastrosBasicos::contexto($c,$u,$o,'vendas.editar');
 $ids=array_map('intval',array_column($emp,'id'));if(!$ids)throw new DomainException('Sem empresa autorizada.');
 $e=filter_var((($_GET['empresa']??'todas')==='todas'?$ids[0]:$_GET['empresa']),FILTER_VALIDATE_INT);if(!in_array($e,$ids,true))throw new DomainException('Empresa não autorizada.');
 $esc=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
 $v=filter_var($_GET['venda']??0,FILTER_VALIDATE_INT);if($v===false||$v<0)throw new DomainException('Venda inválida.');
 $secao=$_GET['secao']??'consulta';
 if(!in_array($secao,['consulta','pdv','realizadas','rascunhos','canceladas'],true))throw new DomainException('Seção inválida.');
 $modoPdv=$secao==='pdv'&&!$v;
 if($modoPdv&&count($ids)>1&&(!isset($_GET['empresa'])||$_GET['empresa']==='todas')){
 $h='<div class="ui-cadastro"><section class="ui-painel" data-ui-aberto="true"><form method="get"><input type="hidden" name="secao" value="pdv"><label>Empresa responsável<select name="empresa" required><option value="">Selecione</option>';
 foreach($emp as $x)$h.='<option value="'.(int)$x['id'].'">'.$esc($x['nome']).'</option>';
 pagina('Fulcrum PDV',$h.'</select></label><button>Continuar</button></form></section></div>');return;
 }
 if(($v||isset($_GET['novo'])||isset($_GET['configurar'])||isset($_GET['cliente_busca']))&&count($ids)>1&&(!isset($_GET['empresa'])||$_GET['empresa']==='todas'))throw new DomainException('Informe a empresa responsável.');
 if(!$v&&!$modoPdv&&!isset($_GET['novo'])&&!isset($_GET['cliente_busca'])&&!isset($_GET['configurar'])){
 $empresa=$_GET['empresa']??'todas';$nomes=array_column($emp,'nome','id');
 $busca=$_GET['busca']??'';if(!is_string($busca)||mb_strlen($busca)>180)throw new DomainException('Pesquisa inválida.');
 $antes=filter_var($_GET['antes']??0,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);if($antes===false)throw new DomainException('Cursor inválido.');
 $selecionadas=$empresa==='todas'?$ids:[$e];
 $situacoes=match($secao){'realizadas'=>['FINALIZADA'],'rascunhos'=>['RASCUNHO'],'canceladas'=>['CANCELADA'],default=>['RASCUNHO','FINALIZADA','CANCELADA']};
 $base='/vendas?secao='.$secao;
 $h='<div class="ui-cadastro"><div class="ui-acoes">';
 if($secao==='consulta'||$secao==='rascunhos'){
 if(count($ids)===1)$h.='<a class="ui-acao ui-novo" href="/vendas?novo=1&amp;empresa='.$ids[0].'">+ Nova venda</a>';
 else $h.='<button type="button" class="ui-acao ui-novo" data-ui-painel aria-controls="vendas-empresa-nova" aria-expanded="false">+ Nova venda</button>';
 }
 $h.='<button type="button" class="ui-acao" data-ui-painel aria-controls="vendas-filtro" aria-expanded="false">Filtrar</button></div>';
 if(count($ids)>1&&in_array($secao,['consulta','rascunhos'],true)){
 $h.='<section id="vendas-empresa-nova" class="ui-painel"><form method="get"><input type="hidden" name="novo" value="1"><label>Empresa responsável<select name="empresa" required><option value="">Selecione</option>';
 foreach($nomes as $id=>$nome)$h.='<option value="'.(int)$id.'">'.$esc($nome).'</option>';
 $h.='</select></label><button>Continuar</button></form></section>';
 }
 if(isset($_SESSION['mensagem_vendas'])){$h.='<p role="status">'.$esc($_SESSION['mensagem_vendas']).'</p>';unset($_SESSION['mensagem_vendas']);}
 $h.='<section id="vendas-filtro" class="ui-painel ui-filtros"><form method="get"><input type="hidden" name="secao" value="'.$secao.'">';
 if(count($ids)>1){$h.='<label>Empresa<select name="empresa"><option value="todas">Todas as autorizadas</option>';foreach($nomes as $id=>$nome)$h.='<option value="'.(int)$id.'"'.((string)$id===(string)$empresa?' selected':'').'>'.$esc($nome).'</option>';$h.='</select></label>';}
 $h.='<label>Pesquisar<input name="busca" maxlength="180" value="'.$esc($busca).'"></label><div class="ui-acoes ui-rodape-formulario"><a class="ui-acao" href="'.$base.'">Limpar filtros</a><button class="ui-acao">Aplicar filtros</button></div></form></section>';
 $sql='SELECT v.id,v.empresa_id,v.situacao,p.nome AS cliente FROM vendas v LEFT JOIN pessoas p ON p.id=v.pessoa_id AND p.empresa_id=v.empresa_id WHERE v.empresa_id IN ('.implode(',',array_fill(0,count($selecionadas),'?')).') AND v.situacao IN ('.implode(',',array_fill(0,count($situacoes),'?')).')';
 $args=array_merge($selecionadas,$situacoes);
 if($busca!==''){$sql.=' AND (CONVERT(p.nome USING utf8mb4) COLLATE utf8mb4_unicode_ci LIKE CONCAT(CHAR(37),REPLACE(REPLACE(REPLACE(CONVERT(? USING utf8mb4),CHAR(33),CHAR(33,33)),CHAR(37),CHAR(33,37)),CHAR(95),CHAR(33,95)),CHAR(37)) COLLATE utf8mb4_unicode_ci ESCAPE CHAR(33) OR CAST(v.id AS CHAR)=?)';array_push($args,$busca,$busca);}
 if($antes){$cursorEmpresa=filter_var($_GET['cursor_empresa']??0,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);if($cursorEmpresa===false)throw new DomainException('Cursor inválido.');$sql.=' AND (v.id<? OR (v.id=? AND v.empresa_id>?))';array_push($args,$antes,$antes,$cursorEmpresa);}
 $q=$db->prepare($sql.' ORDER BY v.id DESC,v.empresa_id ASC LIMIT 51');$q->execute($args);$rows=$q->fetchAll(PDO::FETCH_ASSOC);
 $h.='<div class="ui-listagem"><table><thead><tr><th>Venda</th><th>Cliente</th><th>Empresa</th><th>Situação</th><th>Ações</th></tr></thead><tbody>';
 foreach(array_slice($rows,0,50) as $x)$h.='<tr><td>'.(int)$x['id'].'</td><td>'.$esc($x['cliente']??'Sem cliente').'</td><td>'.$esc($nomes[$x['empresa_id']]).'</td><td>'.$esc($x['situacao']).'</td><td><a href="'.$base.'&amp;empresa='.(int)$x['empresa_id'].'&amp;venda='.(int)$x['id'].'">Consultar</a></td></tr>';
 if(!$rows)$h.='<tr><td colspan="5">Nenhuma venda encontrada.</td></tr>';
 $h.='</tbody></table></div>';
 if(count($rows)>50)$h.='<a href="'.$base.'&amp;'.$esc(http_build_query(['empresa'=>$empresa,'busca'=>$busca,'antes'=>$rows[49]['id'],'cursor_empresa'=>$rows[49]['empresa_id'],'_ui_filtro'=>$_GET['_ui_filtro']??''])).'">Próxima página</a>';
 if($secao==='consulta')foreach($emp as $x)if(\Fulcrum\Nucleo\Permissoes::empresa($c,$u,$o,(int)$x['id'],'cadastros.editar')&&\Fulcrum\Nucleo\Permissoes::empresa($c,$u,$o,(int)$x['id'],'financeiro.editar'))$h.='<p><a href="/vendas?configurar=1&amp;empresa='.(int)$x['id'].'">Configurações — '.$esc($x['nome']).'</a></p>';
 pagina('Vendas',$h.'</div>');return;
 }

 $h='<form method="get">'.'<input type="hidden" name="secao" value="'.$esc($secao).'">'.'<label>Empresa<select name="empresa">';
 foreach($emp as $x)$h.='<option value="'.(int)$x['id'].'"'.((int)$x['id']===$e?' selected':'').'>'.$esc($x['nome']).'</option>';
 $h.='</select></label><button>Selecionar</button></form>';if(!$modoPdv||count($ids)===1)$h='';
 $h.='<p>Empresa: '.$esc(array_column($emp,'nome','id')[$e]).'</p>';
 $form=static fn($acao)=>'<form method="post" action="/vendas"><input type="hidden" name="csrf" value="'.$esc(ProtecaoCsrf::token()).'"><input type="hidden" name="empresa" value="'.$e.'"><input type="hidden" name="venda" value="'.$v.'"><input type="hidden" name="acao" value="'.$acao.'">';
 if(isset($_SESSION['mensagem_vendas'])){$h.='<p>'.$esc($_SESSION['mensagem_vendas']).'</p>';unset($_SESSION['mensagem_vendas']);}
 $q=$db->prepare('SELECT local_id,categoria_id FROM vendas_pdv_parametros WHERE empresa_id=?');$q->execute([$e]);$padrao=$q->fetch(PDO::FETCH_ASSOC)?:[];
 $seletor=static function(string $campo,string $rotulo,string $sql,array $args,?int $padrao=null)use($db,$esc):string{
 $s=$db->prepare($sql);$s->execute($args);
 $html='<label>'.$esc($rotulo).'<select name="'.$esc($campo).'" required><option value="">Selecione</option>';
 foreach(($campo==='categoria'?\Fulcrum\Modulos\Financeiro\Servicos\CategoriasFinanceiras::opcoes($db,(int)$args[0],'RECEITA'):$s->fetchAll(PDO::FETCH_ASSOC)) as $x)$html.='<option value="'.(int)$x['id'].'"'.($padrao===(int)$x['id']?' selected':'').'>'.$esc($x['nome']).' (#'.(int)$x['id'].')</option>';
 return $html.'</select></label>';
 };
 if(!$v&&$modoPdv){
 $h.='<h3>Fulcrum PDV</h3>'.$form('criar_pdv').'<input type="hidden" name="chave" value="'.bin2hex(random_bytes(32)).'"><button>Nova venda PDV sem identificação</button></form><p><a href="/vendas?empresa='.$e.'">Consultar vendas e configurações</a></p>';
 }elseif(!$v){
 $h.='<div class="ui-cadastro"><div class="ui-acoes">'.($secao==='consulta'?'<button type="button" class="ui-acao ui-novo" data-ui-painel aria-controls="venda-nova" aria-expanded="false">+ Nova venda</button>':'').'<button type="button" class="ui-acao" data-ui-painel aria-controls="vendas-filtro" aria-expanded="false">Filtrar</button></div>';
 if($secao==='consulta'){
 $h.='<section id="venda-nova" class="ui-painel" data-ui-aberto="'.((isset($_GET['cliente_busca'])||isset($_GET['novo']))?'true':'false').'">';
 $buscaCliente=$_GET['cliente_busca']??'';if(!is_string($buscaCliente)||mb_strlen($buscaCliente)>180)throw new DomainException('Pesquisa inválida.');
 $h.='<form method="get"><input type="hidden" name="empresa" value="'.$e.'"><label>Pesquisar cliente<input name="cliente_busca" maxlength="180" value="'.$esc($buscaCliente).'"></label><button>Pesquisar</button></form>';
 $h.=$form('criar').'<input type="hidden" name="chave" value="'.bin2hex(random_bytes(32)).'">'.$seletor('cliente','Cliente','SELECT id,nome FROM pessoas WHERE empresa_id=? AND ativa=1 AND cliente=1 AND (CONVERT(nome USING utf8mb4) COLLATE utf8mb4_unicode_ci LIKE CONCAT(CHAR(37),REPLACE(REPLACE(REPLACE(CONVERT(? USING utf8mb4),CHAR(33),CHAR(33,33)),CHAR(37),CHAR(33,37)),CHAR(95),CHAR(33,95)),CHAR(37)) COLLATE utf8mb4_unicode_ci ESCAPE CHAR(33) OR ?=1) ORDER BY nome,id LIMIT 100',[$e,$buscaCliente,(int)($buscaCliente==='')]).'<button>Nova venda a prazo</button></form>';
 $h.=$form('criar_anonima').'<input type="hidden" name="chave" value="'.bin2hex(random_bytes(32)).'"><button>Nova venda sem identificação</button></form>';
 $h.=$form('criar_pdv').'<input type="hidden" name="chave" value="'.bin2hex(random_bytes(32)).'"><button>Nova venda PDV sem identificação</button></form>';
 $h.='</section>';
 if(\Fulcrum\Nucleo\Permissoes::empresa($c,$u,$o,$e,'cadastros.editar')&&\Fulcrum\Nucleo\Permissoes::empresa($c,$u,$o,$e,'financeiro.editar')){
 if(\Fulcrum\Nucleo\Permissoes::empresa($c,$u,$o,$e,'estoque.movimentar'))$h.=$form('configurar_pdv').'<fieldset><legend>Parâmetros padrão do PDV</legend>'.$seletor('local','Local de estoque','SELECT id,nome FROM estoque_locais WHERE empresa_id=? AND ativo=1 ORDER BY nome,id',[$e],isset($padrao['local_id'])?(int)$padrao['local_id']:null).$seletor('categoria','Categoria financeira',"SELECT id,nome FROM categorias_financeiras WHERE empresa_id=? AND ativa=1 AND natureza='RECEITA' AND tipo_categoria='ANALITICA' ORDER BY nome,id",[$e],isset($padrao['categoria_id'])?(int)$padrao['categoria_id']:null).'<div class="ui-acoes ui-rodape-formulario"><button class="ui-acao ui-novo">Salvar parâmetros</button></div></fieldset></form>';
 $h.=$form('configurar_consumidor').'<fieldset><legend>Referência financeira para consumidor não identificado</legend><p>Selecione um cadastro genérico próprio da empresa, nunca um cliente real.</p>'.$seletor('cliente','Cadastro genérico','SELECT id,nome FROM pessoas WHERE empresa_id=? AND ativa=1 AND cliente=1 ORDER BY nome,id LIMIT 200',[$e]).'<div class="ui-acoes ui-rodape-formulario"><button class="ui-acao ui-novo">Salvar referência</button></div></fieldset></form>';
 }
 }
 $situacoes=match($secao){'realizadas'=>['FINALIZADA'],'rascunhos'=>['RASCUNHO'],'canceladas'=>['CANCELADA'],default=>['RASCUNHO','FINALIZADA','CANCELADA']};
 $h.='<section id="vendas-filtro" class="ui-painel ui-filtros"><label>Pesquisar nesta listagem<input id="vendas-busca" type="search" data-ui-busca aria-controls="vendas-lista"></label><div class="ui-acoes ui-rodape-formulario"><button type="button" class="ui-acao" data-ui-limpar aria-controls="vendas-busca">Limpar filtros</button></div></section><div id="vendas-lista" class="ui-listagem"><table><thead><tr><th>Venda</th><th>Cliente</th><th>Situação</th><th>Ações</th></tr></thead><tbody>';
 foreach($situacoes as $situacao)foreach(Rascunhos::listar($c,$u,$o,$e,$situacao) as $x)$h.='<tr><td>'.(int)$x['id'].'</td><td>'.$esc($x['cliente']??'Sem cliente').'</td><td>'.$esc($situacao).'</td><td><a href="/vendas?empresa='.$e.'&amp;secao='.$esc($secao).'&amp;venda='.(int)$x['id'].'">Consultar</a></td></tr>';
 $h.='</tbody></table></div></div>';
 }else{
 $dados=Rascunhos::consultar($c,$u,$o,$e,$v);$descontar=\Fulcrum\Nucleo\Permissoes::empresa($c,$u,$o,$e,'vendas.descontar');$aberta=$dados['venda']['situacao']==='RASCUNHO';
 $pdv=$aberta&&$dados['venda']['origem']==='PDV';
 if($pdv)$h.='<div class="pdv-area"><section class="pdv-carrinho">';
 $h.='<p><a href="/vendas?secao='.$esc($secao==='pdv'?'consulta':$secao).'">Voltar à listagem</a></p><h3>Venda '.$v.' — '.$esc($dados['venda']['situacao']).'</h3><table><thead><tr><th>Item</th><th>Quantidade</th><th>Total</th><th>Ação</th></tr></thead><tbody>';
 foreach($dados['itens'] as $i)$h.='<tr><td>'.$esc($i['descricao']).'</td><td>'.$esc(\Fulcrum\Nucleo\Formato::numero($i['quantidade'],4)).'</td><td>'.$esc(\Fulcrum\Nucleo\Formato::moeda($i['total'])).'</td><td>'.($aberta?$form('excluir').'<input type="hidden" name="item" value="'.(int)$i['id'].'"><button>Excluir</button></form>'.$form('alterar').'<input type="hidden" name="item" value="'.(int)$i['id'].'"><label>Quantidade<input name="quantidade" type="number" min="0.0001" step="0.0001" value="'.$esc($i['quantidade']).'" required></label>'.($descontar?'<label>Desconto<input name="desconto" type="number" data-moeda-br min="0" step="0.01" value="'.$esc($i['desconto']).'" required></label>':'<input type="hidden" name="desconto" value="'.$esc($i['desconto']).'">').'<button>Atualizar</button></form>':'').'</td></tr>';
 $h.='</tbody></table><p class="pdv-total">Total: '.$esc(\Fulcrum\Nucleo\Formato::moeda($dados['total'])).'</p>';
 if($pdv)$h.='</section><section class="pdv-atendimento">';
 if($aberta){
 if($dados['venda']['origem']==='PDV'){
 $buscaCliente=$_GET['cliente_busca']??'';if(!is_string($buscaCliente)||mb_strlen($buscaCliente)>180)throw new DomainException('Pesquisa inválida.');
 $h.='<h3>Consumidor</h3><form method="get"><input type="hidden" name="empresa" value="'.$e.'"><input type="hidden" name="venda" value="'.$v.'"><label>Pesquisar cliente<input name="cliente_busca" maxlength="180" value="'.$esc($buscaCliente).'"></label><button>Pesquisar</button></form>';
 $q=$db->prepare("SELECT id,nome FROM pessoas WHERE empresa_id=? AND ativa=1 AND cliente=1 AND (CONVERT(nome USING utf8mb4) COLLATE utf8mb4_unicode_ci LIKE CONCAT(CHAR(37),REPLACE(REPLACE(REPLACE(CONVERT(? USING utf8mb4),CHAR(33),CHAR(33,33)),CHAR(37),CHAR(33,37)),CHAR(95),CHAR(33,95)),CHAR(37)) COLLATE utf8mb4_unicode_ci ESCAPE CHAR(33) OR ?='' OR id=?) ORDER BY nome,id LIMIT 100");$q->execute([$e,$buscaCliente,$buscaCliente,$dados['venda']['pessoa_id']]);
 $h.=$form('identificar_cliente').'<label>Cliente<select name="cliente"><option value="">Sem identificação</option>';
 $encontrado=false;foreach($q->fetchAll(PDO::FETCH_ASSOC) as $p){$sel=(int)$p['id']===(int)$dados['venda']['pessoa_id'];$encontrado=$encontrado||$sel;$h.='<option value="'.(int)$p['id'].'"'.($sel?' selected':'').'>'.$esc($p['nome']).'</option>';}
 if(!$encontrado&&$dados['venda']['pessoa_id']!==null)$h.='<option selected disabled>Cliente atual #'.(int)$dados['venda']['pessoa_id'].' — selecione para alterar</option>';
 $h.='</select></label><div class="ui-acoes ui-rodape-formulario"><button class="ui-acao ui-novo">Atualizar consumidor</button></div></form>';
 }
 if($dados['venda']['origem']==='PDV')$h.='<p>F2: código de barras | F4: pagamentos</p>'.(\Fulcrum\Nucleo\Permissoes::empresa($c,$u,$o,$e,'financeiro.editar')?'<p><a href="/vendas/caixas?empresa='.$e.'">Operações de caixa</a></p>':'').$form('incluir_codigo').'<label>Código de barras<input name="codigo" maxlength="180" autocomplete="off" required data-pdv-codigo></label><button>Adicionar produto</button></form>';
 $tipo=$_GET['tipo']??'PRODUTO';$termo=$_GET['busca']??'';if(!is_string($tipo)||!is_string($termo))throw new DomainException('Pesquisa inválida.');
 $h.='<form method="get"><input type="hidden" name="empresa" value="'.$e.'"><input type="hidden" name="venda" value="'.$v.'"><label>Tipo<select name="tipo"><option value="PRODUTO"'.($tipo==='PRODUTO'?' selected':'').'>Produto</option><option value="SERVICO"'.($tipo==='SERVICO'?' selected':'').'>Serviço</option></select></label><label>Pesquisa<input name="busca" maxlength="180" value="'.$esc($termo).'"></label><button>Pesquisar</button></form>';
 $h.=$form('incluir').'<input type="hidden" name="tipo" value="'.$esc($tipo).'"><label>Item<select name="item" required><option value="">Selecione</option>';
 foreach(Catalogo::pesquisar($c,$u,$o,$e,$tipo,$termo) as $i)$h.='<option value="'.(int)$i['id'].'">'.$esc($i['nome']).' — '.$esc(\Fulcrum\Nucleo\Formato::moeda($i['preco'])).'</option>';
 $h.='</select></label><label>Quantidade<input name="quantidade" type="number" min="0.0001" step="0.0001" value="1" required></label><button>Incluir</button></form>';
 if($pdv)$h.='</section><section class="pdv-pagamento">';
 if(\Fulcrum\Nucleo\Permissoes::empresa($c,$u,$o,$e,'financeiro.editar')&&\Fulcrum\Nucleo\Permissoes::empresa($c,$u,$o,$e,'estoque.movimentar')){
 if($dados['venda']['pessoa_id']!==null)$h.=$form('finalizar').''.$seletor('local','Local de estoque','SELECT id,nome FROM estoque_locais WHERE empresa_id=? AND ativo=1 ORDER BY nome,id',[$e],$pdv&&isset($padrao['local_id'])?(int)$padrao['local_id']:null).$seletor('categoria','Categoria financeira',"SELECT id,nome FROM categorias_financeiras WHERE empresa_id=? AND ativa=1 AND natureza='RECEITA' AND tipo_categoria='ANALITICA' ORDER BY nome,id",[$e],$pdv&&isset($padrao['categoria_id'])?(int)$padrao['categoria_id']:null).'<label>Emissão<input name="emissao" type="date" required value="'.date('Y-m-d').'"></label><label>Vencimento<input name="vencimento" type="date" required></label><div class="ui-acoes ui-rodape-formulario"><button class="ui-acao ui-novo">Finalizar a prazo</button></div></form>';
 $formas=FormasPagamento::listar($c,$u,$o,$e);
 if($dados['venda']['pessoa_id']===null)$formas=array_filter($formas,static fn($p)=>in_array($p['modalidade'],['DINHEIRO','PIX','TRANSFERENCIA'],true));
 if($formas){
 $selecaoCaixa='';
 if($dados['venda']['origem']==='PDV'){
 $q=$db->prepare('SELECT c.id,f.nome FROM vendas_caixas c JOIN contas_financeiras f ON f.empresa_id=c.empresa_id AND f.id=c.conta_id WHERE c.empresa_id=? AND c.operador_id=? AND c.fechado_em IS NULL ORDER BY c.id');$q->execute([$e,$u]);
 $selecaoCaixa='<label>Sessão de caixa<select name="sessao_caixa"><option value="">Automática</option>';foreach($q->fetchAll(PDO::FETCH_ASSOC) as $cx)$selecaoCaixa.='<option value="'.(int)$cx['id'].'">'.$esc($cx['nome']).' #'.(int)$cx['id'].'</option>';$selecaoCaixa.='</select></label>';
 }
 $h.=$form('finalizar_pagamentos').'<fieldset data-pagamentos-venda="'.$esc($dados['total']).'"><legend>Finalizar com pagamentos</legend>'.$selecaoCaixa.$seletor('local','Local de estoque','SELECT id,nome FROM estoque_locais WHERE empresa_id=? AND ativo=1 ORDER BY nome,id',[$e],$pdv&&isset($padrao['local_id'])?(int)$padrao['local_id']:null).$seletor('categoria','Categoria financeira',"SELECT id,nome FROM categorias_financeiras WHERE empresa_id=? AND ativa=1 AND natureza='RECEITA' AND tipo_categoria='ANALITICA' ORDER BY nome,id",[$e],$pdv&&isset($padrao['categoria_id'])?(int)$padrao['categoria_id']:null).'<label>Emissão<input name="emissao" type="date" required value="'.date('Y-m-d').'"></label><p>Preencha uma ou mais linhas. A soma deve corresponder ao total da venda. Para recebimento imediato, use a data de emissão.</p><table><thead><tr><th>Forma</th><th>Valor</th><th>Vencimento</th><th>Dinheiro entregue</th><th>Ação</th></tr></thead><tbody>';
 for($j=0;$j<10;$j++){
 $h.='<tr><td><select aria-label="Forma '.($j+1).'" name="pagamentos['.$j.'][forma_id]"><option value="">Selecione</option>';
 foreach($formas as $fp)$h.='<option data-modalidade="'.$esc($fp['modalidade']).'" value="'.(int)$fp['id'].'">'.$esc($fp['nome'].' — '.$fp['modalidade']).'</option>';
 $h.='</select></td><td><input aria-label="Valor '.($j+1).'" name="pagamentos['.$j.'][valor]" type="number" data-moeda-br min="0.01" step="0.01"></td><td><input aria-label="Vencimento '.($j+1).'" name="pagamentos['.$j.'][vencimento]" type="date"></td><td><input aria-label="Dinheiro entregue '.($j+1).'" name="pagamentos['.$j.'][valor_entregue]" type="number" data-moeda-br min="0.01" step="0.01"></td><td><button type="button" data-pagar-restante>Restante</button></td></tr>';
 }
 $h.='</tbody></table><p role="status" aria-live="polite" data-resumo-pagamentos></p><div class="ui-acoes ui-rodape-formulario"><button class="ui-acao ui-novo" data-confirmar-pagamentos>Finalizar com pagamentos</button></div></fieldset></form>';
 }
 }
 $h.=$form('cancelar').'<button>Cancelar rascunho</button></form>';
 if($pdv)$h.='</section></div>';
 }
 if($dados['venda']['situacao']==='FINALIZADA'){
 $nomeEmpresa='';foreach($emp as $x)if((int)$x['id']===$e)$nomeEmpresa=$x['nome'];
 $h.='<section id="comprovante-venda" class="comprovante-venda"><h2>'.$esc($nomeEmpresa).'</h2><h3>Comprovante comercial não fiscal</h3><p>Venda #'.$v.'</p><table><thead><tr><th>Item</th><th>Qtd.</th><th>Unitário</th><th>Desconto</th><th>Total</th></tr></thead><tbody>';
 foreach($dados['itens'] as $i)$h.='<tr><td>'.$esc($i['descricao']).'</td><td>'.$esc(\Fulcrum\Nucleo\Formato::numero($i['quantidade'],4)).'</td><td>'.$esc(\Fulcrum\Nucleo\Formato::moeda($i['preco_unitario'])).'</td><td>'.$esc(\Fulcrum\Nucleo\Formato::moeda($i['desconto'])).'</td><td>'.$esc(\Fulcrum\Nucleo\Formato::moeda($i['total'])).'</td></tr>';
 $h.='</tbody></table><p><strong>Total: '.$esc(\Fulcrum\Nucleo\Formato::moeda($dados['total'])).'</strong></p>';
 $q=$db->prepare('SELECT p.nome_forma,p.valor,p.valor_entregue,p.troco FROM vendas_pagamentos p WHERE p.empresa_id=? AND p.venda_id=? ORDER BY p.id');$q->execute([$e,$v]);
 foreach($q->fetchAll(PDO::FETCH_ASSOC) as $p)$h.='<p>'.$esc($p['nome_forma']).': '.$esc(\Fulcrum\Nucleo\Formato::moeda($p['valor'])).($p['valor_entregue']!==null?' | Entregue: '.$esc(\Fulcrum\Nucleo\Formato::moeda($p['valor_entregue'])).' | Troco: '.$esc(\Fulcrum\Nucleo\Formato::moeda($p['troco'])):'').'</p>';
 $h.='<p>Registro comercial. Não substitui documento fiscal nem comprova liquidação de parcelas.</p></section><label>Formato de impressão<select data-formato-comprovante><option value="A4">A4</option><option value="80">Térmica 80 mm</option><option value="58">Térmica 58 mm</option></select></label><button type="button" data-imprimir-venda>Imprimir comprovante</button>';
 }
 if(!$aberta){
 $s=$db->prepare('SELECT p.nome_forma,p.modalidade,p.valor,p.valor_entregue,p.troco,f.vencimento,p.baixa_id FROM vendas_pagamentos p JOIN parcelas_financeiras f ON f.empresa_id=p.empresa_id AND f.id=p.parcela_id WHERE p.empresa_id=? AND p.venda_id=? ORDER BY p.id');$s->execute([$e,$v]);$historico=$s->fetchAll(PDO::FETCH_ASSOC);
 if($historico){
 $h.='<h3>Pagamentos originais</h3><table><thead><tr><th>Forma</th><th>Valor</th><th>Entregue</th><th>Troco</th><th>Vencimento</th></tr></thead><tbody>';
 foreach($historico as $p)$h.='<tr><td>'.$esc($p['nome_forma']).'</td><td>'.$esc(\Fulcrum\Nucleo\Formato::moeda($p['valor'])).'</td><td>'.$esc(\Fulcrum\Nucleo\Formato::moeda($p['valor_entregue']??null)).'</td><td>'.$esc(\Fulcrum\Nucleo\Formato::moeda($p['troco'])).'</td><td>'.$esc(\Fulcrum\Nucleo\Formato::data($p['vencimento'])).'</td></tr>';
 $h.='</tbody></table><p>Histórico original da venda; consulte o Financeiro para a situação atual dos recebimentos.</p>';
 }
 }
 if($dados['venda']['situacao']==='FINALIZADA'&&\Fulcrum\Nucleo\Permissoes::empresa($c,$u,$o,$e,'financeiro.editar')&&\Fulcrum\Nucleo\Permissoes::empresa($c,$u,$o,$e,'estoque.movimentar')){
 $h.=$form('cancelar_finalizada').'<fieldset><legend>Cancelar venda finalizada</legend><p>O estoque será recomposto e o título financeiro cancelado. Recebimentos originais da venda exigem confirmação de devolução; baixas avulsas exigem tratamento específico.</p><label><input type="checkbox" name="devolucao" value="1"> Confirmo que os recebimentos originais foram devolvidos ao cliente</label><label>Data da devolução<input type="date" name="data_estorno" value="'.date('Y-m-d').'"></label><label>Motivo<textarea name="motivo" maxlength="200" required></textarea></label><label><input type="checkbox" name="confirmar" value="1" required> Confirmo o cancelamento desta venda</label><button>Confirmar cancelamento</button></fieldset></form>';
 }
 }
 pagina($modoPdv?'Fulcrum PDV':'Vendas',$h);
 }catch(DomainException $x){http_response_code(400);pagina('Vendas','<p>'.htmlspecialchars($x->getMessage(),ENT_QUOTES,'UTF-8').'</p>');}
 catch(Throwable $x){error_log('Fulcrum vendas GET: '.get_class($x).' em '.basename($x->getFile()).':'.$x->getLine());http_response_code(503);pagina('Vendas','<p>Consulta indisponível.</p>');}
});
$r->adicionar('POST','/vendas',static function():void{
 if(!Autenticacao::autenticado())ir('/login');
 if(Ambiente::obter('VENDAS_HABILITADAS','false')!=='true'){http_response_code(404);return;}
 if(!ProtecaoCsrf::validar(is_string($_POST['csrf']??null)?$_POST['csrf']:null)){http_response_code(403);return;}
 $int=static function($k){$v=filter_var($_POST[$k]??null,FILTER_VALIDATE_INT);if(!$v||$v<1)throw new DomainException('Identificador inválido.');return $v;};
 $str=static function($k){$v=$_POST[$k]??null;if(!is_string($v))throw new DomainException('Campo inválido.');return $v;};
 $e=0;$v=0;
 try{
 $e=$int('empresa');$c=BancoDados::central();$u=(int)$_SESSION['usuario_id'];$o=(int)($_SESSION['organizacao_id']??0);$acao=$str('acao');
 if($acao==='criar')$v=Rascunhos::criar($c,$u,$o,$e,$int('cliente'),'ERP',$str('chave'));
 elseif($acao==='criar_anonima')$v=Rascunhos::criar($c,$u,$o,$e,null,'ERP',$str('chave'));
 elseif($acao==='criar_pdv')$v=Rascunhos::criar($c,$u,$o,$e,null,'PDV',$str('chave'));
 elseif($acao==='configurar_pdv')Configuracoes::pdv($c,$u,$o,$e,$int('local'),$int('categoria'));
 elseif($acao==='configurar_consumidor')Configuracoes::consumidor($c,$u,$o,$e,$int('cliente'));
 else{$v=$int('venda');switch($acao){
 case 'identificar_cliente':Rascunhos::identificarCliente($c,$u,$o,$e,$v,$str('cliente')===''?null:$int('cliente'));break;
 case 'incluir_codigo':$dados=Rascunhos::consultar($c,$u,$o,$e,$v);if($dados['venda']['origem']!=='PDV')throw new DomainException('Operação exclusiva do PDV.');Rascunhos::incluir($c,$u,$o,$e,$v,'PRODUTO',Catalogo::porCodigo($c,$u,$o,$e,$str('codigo')),'1');break;
 case 'incluir':Rascunhos::incluir($c,$u,$o,$e,$v,$str('tipo'),$int('item'),$str('quantidade'));break;
 case 'alterar':Rascunhos::alterar($c,$u,$o,$e,$v,$int('item'),$str('quantidade'),$str('desconto'));break;
 case 'excluir':Rascunhos::excluir($c,$u,$o,$e,$v,$int('item'));break;
 case 'cancelar':Rascunhos::cancelar($c,$u,$o,$e,$v);break;
 case 'cancelar_finalizada':if($str('confirmar')!=='1')throw new DomainException('Confirmação obrigatória.');Cancelamento::executar($c,$u,$o,$e,$v,$str('motivo'),($_POST['devolucao']??null)==='1'?$str('data_estorno'):null);break;
 case 'finalizar_pagamentos':
 $linhas=$_POST['pagamentos']??null;if(!is_array($linhas)||count($linhas)>10)throw new DomainException('Pagamentos inválidos.');
 $pg=[];foreach($linhas as $p){
 if(!is_array($p)||!is_string($p['forma_id']??null)||!is_string($p['valor']??null)||!is_string($p['vencimento']??null))throw new DomainException('Pagamento inválido.');
 if(!is_string($p['valor_entregue']??''))throw new DomainException('Valor entregue inválido.');
 if($p['forma_id']===''&&$p['valor']===''&&$p['vencimento']===''&&($p['valor_entregue']??'')==='')continue;
 $id=filter_var($p['forma_id'],FILTER_VALIDATE_INT);if(!$id||$id<1)throw new DomainException('Forma inválida.');
 $pg[]=['forma_id'=>$id,'valor'=>$p['valor'],'vencimento'=>$p['vencimento'],'valor_entregue'=>$p['valor_entregue']??null];
 }
 Finalizacao::comPagamentos($c,$u,$o,$e,$v,$int('local'),$int('categoria'),$str('emissao'),$pg,($_POST['sessao_caixa']??'')===''?null:$int('sessao_caixa'));break;
 case 'finalizar':Finalizacao::aPrazo($c,$u,$o,$e,$v,$int('local'),$int('categoria'),$str('emissao'),$str('vencimento'));break;
 default:throw new DomainException('Operação inválida.');
 }}
 $_SESSION['mensagem_vendas']='Operação realizada.';
 }catch(DomainException $x){$_SESSION['mensagem_vendas']=$x->getMessage();}
 catch(Throwable $x){$_SESSION['mensagem_vendas']='Não foi possível concluir a operação.';}
 ir('/vendas'.($e?'?empresa='.$e.($v?'&venda='.$v:''):''));
});
