<?php
declare(strict_types=1);
use Fulcrum\Nucleo\Autenticacao;
use Fulcrum\Nucleo\BancoDados;
use Fulcrum\Nucleo\Ambiente;
use Fulcrum\Modulos\Financeiro\Servicos\CadastrosBasicos;
use Fulcrum\Modulos\Estoque\Servicos\Consultas;
use Fulcrum\Modulos\Estoque\Servicos\Auxiliares;
use Fulcrum\Modulos\Estoque\Servicos\Produtos;
use Fulcrum\Modulos\Estoque\Servicos\TabelasPrecos;
use Fulcrum\Modulos\Estoque\Servicos\Servicos;
$r->adicionar('GET','/estoque/consulta',static function():void{
 if(!Autenticacao::autenticado())ir('/login');
 if(Ambiente::obter('ESTOQUE_HABILITADO','false')!=='true'){http_response_code(404);return;}
 try{
 $c=BancoDados::central();$u=(int)$_SESSION['usuario_id'];$o=(int)($_SESSION['organizacao_id']??0);
 [, $emp]=CadastrosBasicos::contexto($c,$u,$o,'estoque.consultar');
 if(!$emp){http_response_code(403);return;}
 $e=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
 $sec=$_GET['secao']??'posicao';$titulos=['posicao'=>'Posição de estoque','produtos'=>'Produtos','servicos'=>'Serviços','grupos_servicos'=>'Grupos de serviços','grupos'=>'Grupos de produtos','unidades'=>'Unidades de medida','locais'=>'Locais de estoque','tabelas_precos'=>'Tabelas de preços'];
 $titulosOperacoes=['ajustes'=>'Ajustes de estoque','inventarios'=>'Inventários','movimentacoes'=>'Movimentações','transferencias'=>'Transferências'];
 $tela=$sec;
 if(is_string($sec)&&isset($titulosOperacoes[$sec]))$sec='posicao';
 if(!is_string($sec)||!isset($titulos[$sec]))throw new DomainException('Seção inválida.');
 $id=filter_var((($_GET['empresa']??'todas')==='todas'?$emp[0]['id']:$_GET['empresa']),FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
 $apos=filter_var($_GET['apos']??0,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
 $busca=$_GET['busca']??'';
 if(!is_string($busca)||mb_strlen($busca)>180)throw new DomainException('Busca inválida.');
 $filtro=$_GET['filtro']??'';
 $filtros=[''=>'Todos','negativo'=>'Negativo','reposicao'=>'Abaixo do mínimo','excesso'=>'Acima do máximo','zerado'=>'Zerado'];
 if(!$id||$apos===false||!is_string($filtro)||!isset($filtros[$filtro])||!in_array($id,array_map('intval',array_column($emp,'id')),true))throw new DomainException('Consulta inválida.');
 // Consulta consolidada, com cursor composto para produtos compartilhados entre empresas.
 if(in_array($tela,['posicao','produtos','servicos','grupos_servicos','locais','tabelas_precos'],true)&&!array_intersect(['editar','historico','fornecedores','valores','novo','editar_fornecedor','produto'],array_keys($_GET))){
 $empresaFiltro=$_GET['empresa']??'todas';$nomes=array_column($emp,'nome','id');$ids=array_map('intval',array_keys($nomes));
 if($empresaFiltro!=='todas'&&!in_array(filter_var($empresaFiltro,FILTER_VALIDATE_INT),$ids,true))throw new DomainException('Empresa inválida.');
 $cursorEmpresa=filter_var($_GET['cursor_empresa']??0,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
 if($cursorEmpresa===false)throw new DomainException('Cursor inválido.');
 $rows=[];
 foreach($ids as $eid){
 if($empresaFiltro!=='todas'&&(int)$empresaFiltro!==$eid)continue;
 $inicio=max(0,$apos-1);
 $ls=match($sec){'posicao'=>Consultas::posicao($c,$u,$o,$eid,$filtro,$inicio),'produtos'=>Produtos::listar($c,$u,$o,$eid,$inicio,$busca),'servicos'=>Servicos::listar($c,$u,$o,$eid,$inicio,false,$busca),'grupos_servicos'=>Servicos::grupos($c,$u,$o,$eid,$inicio,$busca),'tabelas_precos'=>TabelasPrecos::listar($c,$u,$o,$eid,$inicio,$busca),default=>Auxiliares::listar($c,$u,$o,$eid,$sec,$inicio,$busca)};
 foreach($ls as $l){if((int)$l['id']<$apos||((int)$l['id']===$apos&&$eid<=$cursorEmpresa))continue;$l['empresa_id']=$eid;$rows[]=$l;}
 }
 usort($rows,static fn($a,$b)=>[(int)$a['id'],(int)$a['empresa_id']]<=>[(int)$b['id'],(int)$b['empresa_id']]);
 $cols=match($sec){'posicao'=>['nome'=>'Produto','saldo'=>'Saldo','estoque_minimo'=>'Mínimo','estoque_maximo'=>'Máximo'],'produtos'=>['nome'=>'Produto','preco_varejo'=>'Preço (R$)'],'servicos'=>['codigo_interno'=>'Código interno','nome'=>'Serviço','unidade_cobranca'=>'Unidade','preco'=>'Preço (R$)','comercializavel_pdv'=>'PDV'],default=>['nome'=>'Nome']};
 $base='/estoque/consulta?secao='.$sec;
 $empEd=[];try{[, $empEd]=CadastrosBasicos::contexto($c,$u,$o,'estoque.editar');}catch(DomainException $ex){}
 $empEd=array_values(array_filter($empEd,static fn($x)=>in_array((int)$x['id'],$ids,true)));
 if($sec==='produtos'&&!\Fulcrum\Nucleo\Permissoes::organizacao($c,$u,$o))$empEd=[];
 $novo='';
 if($sec!=='posicao'&&$empEd){
 if(count($empEd)===1)$novo='<a class="ui-acao ui-novo" href="'.$base.'&amp;empresa='.(int)$empEd[0]['id'].'&amp;novo=1">+ Novo registro</a>';
 else $novo='<button type="button" class="ui-acao ui-novo" data-ui-painel aria-controls="estoque-escolher-empresa" aria-expanded="false">+ Novo registro</button>';
 }

 $h='<div class="ui-cadastro"><div class="ui-acoes">'.$novo.'<button type="button" class="ui-acao" data-ui-painel aria-controls="estoque-filtros" aria-expanded="false">Filtrar</button></div><section id="estoque-filtros" class="ui-painel ui-filtros"><form method="get"><input type="hidden" name="secao" value="'.$sec.'">';
 if(count($ids)>1){$h.='<label>Empresa<select name="empresa"><option value="todas">Todas as autorizadas</option>';foreach($nomes as $eid=>$nome)$h.='<option value="'.(int)$eid.'"'.((string)$eid===(string)$empresaFiltro?' selected':'').'>'.$e($nome).'</option>';$h.='</select></label>';}
 if(in_array($sec,['produtos','locais','servicos','grupos_servicos','tabelas_precos'],true))$h.='<label>Pesquisar<input name="busca" maxlength="180" value="'.$e($busca).'"></label>';
 if($sec==='posicao'){$h.='<label>Situação<select name="filtro">';foreach($filtros as $k=>$v)$h.='<option value="'.$e($k).'"'.($k===$filtro?' selected':'').'>'.$e($v).'</option>';$h.='</select></label>';}
 $h.='<div class="ui-acoes ui-rodape-formulario"><a class="ui-acao" href="'.$base.'">Limpar filtros</a><button class="ui-acao">Aplicar filtros</button></div></form></section>';
 if($sec!=='posicao'&&count($empEd)>1){$h.='<section id="estoque-escolher-empresa" class="ui-painel" data-ui-aberto="false"><form method="get"><input type="hidden" name="secao" value="'.$sec.'"><input type="hidden" name="novo" value="1"><label>Empresa responsável<select name="empresa" required><option value="">Selecione</option>';foreach($empEd as $x)$h.='<option value="'.(int)$x['id'].'">'.$e($x['nome']).'</option>';$h.='</select></label><button>Continuar</button></form></section>';}
 $h.='<div class="tabela-rolagem ui-listagem"><table><thead><tr><th>Código</th>';
 foreach($cols as $v)$h.='<th>'.$e($v).'</th>';
 $h.='<th>Empresa</th><th>Situação</th><th>Ações</th></tr></thead><tbody>';
 $pagina=array_slice($rows,0,50);
 foreach($pagina as $l){$eid=(int)$l['empresa_id'];$h.='<tr><td>'.(int)$l['id'].'</td>';foreach($cols as $k=>$v)$h.='<td>'.$e($k==='comercializavel_pdv'?(!empty($l[$k])?'Sim':'Não'):($l[$k]??'—')).'</td>';$h.='<td>'.$e($nomes[$eid]).'</td><td>'.($l['ativo']?'Ativo':'Inativo').'</td><td>'.($sec!=='posicao'&&in_array($eid,array_map('intval',array_column($empEd,'id')),true)?'<a class="acao-icone" data-icone="editar" title="Editar" aria-label="Editar" href="'.$base.'&amp;empresa='.$eid.'&amp;editar='.(int)$l['id'].'">Editar</a>':'<a href="'.$base.'&amp;empresa='.$eid.'&amp;'.($sec==='posicao'?'historico':'editar').'='.(int)$l['id'].'">Detalhes</a>').'</td></tr>';}
 if(!$pagina)$h.='<tr><td colspan="'.(count($cols)+4).'">Nenhum registro encontrado.</td></tr>';
 $h.='</tbody></table></div><p class="ui-listagem-info">'.count($pagina).' registros nesta página.</p>';
 if(count($rows)>50){$ultimo=end($pagina);$h.='<a href="'.$base.'&amp;'.$e(http_build_query(['empresa'=>$empresaFiltro,'apos'=>$ultimo['id'],'cursor_empresa'=>$ultimo['empresa_id'],'busca'=>$busca,'filtro'=>$filtro,'_ui_filtro'=>$_GET['_ui_filtro']??''])).'">Próxima página</a>';}
 if($sec==='posicao')foreach($emp as $x)if(\Fulcrum\Nucleo\Permissoes::empresa($c,$u,$o,(int)$x['id'],'estoque.movimentar')||\Fulcrum\Nucleo\Permissoes::empresa($c,$u,$o,(int)$x['id'],'estoque.configurar'))$h.='<p><a href="'.$base.'&amp;empresa='.(int)$x['id'].'&amp;novo=1">Operações — '.$e($x['nome']).'</a></p>';
 pagina($titulos[$sec],$h.'</div>');return;
 }
 if(count($emp)>1&&!in_array($sec,['grupos','unidades'],true)&&(!isset($_GET['empresa'])||$_GET['empresa']==='todas')){
 if(array_intersect(['editar','historico','fornecedores','valores','novo','editar_fornecedor','produto'],array_keys($_GET)))throw new DomainException('Informe a empresa responsável pelo registro.');
 $permitidas=[];try{[, $permitidas]=CadastrosBasicos::contexto($c,$u,$o,'estoque.movimentar');}catch(DomainException $ex){}
 $permitidas=array_intersect(array_map('intval',array_column($emp,'id')),array_map('intval',array_column($permitidas,'id')));
 if(!$permitidas)throw new DomainException('Sem empresa autorizada para movimentação.');
 $h='<div class="ui-cadastro"><section class="ui-painel" data-ui-aberto="true"><form method="get"><input type="hidden" name="secao" value="'.$e($tela).'"><label>Empresa responsável<select name="empresa" required><option value="">Selecione</option>';
 foreach($emp as $x)if(in_array((int)$x['id'],$permitidas,true))$h.='<option value="'.(int)$x['id'].'">'.$e($x['nome']).'</option>';
 pagina($titulosOperacoes[$tela]??$titulos[$sec],$h.'</select></label><button>Continuar</button></form></section></div>');return;
 }
 $h='<div class="ui-cadastro"><form method="get"><input type="hidden" name="secao" value="'.$e($tela).'"><label>Empresa<select name="empresa">';
 foreach($emp as $x)$h.='<option value="'.(int)$x['id'].'"'.($id===(int)$x['id']?' selected':'').'>'.$e($x['nome']).'</option>';
 $h.='</select></label><button>Consultar</button></form>'; if(count($emp)===1||in_array($sec,['grupos','unidades'],true))$h='<div class="ui-cadastro">'; $h.='<!--ui-acoes-estoque-->';
 $acoesEstoque=''; $novoEstoque='';
 if(in_array($tela,['posicao','produtos','grupos','unidades','locais','servicos','grupos_servicos','tabelas_precos'],true)){
 $acoesEstoque='<button type="button" class="ui-acao" data-ui-painel aria-controls="estoque-filtros" aria-expanded="false">Filtrar</button>';
 $h.='<section id="estoque-filtros" class="ui-painel ui-filtros" data-ui-aberto="'.($busca!==''||$filtro!==''?'true':'false').'"><h3>Filtros de consulta</h3><form method="get"><input type="hidden" name="secao" value="'.$e($sec).'"><input type="hidden" name="empresa" value="'.$id.'">';
 if($sec==='posicao'){$h.='<label>Filtro<select name="filtro">';foreach($filtros as $k=>$v)$h.='<option value="'.$e($k).'"'.($k===$filtro?' selected':'').'>'.$e($v).'</option>';$h.='</select></label>';}
 if(in_array($sec,['grupos','unidades','locais','servicos','grupos_servicos','tabelas_precos'],true))$h.='<label>Pesquisar<input name="busca" maxlength="180" value="'.$e($busca).'"></label>';
 if($sec==='produtos')$h.='<label>Pesquisar produto<input name="busca" maxlength="180" placeholder="Nome, referência ou código de barras" value="'.$e($busca).'"></label>';
 $h.='<div class="ui-acoes ui-rodape-formulario"><a class="ui-acao" href="/estoque/consulta?secao='.$e($sec).'&amp;empresa='.$id.'">Limpar filtros</a><button class="ui-acao">Consultar</button></div></form></section>';
 }
 if($sec==='posicao'&&isset($_SESSION['estoque_resultado'])){$h.='<p role="status">'.$e($_SESSION['estoque_resultado']).'</p>';unset($_SESSION['estoque_resultado']);}
 $linhas=match($sec){'posicao'=>Consultas::posicao($c,$u,$o,$id,$filtro,$apos),'produtos'=>Produtos::listar($c,$u,$o,$id,$apos,$busca),'servicos'=>Servicos::listar($c,$u,$o,$id,$apos,false,$busca),'grupos_servicos'=>Servicos::grupos($c,$u,$o,$id,$apos,$busca),'tabelas_precos'=>TabelasPrecos::listar($c,$u,$o,$id,$apos,$busca),default=>Auxiliares::listar($c,$u,$o,$id,$sec,$apos,$busca)};
 $campos=match($sec){'tabelas_precos','grupos','locais'=>['id'=>'Código','nome'=>'Nome','ativo'=>'Ativo'],'unidades'=>['id'=>'Código','nome'=>'Nome','sigla'=>'Sigla','ativo'=>'Ativo'],'posicao'=>['id'=>'Código','nome'=>'Produto','saldo'=>'Saldo','estoque_minimo'=>'Mínimo','estoque_maximo'=>'Máximo','ativo'=>'Ativo'],'produtos'=>['id'=>'Código','nome'=>'Produto','preco_varejo'=>'Preço (R$)','ativo'=>'Ativo'],'grupos_servicos'=>['id'=>'Código','nome'=>'Grupo','ativo'=>'Ativo'],'servicos'=>['id'=>'ID','codigo_interno'=>'Código interno','nome'=>'Serviço','unidade_cobranca'=>'Unidade','preco'=>'Preço (R$)','ativo'=>'Ativo','comercializavel_pdv'=>'PDV']};
 $editar=false;
 if($sec==='posicao'){
 $ph=filter_var($_GET['historico']??0,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
 $antes=filter_var($_GET['antes']??0,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
 $aposLocal=filter_var($_GET['apos_local']??0,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
 if($ph===false||$antes===false||$aposLocal===false)throw new DomainException('Filtro inválido.');
 $h.='<form method="get"><input type="hidden" name="secao" value="posicao"><input type="hidden" name="empresa" value="'.$id.'"><label>Código do produto<input type="number" name="historico" min="1" required value="'.$e($ph?:'').'"></label><button>Consultar histórico e locais</button></form>';
 if($ph){
 $ps=Produtos::listar($c,$u,$o,$id,$ph-1);
 if(!$ps||(int)$ps[0]['id']!==$ph)throw new DomainException('Produto indisponível.');
 $h.='<section class="painel"><h3>Saldos por local — '.$e($ps[0]['nome']).'</h3><table><thead><tr><th>Código</th><th>Local</th><th>Saldo</th><th>Ativo</th></tr></thead><tbody>';
 $ls=Consultas::locais($c,$u,$o,$id,$ph,$aposLocal);
 foreach($ls as $a)$h.='<tr><td>'.(int)$a['id'].'</td><td>'.$e($a['nome']).'</td><td>'.$e(\Fulcrum\Nucleo\Formato::numero($a['saldo'],4)).'</td><td>'.($a['ativo']?'Sim':'Não').'</td></tr>';
 $h.='</tbody></table>';
 if(count($ls)===200)$h.='<a href="/estoque/consulta?secao=posicao&amp;empresa='.$id.'&amp;historico='.$ph.'&amp;antes='.$antes.'&amp;apos_local='.(int)end($ls)['id'].'">Próximos locais</a>';
 $h.='<h3>Histórico de movimentações</h3><div class="tabela-rolagem"><table><thead><tr>';
 $cols=['id'=>'Código','local_nome'=>'Local','tipo'=>'Tipo','quantidade'=>'Quantidade','motivo'=>'Motivo','criado_em'=>'Data e hora','usuario_id'=>'Usuário','transferencia_id'=>'Transferência','original_id'=>'Original','compensacao_id'=>'Estorno'];
 foreach($cols as $rotulo)$h.='<th>'.$e($rotulo).'</th>';
 $h.='</tr></thead><tbody>';
 $ms=Consultas::historico($c,$u,$o,$id,$ph,$antes);
 foreach($ms as $m){$h.='<tr>';foreach($cols as $k=>$rotulo)$h.='<td>'.$e($m[$k]??'—').'</td>';$h.='</tr>';}
 $h.='</tbody></table></div>';
 if(!$ms)$h.='<p>Nenhuma movimentação encontrada.</p>';
 if(count($ms)===200)$h.='<a href="/estoque/consulta?secao=posicao&amp;empresa='.$id.'&amp;historico='.$ph.'&amp;apos_local='.$aposLocal.'&amp;antes='.(int)end($ms)['id'].'">Movimentações anteriores</a>';
 $h.='</section>';
 }
 $dbConf=null;$empConf=[];
 try{[$dbConf,$empConf]=CadastrosBasicos::contexto($c,$u,$o,'estoque.configurar');}catch(DomainException $x){}
 if(in_array($id,array_map('intval',array_column($empConf,'id')),true)){
 $neg=\Fulcrum\Modulos\Estoque\Servicos\Configuracoes::permiteNegativo($dbConf,$id);
 $h.='<section class="painel"><h3>Política de saldo negativo</h3><form method="post" action="/estoque/configuracao"><input type="hidden" name="csrf" value="'.$e(\Fulcrum\Nucleo\ProtecaoCsrf::token()).'"><input type="hidden" name="empresa" value="'.$id.'"><label>Permitir saldo negativo<select name="permitir"><option value="0"'.(!$neg?' selected':'').'>Não</option><option value="1"'.($neg?' selected':'').'>Sim</option></select></label><div class="ui-acoes ui-rodape-formulario"><button class="ui-acao ui-novo">Salvar política</button></div></form></section>';
 }
 }
 if($sec==='posicao'){
 $movEmp=[];
 try{[, $movEmp]=CadastrosBasicos::contexto($c,$u,$o,'estoque.movimentar');}catch(DomainException $x){}
 if(in_array($id,array_map('intval',array_column($movEmp,'id')),true)){
 $csrf=$e(\Fulcrum\Nucleo\ProtecaoCsrf::token());
 $inicio=static fn()=>'<form method="post" action="/estoque/movimentos"><input type="hidden" name="operacao" value="'.bin2hex(random_bytes(32)).'"><input type="hidden" name="csrf" value="'.$csrf.'"><input type="hidden" name="empresa" value="'.$id.'">';
 $produto='<label>Produto<input type="number" name="produto" min="1" required list="estoque-produtos" value="'.$e($ph?:'').'"></label>';
 $h.='<datalist id="estoque-produtos">';
 foreach(Produtos::listar($c,$u,$o,$id) as $a)if($a['ativo']&&$a['movimenta_estoque'])$h.='<option value="'.(int)$a['id'].'" label="'.$e($a['nome']).'"></option>';
 $h.='</datalist>';
 $local='<label>Local de estoque<input type="number" name="local" min="1" required list="estoque-locais"></label>';
 $h.='<datalist id="estoque-locais">';
 foreach(Auxiliares::listar($c,$u,$o,$id,'locais') as $a)if($a['ativo'])$h.='<option value="'.(int)$a['id'].'" label="'.$e($a['nome']).'"></option>';
 $h.='</datalist>';
 $q='<label>Quantidade<input type="number" name="quantidade" min="0.0001" step="0.0001" required></label>';
 $fim='<label>Motivo<input name="motivo" required maxlength="250"></label><div class="ui-acoes ui-rodape-formulario"><button class="ui-acao ui-novo">Confirmar operação</button></div></form>';
 if(in_array($tela,['ajustes','movimentacoes'],true))$h.='<section class="painel"><h3>'.($tela==='ajustes'?'Ajuste de estoque':'Entrada ou saída').'</h3>'.$inicio().'<input type="hidden" name="acao" value="registrar">'.$produto.$local.'<label>Tipo<select name="tipo">'.($tela==='ajustes'?'<option value="AJUSTE_ENTRADA">Ajuste de entrada</option><option value="AJUSTE_SAIDA">Ajuste de saída</option>':'<option value="ENTRADA">Entrada</option><option value="SAIDA">Saída</option>').'</select></label>'.$q.$fim.'</section>';
 $dest='<label>Empresa de destino<select name="empresa_destino">';
 foreach($movEmp as $a)$dest.='<option value="'.(int)$a['id'].'"'.((int)$a['id']===$id?' selected':'').'>'.$e($a['nome']).'</option>';
 $dest.='</select></label>';
 if($tela==='transferencias')$h.='<section class="painel"><h3>Transferência</h3>'.$inicio().'<input type="hidden" name="acao" value="transferir">'.$produto.$local.$dest.'<label>Código do local de destino<input type="number" name="destino" min="1" required></label>'.$q.$fim.'</section>';
 if($tela==='movimentacoes')$h.='<section class="painel"><h3>Estorno individual</h3>'.$inicio().'<input type="hidden" name="acao" value="estornar"><label>Código do movimento original<input type="number" name="original" min="1" required></label>'.$fim.'</section>';
 if($tela==='transferencias')$h.='<section class="painel"><h3>Estorno de transferência</h3>'.$inicio().'<input type="hidden" name="acao" value="estornar_transferencia"><label>Código da transferência<input type="number" name="original" min="1" required></label>'.$dest.$fim.'</section>';
 if($tela==='inventarios')$h.='<section class="painel"><h3>Inventário individual</h3>'.$inicio().'<input type="hidden" name="acao" value="inventariar">'.$produto.$local.'<label>Saldo esperado<input type="number" name="esperado" step="0.0001" required></label><label>Quantidade contada<input type="number" name="contado" min="0" step="0.0001" required></label>'.$fim.'</section>';
 if($tela==='inventarios')$h.='<section class="painel"><h3>Inventário em lote</h3>'.$inicio().'<input type="hidden" name="acao" value="inventariar_lote"><p>Até 200 itens. Uma linha por produto e local: produto;local;saldo esperado;quantidade contada. Use ponto decimal.</p><label>Itens<textarea name="itens" required maxlength="30000" rows="8" placeholder="12;3;10.0000;9.0000"></textarea></label>'.$fim.'</section>';
 }
 }
 if($sec==='tabelas_precos'){
 [, $edT]=CadastrosBasicos::contexto($c,$u,$o,'estoque.editar');
 $editar=in_array($id,array_map('intval',array_column($edT,'id')),true);
 $codigo=filter_var($_GET['editar']??0,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
 $produto=filter_var($_GET['produto']??0,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
 if($codigo===false||$produto===false)throw new DomainException('Código inválido.');
 $v=['nome'=>'','ativo'=>1];
 if($codigo){$ls=TabelasPrecos::listar($c,$u,$o,$id,$codigo-1);if(!$ls||(int)$ls[0]['id']!==$codigo)throw new DomainException('Tabela inexistente.');$v=$ls[0];}
 $csrf=$e(\Fulcrum\Nucleo\ProtecaoCsrf::token());
 if($editar){
 $novoEstoque='<button type="button" class="ui-acao ui-novo" data-ui-painel aria-controls="estoque-novo" aria-expanded="false">+ Novo registro</button>';
 $h.='<section id="estoque-novo" class="ui-painel" data-ui-aberto="'.($codigo||isset($_GET['novo'])?'true':'false').'"><h3>'.($codigo?'Editar tabela':'Nova tabela').'</h3><form method="post" action="/estoque/tabelas-precos"><input type="hidden" name="csrf" value="'.$csrf.'"><input type="hidden" name="empresa" value="'.$id.'"><input type="hidden" name="id" value="'.$codigo.'"><input type="hidden" name="acao" value="salvar"><label>Nome<input name="nome" required maxlength="150" value="'.$e($v['nome']).'"></label><label>Ativo<select name="ativo"><option value="1"'.($v['ativo']?' selected':'').'>Sim</option><option value="0"'.(!$v['ativo']?' selected':'').'>Não</option></select></label><div class="ui-acoes ui-rodape-formulario"><button class="ui-acao ui-novo">Salvar tabela</button></div></form><a href="/estoque/consulta?secao=tabelas_precos&amp;empresa='.$id.'">Nova tabela / cancelar</a></section>';
 }
 $h.='<section class="painel"><h3>Consultar preço efetivo</h3><form method="get"><input type="hidden" name="secao" value="tabelas_precos"><input type="hidden" name="empresa" value="'.$id.'"><label>Código da tabela (0 = varejo)<input type="number" name="editar" min="0" required value="'.$codigo.'"></label><label>Código do produto<input type="number" name="produto" min="1" required value="'.$e($produto?:'').'"></label><button>Consultar</button></form>';
 if($produto){$preco=TabelasPrecos::consultar($c,$u,$o,$id,$produto,$codigo?:null);$h.='<p>Preço efetivo: R$ '.$e($preco).'</p>';}
 if($editar&&$codigo&&$v['ativo']){
 $h.='<h3>Definir preço específico</h3><form method="post" action="/estoque/tabelas-precos"><input type="hidden" name="csrf" value="'.$csrf.'"><input type="hidden" name="empresa" value="'.$id.'"><input type="hidden" name="id" value="'.$codigo.'"><input type="hidden" name="acao" value="definir"><label>Código do produto<input type="number" name="produto" min="1" required value="'.$e($produto?:'').'"></label><label>Preço específico (R$)<input type="number" name="preco" min="0" step="0.01" required></label><button>Definir preço</button><button name="remover" value="1" formnovalidate>Remover preço específico</button></form><p>Sem preço específico, utiliza-se o preço de varejo.</p>';
 }
 $h.='</section>';
 }
 if($sec==='produtos'){
 $pf=filter_var($_GET['fornecedores']??0,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
 $af=filter_var($_GET['apos_fornecedor']??0,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
 if($pf===false||$af===false)throw new DomainException('Código inválido.');
 $h.='<form method="get"><input type="hidden" name="secao" value="produtos"><input type="hidden" name="empresa" value="'.$id.'"><label>Código do produto<input type="number" name="fornecedores" min="1" required></label><button>Consultar fornecedores</button></form>';
 if($pf){
 $ps=Produtos::listar($c,$u,$o,$id,$pf-1);
 if(!$ps||(int)$ps[0]['id']!==$pf)throw new DomainException('Produto indisponível.');
 [, $edF]=CadastrosBasicos::contexto($c,$u,$o,'estoque.editar');
 $podeF=in_array($id,array_map('intval',array_column($edF,'id')),true);
 $fs=\Fulcrum\Modulos\Estoque\Servicos\Fornecedores::listar($c,$u,$o,$id,$pf,$af);
 $h.='<section class="painel"><h3>Fornecedores — '.$e($ps[0]['nome']).'</h3><table><thead><tr><th>Código</th><th>Nome</th><th>Referência</th><th>Último custo</th><th>Prazo (dias)</th><th>Ativo</th></tr></thead><tbody>';
 foreach($fs as $a)$h.='<tr><td>'.(int)$a['pessoa_id'].'</td><td>'.$e($a['nome']).'</td><td>'.$e($a['referencia']).'</td><td>'.$e($a['ultimo_custo']).'</td><td>'.$e($a['prazo_dias']).'</td><td>'.($a['ativo']?'Sim':'Não').'</td></tr>';
 $h.='</tbody></table>';
 if(!$fs)$h.='<p>Nenhum fornecedor encontrado.</p>';
 if(count($fs)===200)$h.='<a href="/estoque/consulta?secao=produtos&amp;empresa='.$id.'&amp;fornecedores='.$pf.'&amp;apos_fornecedor='.(int)end($fs)['pessoa_id'].'">Próxima página de fornecedores</a>';
 if($podeF){
 $ef=filter_var($_GET['editar_fornecedor']??0,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
 if($ef===false)throw new DomainException('Fornecedor inválido.');
 $vf=['pessoa_id'=>'','referencia'=>'','ultimo_custo'=>'','prazo_dias'=>'','ativo'=>1];
 if($ef){$lf=\Fulcrum\Modulos\Estoque\Servicos\Fornecedores::listar($c,$u,$o,$id,$pf,$ef-1);if(!$lf||(int)$lf[0]['pessoa_id']!==$ef)throw new DomainException('Vínculo inexistente.');$vf=$lf[0];}
 foreach($fs as $a)$h.='<p><a href="/estoque/consulta?secao=produtos&amp;empresa='.$id.'&amp;fornecedores='.$pf.'&amp;editar_fornecedor='.(int)$a['pessoa_id'].'">Editar '.$e($a['nome']).'</a></p>';
 $h.='<form method="post" action="/estoque/fornecedores"><input type="hidden" name="csrf" value="'.$e(\Fulcrum\Nucleo\ProtecaoCsrf::token()).'"><input type="hidden" name="empresa" value="'.$id.'"><input type="hidden" name="produto" value="'.$pf.'"><label>Código da pessoa fornecedora<input type="number" name="pessoa" min="1" required value="'.$e($vf['pessoa_id']).'"'.($ef?' readonly':'').'></label><label>Referência<input name="referencia" maxlength="80" value="'.$e($vf['referencia']).'"></label><label>Último custo<input type="number" name="custo" min="0" step="0.000001" value="'.$e($vf['ultimo_custo']).'"></label><label>Prazo em dias<input type="number" name="prazo" min="0" max="65535" value="'.$e($vf['prazo_dias']).'"></label><label>Ativo<select name="ativo"><option value="1"'.($vf['ativo']?' selected':'').'>Sim</option><option value="0"'.(!$vf['ativo']?' selected':'').'>Não</option></select></label><div class="ui-acoes ui-rodape-formulario"><button class="ui-acao ui-novo">Salvar fornecedor</button></div></form>';
 }
 $h.='</section>';
 }
 }
 if($sec==='produtos'){
 [, $edValores]=CadastrosBasicos::contexto($c,$u,$o,'estoque.editar');
 if(in_array($id,array_map('intval',array_column($edValores,'id')),true)){
 $produtoValores=filter_var($_GET['valores']??0,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
 if($produtoValores===false)throw new DomainException('Código inválido.');
 if($produtoValores){
 $ls=Produtos::listar($c,$u,$o,$id,$produtoValores-1);
 if(!$ls||(int)$ls[0]['id']!==$produtoValores)throw new DomainException('Produto indisponível.');
 $v=$ls[0];
 $h.='<section class="painel"><h3>Valores por empresa — '.$e($v['nome']).'</h3><form method="post" action="/estoque/valores"><input type="hidden" name="csrf" value="'.$e(\Fulcrum\Nucleo\ProtecaoCsrf::token()).'"><input type="hidden" name="empresa" value="'.$id.'"><input type="hidden" name="produto" value="'.$produtoValores.'">';
 foreach(['estoque_minimo'=>['Estoque mínimo','0.0001'],'estoque_maximo'=>['Estoque máximo','0.0001'],'custo_aquisicao'=>['Custo de aquisição','0.000001'],'despesas_acessorias'=>['Despesas acessórias','0.000001'],'outras_despesas'=>['Outras despesas','0.000001'],'preco_varejo'=>['Preço de varejo','0.01'],'comissao'=>['Comissão (%)','0.0001']] as $k=>[$rotulo,$passo])$h.='<label>'.$rotulo.'<input type="number" name="'.$k.'" min="0" step="'.$passo.'"'.($k==='estoque_maximo'?'':' required').($k==='comissao'?' max="100"':'').' value="'.$e($v[$k]??'').'"></label>';
 $h.='<div class="ui-acoes ui-rodape-formulario"><button class="ui-acao ui-novo">Salvar valores</button></div></form>';
 foreach(\Fulcrum\Modulos\Estoque\Servicos\ValoresComerciais::indicadores($v) as $k=>$valor)$h.='<p>'.$e(str_replace('_',' ',$k)).': '.$e($valor??'—').'</p>';
 $h.='</section>';
 }
 $h.='<form method="get"><input type="hidden" name="secao" value="produtos"><input type="hidden" name="empresa" value="'.$id.'"><label>Código do produto para editar valores<input type="number" name="valores" min="1" required></label><button>Editar valores</button></form>';
 }
 }
 if(in_array($sec,['grupos','unidades','locais'],true)){
 [, $ed]=CadastrosBasicos::contexto($c,$u,$o,'estoque.editar');
 $editar=in_array($id,array_map('intval',array_column($ed,'id')),true)&&($sec==='locais'||\Fulcrum\Nucleo\Permissoes::organizacao($c,$u,$o));
 if($editar){
 $codigo=filter_var($_GET['editar']??0,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
 if($codigo===false)throw new DomainException('Código inválido.');
 $v=['nome'=>'','sigla'=>''];
 if($codigo){$achados=array_values(array_filter(Auxiliares::listar($c,$u,$o,$id,$sec,$codigo-1),static fn($l)=>(int)$l['id']===$codigo));if(!$achados)throw new DomainException('Registro indisponível.');$v=$achados[0];}
 $novoEstoque='<button type="button" class="ui-acao ui-novo" data-ui-painel aria-controls="estoque-novo" aria-expanded="false">+ Novo registro</button>';
 $h.='<section id="estoque-novo" class="ui-painel" data-ui-aberto="'.($codigo||isset($_GET['novo'])?'true':'false').'"><h3>'.($codigo?'Editar cadastro':'Novo cadastro').'</h3><form method="post" action="/estoque/auxiliares"><input type="hidden" name="csrf" value="'.$e(\Fulcrum\Nucleo\ProtecaoCsrf::token()).'"><input type="hidden" name="empresa" value="'.$id.'"><input type="hidden" name="tipo" value="'.$sec.'"><input type="hidden" name="id" value="'.$codigo.'"><label>Nome<input name="nome" required maxlength="'.($sec==='unidades'?100:150).'" value="'.$e($v['nome']).'"></label>';
 if($sec==='unidades')$h.='<label>Sigla<input name="sigla" required maxlength="12" value="'.$e($v['sigla']).'"></label>';
 $h.='<div class="ui-acoes ui-rodape-formulario"><button class="ui-acao ui-novo">Salvar</button></div></form><a href="/estoque/consulta?secao='.$sec.'&amp;empresa='.$id.'">Cancelar edição</a></section>';
 }

 }
 if($sec==='produtos'){
 [, $ed]=CadastrosBasicos::contexto($c,$u,$o,'estoque.editar');
 $editar=in_array($id,array_map('intval',array_column($ed,'id')),true)&&\Fulcrum\Nucleo\Permissoes::organizacao($c,$u,$o);
 if($editar){
 $codigo=filter_var($_GET['editar']??0,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
 if($codigo===false)throw new DomainException('Código inválido.');
 $v=['tipo'=>'REVENDA','ativo'=>1,'movimenta_estoque'=>1,'comercializavel_pdv'=>1,'vendido_separadamente'=>1,'habilita_fiscal'=>0];
 if($codigo){$ls=Produtos::listar($c,$u,$o,$id,$codigo-1);if(!$ls||(int)$ls[0]['id']!==$codigo)throw new DomainException('Produto indisponível.');$v=$ls[0];}
 $novoEstoque='<button type="button" class="ui-acao ui-novo" data-ui-painel aria-controls="estoque-novo" aria-expanded="false">+ Novo registro</button>';
 $h.='<section id="estoque-novo" class="ui-painel" data-ui-aberto="'.($codigo||isset($_GET['novo'])?'true':'false').'"><h3>'.($codigo?'Editar produto '.$codigo:'Novo produto').'</h3><form method="post" action="/estoque/produtos"><input type="hidden" name="csrf" value="'.$e(\Fulcrum\Nucleo\ProtecaoCsrf::token()).'"><input type="hidden" name="empresa" value="'.$id.'"><input type="hidden" name="id" value="'.$codigo.'">';
 foreach(['nome'=>['Nome',180],'codigo_referencia'=>['Referência',80],'codigo_barras'=>['Código de barras',50],'marca'=>['Marca',100],'modelo'=>['Modelo',100]] as $k=>[$rotulo,$limite])$h.='<label>'.$rotulo.'<input name="'.$k.'" maxlength="'.$limite.'"'.($k==='nome'?' required':'').' value="'.$e($v[$k]??'').'"></label>';
 $h.='<label>Tipo<select name="tipo">';
 foreach(['REVENDA'=>'Revenda','CONSUMO'=>'Consumo','USO_INTERNO'=>'Uso interno'] as $k=>$rotulo)$h.='<option value="'.$k.'"'.($v['tipo']===$k?' selected':'').'>'.$rotulo.'</option>';
 $h.='</select></label>';
 foreach(['unidades'=>['unidade_id','Unidade'],'grupos'=>['grupo_id','Grupo']] as $tipo=>[$k,$rotulo]){
 $h.='<label>'.$rotulo.'<select name="'.$k.'" required><option value="'.($tipo==='grupos'?'0':'').'">'.($tipo==='grupos'?'Sem grupo':'Selecione').'</option>';
 $cursor=0;do{$ls=Auxiliares::listar($c,$u,$o,$id,$tipo,$cursor);foreach($ls as $a){$cursor=(int)$a['id'];if(!$a['ativo'])continue;$h.='<option value="'.$cursor.'"'.($cursor===(int)($v[$k]??0)?' selected':'').'>'.$e($a['nome']).'</option>';}}while(count($ls)===200);
 $h.='</select></label>';
 }
 foreach(['descricao'=>'Descrição','observacoes'=>'Observações'] as $k=>$rotulo)$h.='<label>'.$rotulo.'<textarea name="'.$k.'" maxlength="16000">'.$e($v[$k]??'').'</textarea></label>';
 foreach(['peso_liquido'=>'Peso líquido (kg)','peso_bruto'=>'Peso bruto (kg)','largura'=>'Largura (m)','altura'=>'Altura (m)','comprimento'=>'Comprimento (m)'] as $k=>$rotulo)$h.='<label>'.$rotulo.'<input type="number" min="0" step="0.0001" name="'.$k.'" value="'.$e($v[$k]??'').'"></label>';
 foreach(['ncm'=>8,'cest'=>7] as $k=>$limite)$h.='<label>'.strtoupper($k).'<input name="'.$k.'" maxlength="'.$limite.'" value="'.$e($v[$k]??'').'"></label>';
 foreach(['ativo'=>'Ativo','movimenta_estoque'=>'Movimenta estoque','comercializavel_pdv'=>'Disponível no PDV','vendido_separadamente'=>'Venda separada','habilita_fiscal'=>'Cadastro fiscal'] as $k=>$rotulo)$h.='<label>'.$rotulo.'<select name="'.$k.'"><option value="1"'.($v[$k]?' selected':'').'>Sim</option><option value="0"'.(!$v[$k]?' selected':'').'>Não</option></select></label>';
 $h.='<div class="ui-acoes ui-rodape-formulario"><button class="ui-acao ui-novo">Salvar produto</button></div></form><a href="/estoque/consulta?secao=produtos&amp;empresa='.$id.'">Cancelar edição</a></section>';
 $h.='<section class="painel"><h3>Vincular produto existente à empresa</h3><form method="post" action="/estoque/produtos"><input type="hidden" name="csrf" value="'.$e(\Fulcrum\Nucleo\ProtecaoCsrf::token()).'"><input type="hidden" name="empresa" value="'.$id.'"><input type="hidden" name="acao" value="vincular"><label>Código do produto<input type="number" name="id" min="1" required></label><button>Vincular</button></form></section>';
 }
 }
 if($sec==='servicos'){
 [, $ed]=CadastrosBasicos::contexto($c,$u,$o,'estoque.editar');
 $editar=in_array($id,array_map('intval',array_column($ed,'id')),true);
 if($editar){
 $codigo=filter_var($_GET['editar']??0,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
 if($codigo===false)throw new DomainException('Código inválido.');
 $v=$codigo?Servicos::obter($c,$u,$o,$id,$codigo):['nome'=>'','descricao'=>'','preco'=>'','custo'=>'0','comissao'=>'0','ativo'=>1,'comercializavel_pdv'=>1,'grupo_id'=>null];
 $novoEstoque='<button type="button" class="ui-acao ui-novo" data-ui-painel aria-controls="estoque-novo" aria-expanded="false">+ Novo registro</button>';
 $h.='<section id="estoque-novo" class="ui-painel" data-ui-aberto="'.($codigo||isset($_GET['novo'])?'true':'false').'"><h3>'.($codigo?'Editar serviço '.$codigo:'Novo serviço').'</h3><form method="post" action="/estoque/servicos"><input type="hidden" name="csrf" value="'.$e(\Fulcrum\Nucleo\ProtecaoCsrf::token()).'"><input type="hidden" name="empresa" value="'.$id.'"><input type="hidden" name="id" value="'.$codigo.'"><label>Nome<input name="nome" maxlength="180" required value="'.$e($v['nome']).'"></label><label>Descrição<textarea name="descricao" maxlength="16000">'.$e($v['descricao']).'</textarea></label>';
 $h.='<label>Código interno<input name="codigo_interno" maxlength="80" placeholder="Automático se vazio" value="'.$e($v['codigo_interno']??'').'"></label><label>Unidade de cobrança<input name="unidade_cobranca" maxlength="40" required value="'.$e($v['unidade_cobranca']??'UNIDADE').'"></label>';
 foreach(['preco'=>['Preço (R$)','0.01'],'custo'=>['Custo (R$)','0.000001'],'comissao'=>['Comissão (%)','0.0001']] as $k=>[$rotulo,$passo])$h.='<label>'.$rotulo.'<input type="number" name="'.$k.'" min="0" step="'.$passo.'"'.($k==='comissao'?' max="100"':'').' required value="'.$e($v[$k]).'"></label>';
 foreach(['ativo'=>'Ativo','pdv'=>'Disponível no PDV'] as $k=>$rotulo){$atual=(int)$v[$k==='pdv'?'comercializavel_pdv':$k];$h.='<label>'.$rotulo.'<select name="'.$k.'"><option value="1"'.($atual?' selected':'').'>Sim</option><option value="0"'.(!$atual?' selected':'').'>Não</option></select></label>';}
 $h.='<label>Grupo<select name="grupo"><option value="0">Sem grupo</option>';
 $grupo=(int)($v['grupo_id']??0);$encontrado=false;$cursor=0;
 do{$gs=Servicos::grupos($c,$u,$o,$id,$cursor);foreach($gs as $g){$gid=(int)$g['id'];$cursor=$gid;if(!$g['ativo']&&$gid!==$grupo)continue;if($gid===$grupo)$encontrado=true;$h.='<option value="'.$gid.'"'.($gid===$grupo?' selected':'').'>'.$e($g['nome']).(!$g['ativo']?' (inativo — selecione outro)':'').'</option>';}}while(count($gs)===200);
 if($grupo&&!$encontrado)$h.='<option value="'.$grupo.'" selected>Grupo indisponível — selecione outro</option>';
 $h.='</select></label><div class="ui-acoes ui-rodape-formulario"><button class="ui-acao ui-novo">Salvar serviço</button></div></form><a href="/estoque/consulta?secao=servicos&amp;empresa='.$id.'">Novo cadastro / cancelar edição</a></section>';
 }
 }
 if($sec==='servicos')$h.='<p><a href="/estoque/consulta?secao=grupos_servicos&amp;empresa='.$id.'">Gerenciar grupos de serviços</a></p>';
 if($sec==='grupos_servicos'){
 $h.='<p><a href="/estoque/consulta?secao=servicos&amp;empresa='.$id.'">Voltar aos serviços</a></p>';
 [, $ed]=CadastrosBasicos::contexto($c,$u,$o,'estoque.editar');
 $editar=in_array($id,array_map('intval',array_column($ed,'id')),true);
 if($editar){
 $codigo=filter_var($_GET['editar']??0,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
 if($codigo===false)throw new DomainException('Código inválido.');
 $v=['nome'=>'','ativo'=>1];
 if($codigo){$gs=Servicos::grupos($c,$u,$o,$id,$codigo-1);if(!$gs||(int)$gs[0]['id']!==$codigo)throw new DomainException('Grupo inexistente.');$v=$gs[0];}
 $novoEstoque='<button type="button" class="ui-acao ui-novo" data-ui-painel aria-controls="estoque-novo" aria-expanded="false">+ Novo registro</button>';
 $h.='<section id="estoque-novo" class="ui-painel" data-ui-aberto="'.($codigo||isset($_GET['novo'])?'true':'false').'"><h3>'.($codigo?'Editar grupo '.$codigo:'Novo grupo').'</h3><form method="post" action="/estoque/grupos-servicos"><input type="hidden" name="csrf" value="'.$e(\Fulcrum\Nucleo\ProtecaoCsrf::token()).'"><input type="hidden" name="empresa" value="'.$id.'"><input type="hidden" name="id" value="'.$codigo.'"><label>Nome<input name="nome" maxlength="150" required value="'.$e($v['nome']).'"></label><label>Ativo<select name="ativo"><option value="1"'.($v['ativo']?' selected':'').'>Sim</option><option value="0"'.(!$v['ativo']?' selected':'').'>Não</option></select></label><div class="ui-acoes ui-rodape-formulario"><button class="ui-acao ui-novo">Salvar grupo</button></div></form><a href="/estoque/consulta?secao=grupos_servicos&amp;empresa='.$id.'">Novo grupo / cancelar edição</a></section>';
 }
 }
 $h.='<div class="tabela-rolagem ui-listagem"><table><thead><tr>';foreach($campos as $k=>$rotulo)$h.='<th>'.$e($k==='ativo'?'Situação':$rotulo).'</th>';if($editar)$h.='<th>Ações</th>';$h.='</tr></thead><tbody>';
 foreach($linhas as $l){$h.='<tr>';foreach($campos as $k=>$rotulo){$v=$l[$k]??'—';if($k==='ativo')$v=(int)$v?'Ativo':'Inativo';elseif($k==='comercializavel_pdv')$v=(int)$v?'Sim':'Não';$h.='<td>'.$e($v).'</td>';}if($editar)$h.='<td><a class="acao-icone" data-icone="editar" title="Editar" aria-label="Editar" href="/estoque/consulta?secao='.$e($sec).'&amp;empresa='.$id.'&amp;editar='.(int)$l['id'].'">Editar</a></td>';$h.='</tr>';}
 if(!$linhas)$h.='<tr><td colspan="'.(count($campos)+($editar?1:0)).'">Nenhum registro encontrado.</td></tr>';
 $h.='</tbody></table></div><p class="ui-listagem-info">'.count($linhas).' registros nesta página.</p>';
 if(count($linhas)===200)$h.='<a href="/estoque/consulta?'.$e(http_build_query(['secao'=>$sec,'empresa'=>$id,'filtro'=>$filtro,'busca'=>$busca,'apos'=>(int)end($linhas)['id']])).'">Próxima página</a>';
 $h=str_replace('<!--ui-acoes-estoque-->',($novoEstoque.$acoesEstoque)!==''?'<div class="ui-acoes">'.$novoEstoque.$acoesEstoque.'</div>':'',$h);
 pagina($titulosOperacoes[$tela]??$titulos[$sec],$h.'</div>');
 }catch(DomainException $x){http_response_code(400);pagina('Consulta recusada','<p>Revise os filtros e o contexto selecionado.</p>');}
 catch(Throwable $x){error_log('[Fulcrum] Falha na consulta de estoque');http_response_code(503);pagina('Consulta indisponível','<p>Não foi possível consultar os registros.</p>');}
});

$r->adicionar('POST','/estoque/servicos',static function():void{
 if(!Autenticacao::autenticado()){http_response_code(401);return;}
 if(Ambiente::obter('ESTOQUE_HABILITADO','false')!=='true'){http_response_code(404);return;}
 if(!\Fulcrum\Nucleo\ProtecaoCsrf::validar(is_string($_POST['csrf']??null)?$_POST['csrf']:null)){http_response_code(403);return;}
 try{
 $empresa=filter_var($_POST['empresa']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
 if(!$empresa)throw new DomainException('Empresa inválida.');
 foreach(['nome','descricao','preco','custo','comissao','pdv','ativo','codigo_interno','unidade_cobranca'] as $k)if(!is_string($_POST[$k]??null))throw new DomainException('Dados inválidos.');
 $codigo=filter_var($_POST['id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);$grupo=filter_var($_POST['grupo']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
 if($codigo===false||$grupo===false||!in_array($_POST['ativo'],['0','1'],true)||!in_array($_POST['pdv'],['0','1'],true))throw new DomainException('Opção inválida.');
 $c=BancoDados::central();$u=(int)$_SESSION['usuario_id'];$o=(int)($_SESSION['organizacao_id']??0);
 [, $emp]=CadastrosBasicos::contexto($c,$u,$o,'estoque.consultar');
 if(!in_array($empresa,array_map('intval',array_column($emp,'id')),true))throw new DomainException('Empresa não autorizada.');
 Servicos::salvar($c,$u,$o,$empresa,$codigo,$_POST['nome'],$_POST['descricao'],$_POST['preco'],$_POST['custo'],$_POST['comissao'],$_POST['ativo']==='1',$_POST['pdv']==='1',$grupo?:null,$_POST['codigo_interno'],$_POST['unidade_cobranca']);
 ir('/estoque/consulta?secao=servicos&empresa='.$empresa);
 }catch(DomainException $x){http_response_code(400);pagina('Cadastro recusado','<p>'.htmlspecialchars($x->getMessage(),ENT_QUOTES,'UTF-8').'</p><a href="/estoque/consulta?secao=servicos">Voltar</a>');}
 catch(Throwable $x){error_log('[Fulcrum] Falha no cadastro de serviço');http_response_code(409);pagina('Cadastro não concluído','<a href="/estoque/consulta?secao=servicos">Voltar</a>');}
});

$r->adicionar('POST','/estoque/grupos-servicos',static function():void{
 if(!Autenticacao::autenticado()){http_response_code(401);return;}
 if(Ambiente::obter('ESTOQUE_HABILITADO','false')!=='true'){http_response_code(404);return;}
 if(!\Fulcrum\Nucleo\ProtecaoCsrf::validar(is_string($_POST['csrf']??null)?$_POST['csrf']:null)){http_response_code(403);return;}
 try{
 $empresa=filter_var($_POST['empresa']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
 $codigo=filter_var($_POST['id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
 if(!$empresa||$codigo===false||!is_string($_POST['nome']??null)||!in_array($_POST['ativo']??null,['0','1'],true))throw new DomainException('Dados inválidos.');
 $c=BancoDados::central();$u=(int)$_SESSION['usuario_id'];$o=(int)($_SESSION['organizacao_id']??0);
 [, $emp]=CadastrosBasicos::contexto($c,$u,$o,'estoque.consultar');
 if(!in_array($empresa,array_map('intval',array_column($emp,'id')),true))throw new DomainException('Empresa não autorizada.');
 Servicos::salvarGrupo($c,$u,$o,$empresa,$codigo,$_POST['nome'],$_POST['ativo']==='1');
 ir('/estoque/consulta?secao=grupos_servicos&empresa='.$empresa);
 }catch(DomainException $x){http_response_code(400);pagina('Cadastro recusado','<p>'.htmlspecialchars($x->getMessage(),ENT_QUOTES,'UTF-8').'</p><a href="/estoque/consulta?secao=grupos_servicos">Voltar</a>');}
 catch(Throwable $x){error_log('[Fulcrum] Falha no cadastro de grupo de serviço');http_response_code(409);pagina('Cadastro não concluído','<a href="/estoque/consulta?secao=grupos_servicos">Voltar</a>');}
});

$r->adicionar('POST','/estoque/auxiliares',static function():void{
 if(!Autenticacao::autenticado()){http_response_code(401);return;}
 if(Ambiente::obter('ESTOQUE_HABILITADO','false')!=='true'){http_response_code(404);return;}
 if(!\Fulcrum\Nucleo\ProtecaoCsrf::validar(is_string($_POST['csrf']??null)?$_POST['csrf']:null)){http_response_code(403);return;}
 try{
 $empresa=filter_var($_POST['empresa']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
 $codigo=filter_var($_POST['id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
 $tipo=$_POST['tipo']??null;$sigla=$_POST['sigla']??'';
 if(!$empresa||$codigo===false||!in_array($tipo,['grupos','unidades','locais'],true)||!is_string($_POST['nome']??null)||!is_string($sigla))throw new DomainException('Dados inválidos.');
 $c=BancoDados::central();$u=(int)$_SESSION['usuario_id'];$o=(int)($_SESSION['organizacao_id']??0);
 [, $emp]=CadastrosBasicos::contexto($c,$u,$o,'estoque.consultar');
 if(!in_array($empresa,array_map('intval',array_column($emp,'id')),true))throw new DomainException('Empresa não autorizada.');
 Auxiliares::salvar($c,$u,$o,$empresa,$tipo,$codigo,$_POST['nome'],$sigla);
 ir('/estoque/consulta?secao='.$tipo.'&empresa='.$empresa);
 }catch(DomainException $x){http_response_code(400);pagina('Cadastro recusado','<p>'.htmlspecialchars($x->getMessage(),ENT_QUOTES,'UTF-8').'</p><a href="/estoque/consulta">Voltar</a>');}
 catch(Throwable $x){error_log('[Fulcrum] Falha no cadastro auxiliar');http_response_code(409);pagina('Cadastro não concluído','<a href="/estoque/consulta">Voltar</a>');}
});

$r->adicionar('POST','/estoque/produtos',static function():void{
 if(!Autenticacao::autenticado()){http_response_code(401);return;}
 if(Ambiente::obter('ESTOQUE_HABILITADO','false')!=='true'){http_response_code(404);return;}
 if(!\Fulcrum\Nucleo\ProtecaoCsrf::validar(is_string($_POST['csrf']??null)?$_POST['csrf']:null)){http_response_code(403);return;}
 try{
 $empresa=filter_var($_POST['empresa']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
 $codigo=filter_var($_POST['id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
 if(!$empresa||$codigo===false)throw new DomainException('Dados inválidos.');
 $c=BancoDados::central();$u=(int)$_SESSION['usuario_id'];$o=(int)($_SESSION['organizacao_id']??0);
 [, $emp]=CadastrosBasicos::contexto($c,$u,$o,'estoque.consultar');
 if(!in_array($empresa,array_map('intval',array_column($emp,'id')),true))throw new DomainException('Empresa não autorizada.');
 if(($_POST['acao']??'')==='vincular'){if(!$codigo)throw new DomainException('Código inválido.');Produtos::vincular($c,$u,$o,$empresa,$codigo);}
 else{
 $dados=[];foreach(['nome','tipo','unidade_id','grupo_id','codigo_referencia','codigo_barras','marca','modelo','descricao','observacoes','peso_liquido','peso_bruto','largura','altura','comprimento','ncm','cest','ativo','movimenta_estoque','comercializavel_pdv','vendido_separadamente','habilita_fiscal'] as $k){if(!is_string($_POST[$k]??null))throw new DomainException('Campo inválido.');$dados[$k]=$_POST[$k];}
 if($codigo){$ls=Produtos::listar($c,$u,$o,$empresa,$codigo-1);if(!$ls||(int)$ls[0]['id']!==$codigo)throw new DomainException('Produto não vinculado.');}
 Produtos::salvar($c,$u,$o,$empresa,$codigo,$dados);
 }
 ir('/estoque/consulta?secao=produtos&empresa='.$empresa);
 }catch(DomainException $x){http_response_code(400);pagina('Cadastro recusado','<p>'.htmlspecialchars($x->getMessage(),ENT_QUOTES,'UTF-8').'</p><a href="/estoque/consulta?secao=produtos">Voltar</a>');}
 catch(Throwable $x){error_log('[Fulcrum] Falha no cadastro de produto');http_response_code(409);pagina('Cadastro não concluído','<a href="/estoque/consulta?secao=produtos">Voltar</a>');}
});

$r->adicionar('POST','/estoque/valores',static function():void{
 if(!Autenticacao::autenticado()){http_response_code(401);return;}
 if(Ambiente::obter('ESTOQUE_HABILITADO','false')!=='true'){http_response_code(404);return;}
 if(!\Fulcrum\Nucleo\ProtecaoCsrf::validar(is_string($_POST['csrf']??null)?$_POST['csrf']:null)){http_response_code(403);return;}
 try{
 $empresa=filter_var($_POST['empresa']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
 $produto=filter_var($_POST['produto']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
 if(!$empresa||!$produto)throw new DomainException('Dados inválidos.');
 $dados=[];foreach(['estoque_minimo','estoque_maximo','custo_aquisicao','despesas_acessorias','outras_despesas','preco_varejo','comissao'] as $k){if(!is_string($_POST[$k]??null))throw new DomainException('Campo inválido.');$dados[$k]=$_POST[$k];}
 $c=BancoDados::central();$u=(int)$_SESSION['usuario_id'];$o=(int)($_SESSION['organizacao_id']??0);
 [, $emp]=CadastrosBasicos::contexto($c,$u,$o,'estoque.consultar');
 if(!in_array($empresa,array_map('intval',array_column($emp,'id')),true))throw new DomainException('Empresa não autorizada.');
 \Fulcrum\Modulos\Estoque\Servicos\ValoresComerciais::salvar($c,$u,$o,$empresa,$produto,$dados);
 ir('/estoque/consulta?secao=produtos&empresa='.$empresa.'&valores='.$produto);
 }catch(DomainException $x){http_response_code(400);pagina('Valores recusados','<p>'.htmlspecialchars($x->getMessage(),ENT_QUOTES,'UTF-8').'</p><a href="/estoque/consulta?secao=produtos">Voltar</a>');}
 catch(Throwable $x){error_log('[Fulcrum] Falha nos valores comerciais');http_response_code(409);pagina('Cadastro não concluído','<a href="/estoque/consulta?secao=produtos">Voltar</a>');}
});

$r->adicionar('POST','/estoque/fornecedores',static function():void{
 if(!Autenticacao::autenticado()){http_response_code(401);return;}
 if(Ambiente::obter('ESTOQUE_HABILITADO','false')!=='true'){http_response_code(404);return;}
 if(!\Fulcrum\Nucleo\ProtecaoCsrf::validar(is_string($_POST['csrf']??null)?$_POST['csrf']:null)){http_response_code(403);return;}
 try{
 $ids=[];foreach(['empresa','produto','pessoa'] as $k){$ids[$k]=filter_var($_POST[$k]??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);if(!$ids[$k])throw new DomainException('Código inválido.');}
 foreach(['referencia','custo','prazo','ativo'] as $k)if(!is_string($_POST[$k]??null))throw new DomainException('Campo inválido.');
 $prazo=$_POST['prazo']===''?null:filter_var($_POST['prazo'],FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>65535]]);
 if($prazo===false||!in_array($_POST['ativo'],['0','1'],true))throw new DomainException('Dados inválidos.');
 $c=BancoDados::central();$u=(int)$_SESSION['usuario_id'];$o=(int)($_SESSION['organizacao_id']??0);
 [, $emp]=CadastrosBasicos::contexto($c,$u,$o,'estoque.consultar');
 if(!in_array($ids['empresa'],array_map('intval',array_column($emp,'id')),true))throw new DomainException('Empresa não autorizada.');
 \Fulcrum\Modulos\Estoque\Servicos\Fornecedores::salvar($c,$u,$o,$ids['empresa'],$ids['produto'],$ids['pessoa'],$_POST['referencia'],$_POST['custo']===''?null:$_POST['custo'],$prazo,$_POST['ativo']==='1');
 ir('/estoque/consulta?secao=produtos&empresa='.$ids['empresa'].'&fornecedores='.$ids['produto']);
 }catch(DomainException $x){http_response_code(400);pagina('Fornecedor recusado','<p>'.htmlspecialchars($x->getMessage(),ENT_QUOTES,'UTF-8').'</p><a href="/estoque/consulta?secao=produtos">Voltar</a>');}
 catch(Throwable $x){error_log('[Fulcrum] Falha no fornecedor do produto');http_response_code(409);pagina('Cadastro não concluído','<a href="/estoque/consulta?secao=produtos">Voltar</a>');}
});

$r->adicionar('POST','/estoque/tabelas-precos',static function():void{
 if(!Autenticacao::autenticado()){http_response_code(401);return;}
 if(Ambiente::obter('ESTOQUE_HABILITADO','false')!=='true'){http_response_code(404);return;}
 if(!\Fulcrum\Nucleo\ProtecaoCsrf::validar(is_string($_POST['csrf']??null)?$_POST['csrf']:null)){http_response_code(403);return;}
 try{
 $empresa=filter_var($_POST['empresa']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
 $codigo=filter_var($_POST['id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
 if(!$empresa||$codigo===false)throw new DomainException('Dados inválidos.');
 $c=BancoDados::central();$u=(int)$_SESSION['usuario_id'];$o=(int)($_SESSION['organizacao_id']??0);
 [, $emp]=CadastrosBasicos::contexto($c,$u,$o,'estoque.consultar');
 if(!in_array($empresa,array_map('intval',array_column($emp,'id')),true))throw new DomainException('Empresa não autorizada.');
 $acao=$_POST['acao']??null;
 if($acao==='salvar'){
 if(!is_string($_POST['nome']??null)||!in_array($_POST['ativo']??null,['0','1'],true))throw new DomainException('Dados inválidos.');
 $codigo=TabelasPrecos::salvar($c,$u,$o,$empresa,$codigo,$_POST['nome'],$_POST['ativo']==='1');
 }elseif($acao==='definir'){
 $produto=filter_var($_POST['produto']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
 $remover=($_POST['remover']??null)==='1';
 if(!$codigo||!$produto||(!$remover&&!is_string($_POST['preco']??null)))throw new DomainException('Dados inválidos.');
 TabelasPrecos::definir($c,$u,$o,$empresa,$codigo,$produto,$remover?null:$_POST['preco']);
 }else throw new DomainException('Ação inválida.');
 ir('/estoque/consulta?secao=tabelas_precos&empresa='.$empresa.'&editar='.$codigo);
 }catch(DomainException $x){http_response_code(400);pagina('Tabela recusada','<p>'.htmlspecialchars($x->getMessage(),ENT_QUOTES,'UTF-8').'</p><a href="/estoque/consulta?secao=tabelas_precos">Voltar</a>');}
 catch(Throwable $x){error_log('[Fulcrum] Falha na tabela de preços');http_response_code(409);pagina('Cadastro não concluído','<a href="/estoque/consulta?secao=tabelas_precos">Voltar</a>');}
});

$r->adicionar('POST','/estoque/movimentos',static function():void{
 if(!Autenticacao::autenticado()){http_response_code(401);return;}
 if(Ambiente::obter('ESTOQUE_HABILITADO','false')!=='true'){http_response_code(404);return;}
 if(!\Fulcrum\Nucleo\ProtecaoCsrf::validar(is_string($_POST['csrf']??null)?$_POST['csrf']:null)){http_response_code(403);return;}
 try{
 $inteiro=static function(string $k):int{$v=filter_var($_POST[$k]??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);if(!$v)throw new DomainException('Código inválido: '.$k);return $v;};
 $texto=static function(string $k):string{$v=$_POST[$k]??null;if(!is_string($v))throw new DomainException('Campo inválido: '.$k);return $v;};
 $empresa=$inteiro('empresa');$motivo=$texto('motivo');$acao=$texto('acao');
 $c=BancoDados::central();$u=(int)$_SESSION['usuario_id'];$o=(int)($_SESSION['organizacao_id']??0);
 [, $emp]=CadastrosBasicos::contexto($c,$u,$o,'estoque.consultar');
 if(!in_array($empresa,array_map('intval',array_column($emp,'id')),true))throw new DomainException('Empresa não autorizada.');
 $lote=static function()use($texto):array{
 $linhas=preg_split('/\r\n|\n|\r/',trim($texto('itens')));
 if(count($linhas)>200)throw new DomainException('Limite de 200 itens.');
 $itens=[];
 foreach($linhas as $linha){
 $partes=array_map('trim',explode(';',$linha));
 if(count($partes)!==4)throw new DomainException('Informe produto;local;esperado;contado.');
 [$p,$l,$e,$q]=$partes;
 $p=filter_var($p,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
 $l=filter_var($l,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
 if(!$p||!$l)throw new DomainException('Código inválido no inventário.');
 $itens[]=['produto'=>$p,'local'=>$l,'esperado'=>$e,'contado'=>$q];
 }
 return $itens;
 };
 $operacao=$texto('operacao');
 if(!preg_match('/^[a-f0-9]{64}$/D',$operacao))throw new DomainException('Identificador de operação inválido.');
 $chave=$operacao;
 $resultado=match($acao){
 'inventariar_lote'=>\Fulcrum\Modulos\Estoque\Servicos\Movimentos::inventariarLote($c,$u,$o,$empresa,$lote(),$motivo,$chave),
 'registrar'=>\Fulcrum\Modulos\Estoque\Servicos\Movimentos::registrar($c,$u,$o,$empresa,$inteiro('produto'),$inteiro('local'),$texto('tipo'),$texto('quantidade'),$motivo,$chave),
 'transferir'=>\Fulcrum\Modulos\Estoque\Servicos\Movimentos::transferir($c,$u,$o,$empresa,$inteiro('produto'),$inteiro('local'),$inteiro('destino'),$texto('quantidade'),$motivo,$inteiro('empresa_destino'),$chave),
 'estornar'=>\Fulcrum\Modulos\Estoque\Servicos\Movimentos::estornar($c,$u,$o,$empresa,$inteiro('original'),$motivo,$chave),
 'estornar_transferencia'=>\Fulcrum\Modulos\Estoque\Servicos\Movimentos::estornarTransferencia($c,$u,$o,$empresa,$inteiro('original'),$motivo,$inteiro('empresa_destino'),$chave),
 'inventariar'=>\Fulcrum\Modulos\Estoque\Servicos\Movimentos::inventariar($c,$u,$o,$empresa,$inteiro('produto'),$inteiro('local'),$texto('esperado'),$texto('contado'),$motivo,$chave),
 default=>throw new DomainException('Operação inválida.')};
 $_SESSION['estoque_resultado']=$resultado===null?'Inventário sem divergência.':'Operação registrada: '.json_encode($resultado,JSON_THROW_ON_ERROR);
 $retorno=match($acao){
 'inventariar','inventariar_lote'=>'inventarios',
 'transferir','estornar_transferencia'=>'transferencias',
 'registrar'=>in_array($texto('tipo'),['AJUSTE_ENTRADA','AJUSTE_SAIDA'],true)?'ajustes':'movimentacoes',
 default=>'movimentacoes'};
 ir('/estoque/consulta?secao='.$retorno.'&empresa='.$empresa);
 }catch(DomainException $x){http_response_code(400);pagina('Operação recusada','<p>'.htmlspecialchars($x->getMessage(),ENT_QUOTES,'UTF-8').'</p><a href="/estoque/consulta">Voltar</a>');}
 catch(Throwable $x){error_log('[Fulcrum] Falha na movimentação de estoque');http_response_code(409);pagina('Operação não concluída','<a href="/estoque/consulta">Voltar</a>');}
});

$r->adicionar('POST','/estoque/configuracao',static function():void{
 if(!Autenticacao::autenticado()){http_response_code(401);return;}
 if(Ambiente::obter('ESTOQUE_HABILITADO','false')!=='true'){http_response_code(404);return;}
 if(!\Fulcrum\Nucleo\ProtecaoCsrf::validar(is_string($_POST['csrf']??null)?$_POST['csrf']:null)){http_response_code(403);return;}
 try{
 $empresa=filter_var($_POST['empresa']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
 if(!$empresa||!in_array($_POST['permitir']??null,['0','1'],true))throw new DomainException('Dados inválidos.');
 $c=BancoDados::central();$u=(int)$_SESSION['usuario_id'];$o=(int)($_SESSION['organizacao_id']??0);
 \Fulcrum\Modulos\Estoque\Servicos\Configuracoes::salvar($c,$u,$o,$empresa,$_POST['permitir']==='1');
 $_SESSION['estoque_resultado']='Política de estoque atualizada.';
 ir('/estoque/consulta?secao=posicao&empresa='.$empresa);
 }catch(DomainException $x){http_response_code(400);pagina('Configuração recusada','<p>'.htmlspecialchars($x->getMessage(),ENT_QUOTES,'UTF-8').'</p><a href="/estoque/consulta">Voltar</a>');}
 catch(Throwable $x){error_log('[Fulcrum] Falha na configuração de estoque');http_response_code(409);pagina('Configuração não concluída','<a href="/estoque/consulta">Voltar</a>');}
});
