<?php
declare(strict_types=1);
use Fulcrum\Nucleo\{Autenticacao,BancoDados,ProtecaoCsrf,Ambiente,Permissoes};
use Fulcrum\Modulos\Financeiro\Servicos\CadastrosBasicos;
use Fulcrum\Modulos\Vendas\Servicos\Caixas;
$r->adicionar('GET','/vendas/caixas',static function():void{
 if(!Autenticacao::autenticado())ir('/login');
 if(Ambiente::obter('VENDAS_HABILITADAS','false')!=='true'){http_response_code(404);return;}
 try{
 $c=BancoDados::central();$u=(int)$_SESSION['usuario_id'];$o=(int)($_SESSION['organizacao_id']??0);
 [$db,$emp]=CadastrosBasicos::contexto($c,$u,$o,'vendas.editar');
 $emp=array_values(array_filter($emp,fn($x)=>Permissoes::empresa($c,$u,$o,(int)$x['id'],'financeiro.editar')));
 $ids=array_map('intval',array_column($emp,'id'));$e=filter_var((($_GET['empresa']??'todas')==='todas'?($ids[0]??0):$_GET['empresa']),FILTER_VALIDATE_INT);
 if(!in_array($e,$ids,true))throw new DomainException('Empresa não autorizada.');
 $esc=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
 if(!isset($_GET['operar'])&&!isset($_GET['novo'])){
 $empresa=$_GET['empresa']??'todas';$nomes=array_column($emp,'nome','id');$selecionadas=$empresa==='todas'?$ids:[$e];
 $estado=$_GET['estado']??'';if(!in_array($estado,['','aberto','fechado'],true))throw new DomainException('Situação inválida.');
 $pg=filter_var($_GET['pagina']??1,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>100000]]);if($pg===false)throw new DomainException('Página inválida.');
 $h='<div class="ui-cadastro"><div class="ui-acoes">';
 if(count($ids)===1)$h.='<a class="ui-acao ui-novo" href="/vendas/caixas?novo=1&amp;empresa='.$ids[0].'">+ Abrir caixa</a>';
 else $h.='<button type="button" class="ui-acao ui-novo" data-ui-painel aria-controls="caixa-novo" aria-expanded="false">+ Abrir caixa</button>';
 $h.='<button type="button" class="ui-acao" data-ui-painel aria-controls="caixa-filtros" aria-expanded="false">Filtrar</button><a class="ui-acao" href="/vendas/caixas">Limpar filtros</a></div>';
 if(count($ids)>1){$h.='<section id="caixa-novo" class="ui-painel"><form method="get"><input type="hidden" name="novo" value="1"><label>Empresa responsável<select name="empresa" required><option value="">Selecione</option>';foreach($nomes as $id=>$nome)$h.='<option value="'.(int)$id.'">'.$esc($nome).'</option>';$h.='</select></label><button>Continuar</button></form></section>';}
 if(isset($_SESSION['mensagem_caixa'])){$h.='<p role="status">'.$esc($_SESSION['mensagem_caixa']).'</p>';unset($_SESSION['mensagem_caixa']);}
 $h.='<section id="caixa-filtros" class="ui-painel ui-filtros"><form method="get">';
 if(count($ids)>1){$h.='<label>Empresa<select name="empresa"><option value="todas">Todas as autorizadas</option>';foreach($nomes as $id=>$nome)$h.='<option value="'.(int)$id.'"'.((string)$empresa===(string)$id?' selected':'').'>'.$esc($nome).'</option>';$h.='</select></label>';}
 $h.='<label>Situação<select name="estado">';foreach([''=>'Todas','aberto'=>'Aberto','fechado'=>'Fechado'] as $k=>$nome)$h.='<option value="'.$k.'"'.($estado===$k?' selected':'').'>'.$nome.'</option>';$h.='</select></label><button>Aplicar filtros</button></form></section>';
 $sql='SELECT c.id,c.empresa_id,c.operador_id,c.aberto_em,c.fechado_em,c.saldo_inicial,f.nome FROM vendas_caixas c JOIN contas_financeiras f ON f.empresa_id=c.empresa_id AND f.id=c.conta_id WHERE c.empresa_id IN ('.implode(',',array_fill(0,count($selecionadas),'?')).')';
 if($estado!=='')$sql.=$estado==='aberto'?' AND c.fechado_em IS NULL':' AND c.fechado_em IS NOT NULL';
 $s=$db->prepare($sql.' ORDER BY c.fechado_em IS NULL DESC,c.id DESC,c.empresa_id LIMIT 51 OFFSET '.(($pg-1)*50));$s->execute($selecionadas);$rows=$s->fetchAll(PDO::FETCH_ASSOC);
 $h.='<div class="ui-listagem"><table><thead><tr><th>Caixa</th><th>Conta</th><th>Empresa</th><th>Operador</th><th>Abertura</th><th>Saldo inicial</th><th>Situação</th><th>Ações</th></tr></thead><tbody>';
 foreach(array_slice($rows,0,50) as $x)$h.='<tr><td>'.(int)$x['id'].'</td><td>'.$esc($x['nome']).'</td><td>'.$esc($nomes[$x['empresa_id']]).'</td><td>'.(int)$x['operador_id'].'</td><td>'.$esc(\Fulcrum\Nucleo\Formato::data($x['aberto_em'])).'</td><td>'.$esc(\Fulcrum\Nucleo\Formato::moeda($x['saldo_inicial'])).'</td><td>'.($x['fechado_em']===null?'Aberto':'Fechado').'</td><td><a href="/vendas/caixas?empresa='.(int)$x['empresa_id'].'&amp;operar='.(int)$x['id'].'">Consultar</a></td></tr>';
 if(!$rows)$h.='<tr><td colspan="8">Nenhuma sessão encontrada.</td></tr>';
 $h.='</tbody></table></div>';
 foreach([$pg-1=>'Anterior',$pg+1=>'Próxima'] as $n=>$nome)if(($n>0&&$n<$pg)||($n>$pg&&count($rows)>50))$h.='<a class="ui-acao" href="/vendas/caixas?'.$esc(http_build_query(['empresa'=>$empresa,'estado'=>$estado,'pagina'=>$n,'_ui_filtro'=>$_GET['_ui_filtro']??''])).'">'.$nome.'</a> ';
 pagina('Gestão de caixa',$h.'</div>');return;
 }
 if(!isset($_GET['empresa'])||$_GET['empresa']==='todas')throw new DomainException('Selecione a empresa responsável.');
 $operar=filter_var($_GET['operar']??0,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);if($operar===false||(!isset($_GET['novo'])&&$operar<1)||isset($_GET['novo'],$_GET['operar']))throw new DomainException('Caixa ou operação inválida.');
 $form=static fn($acao,$id=0)=>'<form method="post"><input type="hidden" name="csrf" value="'.$esc(ProtecaoCsrf::token()).'"><input type="hidden" name="empresa" value="'.$e.'"><input type="hidden" name="acao" value="'.$esc($acao).'"><input type="hidden" name="caixa" value="'.$id.'">';
 $h='<p><a href="/vendas/caixas">Voltar à listagem</a></p><p>Empresa: '.$esc(array_column($emp,'nome','id')[$e]).'</p>';
 if(isset($_SESSION['mensagem_caixa'])){$h.='<p>'.$esc($_SESSION['mensagem_caixa']).'</p>';unset($_SESSION['mensagem_caixa']);}
 if(isset($_GET['novo'])){
 $s=$db->prepare("SELECT id,nome FROM contas_financeiras WHERE empresa_id=? AND ativa=1 AND tipo='CAIXA' ORDER BY nome,id");$s->execute([$e]);
 $h.='<h3>Abrir caixa</h3>'.$form('abrir').'<label>Conta<select name="conta" required><option value="">Selecione</option>';
 foreach($s->fetchAll(PDO::FETCH_ASSOC) as $x)$h.='<option value="'.(int)$x['id'].'">'.$esc($x['nome']).'</option>';
 $h.='</select></label><label>Saldo inicial<input name="valor" type="number" data-moeda-br min="0" step="0.01" required></label><div class="ui-acoes ui-rodape-formulario"><button class="ui-acao ui-novo">Abrir</button></div></form>';
 pagina('Abrir caixa',$h);return;}
 $s=$db->prepare('SELECT c.*,f.nome FROM vendas_caixas c JOIN contas_financeiras f ON f.empresa_id=c.empresa_id AND f.id=c.conta_id WHERE c.empresa_id=? AND c.id=?');$s->execute([$e,$operar]);
 $registros=$s->fetchAll(PDO::FETCH_ASSOC);if(!$registros)throw new DomainException('Caixa indisponível.');
 foreach($registros as $x){
 $id=(int)$x['id'];$h.='<fieldset><legend>Caixa '.$id.' — '.$esc($x['nome']).'</legend><p>Operador: '.(int)$x['operador_id'].' | Abertura: '.$esc(\Fulcrum\Nucleo\Formato::data($x['aberto_em'])).' | Saldo inicial: '.$esc(\Fulcrum\Nucleo\Formato::moeda($x['saldo_inicial'])).'</p>';
 if($x['fechado_em']!==null){$h.='<p>Encerrado: '.$esc(\Fulcrum\Nucleo\Formato::data($x['fechado_em'])).' | Esperado: '.$esc(\Fulcrum\Nucleo\Formato::moeda($x['saldo_esperado'])).' | Informado: ' .$esc(\Fulcrum\Nucleo\Formato::moeda($x['saldo_informado'])).'</p>';if($x['demonstrativo_fechamento']!==null){$hist=json_decode($x['demonstrativo_fechamento'],true,512,JSON_THROW_ON_ERROR);$h.='<h4>Demonstrativo no fechamento</h4>';foreach(['suprimentos'=>'Suprimentos','sangrias'=>'Sangrias','devolucoes'=>'Devoluções','divergencia'=>'Divergência'] as $k=>$nome)$h.='<p>'.$nome.': R$ '.number_format($hist[$k]/100,2,',','.').'</p>';foreach($hist['modalidades'] as $mod=>$valor)$h.='<p>'.$esc($mod).': R$ '.number_format($valor/100,2,',','.').'</p>';}else $h.='<p>Demonstrativo detalhado não registrado nesta sessão antiga.</p>';}
 elseif((int)$x['operador_id']===$u){
 $a=Caixas::conferir($c,$u,$o,$e,$id);
 foreach(['vendas'=>'Recebimentos líquidos','suprimentos'=>'Suprimentos','sangrias'=>'Sangrias','devolucoes'=>'Devoluções de sessões anteriores','esperado'=>'Saldo esperado'] as $k=>$nome)$h.='<p>'.$nome.': R$ '.number_format($a[$k]/100,2,',','.').'</p>';
 $h.='<h4>Vendas por modalidade</h4><p>Valores comerciais, não equivalem à liquidação bancária.</p>';foreach($a['modalidades'] as $mod=>$valor)$h.='<p>'.$esc($mod).': R$ '.number_format($valor/100,2,',','.').'</p>';
 $q=$db->prepare('SELECT id,nome FROM contas_financeiras WHERE empresa_id=? AND ativa=1 AND id<>? ORDER BY nome,id');$q->execute([$e,$x['conta_id']]);$op='<option value="">Selecione</option>';foreach($q->fetchAll(PDO::FETCH_ASSOC) as $conta)$op.='<option value="'.(int)$conta['id'].'">'.$esc($conta['nome']).'</option>';
 $h.=$form('movimentar',$id).'<input type="hidden" name="chave" value="'.bin2hex(random_bytes(32)).'"><label>Tipo<select name="tipo"><option>SUPRIMENTO</option><option>SANGRIA</option></select></label><label>Valor<input name="valor" type="number" data-moeda-br min="0.01" step="0.01" required></label><label>Conta de origem (suprimento) ou destino (sangria)<select name="contrapartida" required>'.$op.'</select></label><label>Motivo<input name="motivo" maxlength="200" required></label><div class="ui-acoes ui-rodape-formulario"><button class="ui-acao ui-novo">Registrar movimento</button></div></form>';
 $h.=$form('fechar',$id).'<label>Dinheiro contado<input name="valor" type="number" data-moeda-br min="0" step="0.01" required></label><label><input type="checkbox" name="confirmar" value="1" required> Confirmo o encerramento</label><div class="ui-acoes ui-rodape-formulario"><button class="ui-acao ui-novo">Fechar caixa</button></div></form>';
 }else $h.='<p>Aberto por outro operador.</p>';
 $h.='</fieldset>';
 }
 pagina('Gestão de caixa',$h);
 }catch(DomainException $x){http_response_code(400);pagina('Gestão de caixa','<p>'.htmlspecialchars($x->getMessage(),ENT_QUOTES,'UTF-8').'</p>');}catch(Throwable $x){http_response_code(503);pagina('Gestão de caixa','<p>Consulta indisponível.</p>');}
});
$r->adicionar('POST','/vendas/caixas',static function():void{
 if(!Autenticacao::autenticado())ir('/login');
 if(Ambiente::obter('VENDAS_HABILITADAS','false')!=='true'){http_response_code(404);return;}
 if(!ProtecaoCsrf::validar(is_string($_POST['csrf']??null)?$_POST['csrf']:null)){http_response_code(403);return;}
 $e=0;
 try{
 $int=static function($k){$v=filter_var($_POST[$k]??null,FILTER_VALIDATE_INT);if(!$v||$v<1)throw new DomainException('Identificador inválido.');return $v;};
 $str=static function($k){$v=$_POST[$k]??null;if(!is_string($v))throw new DomainException('Campo inválido.');return $v;};
 $e=$int('empresa');$c=BancoDados::central();$u=(int)$_SESSION['usuario_id'];$o=(int)($_SESSION['organizacao_id']??0);
 switch($str('acao')){
 case 'abrir':Caixas::abrir($c,$u,$o,$e,$int('conta'),$str('valor'));break;
 case 'movimentar':Caixas::movimentar($c,$u,$o,$e,$int('caixa'),$str('tipo'),$str('valor'),$str('motivo'),$str('chave'),$int('contrapartida'));break;
 case 'fechar':if(($_POST['confirmar']??null)!=='1')throw new DomainException('Confirme o encerramento.');Caixas::fechar($c,$u,$o,$e,$int('caixa'),$str('valor'));break;
 default:throw new DomainException('Operação inválida.');
 }
 $_SESSION['mensagem_caixa']='Operação registrada.';
 }catch(DomainException $x){$_SESSION['mensagem_caixa']=$x->getMessage();}catch(Throwable $x){$_SESSION['mensagem_caixa']='Não foi possível registrar a operação.';}
 ir('/vendas/caixas'.($e?'?empresa='.$e:''));
});
