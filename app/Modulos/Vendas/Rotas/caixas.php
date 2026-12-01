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
 $ids=array_map('intval',array_column($emp,'id'));$e=filter_var($_GET['empresa']??($ids[0]??0),FILTER_VALIDATE_INT);
 if(!in_array($e,$ids,true))throw new DomainException('Empresa não autorizada.');
 $esc=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
 $form=static fn($acao,$id=0)=>'<form method="post"><input type="hidden" name="csrf" value="'.$esc(ProtecaoCsrf::token()).'"><input type="hidden" name="empresa" value="'.$e.'"><input type="hidden" name="acao" value="'.$esc($acao).'"><input type="hidden" name="caixa" value="'.$id.'">';
 $h='<form method="get"><label>Empresa<select name="empresa">';
 foreach($emp as $x)$h.='<option value="'.(int)$x['id'].'"'.((int)$x['id']===$e?' selected':'').'>'.$esc($x['nome']).'</option>';
 $h.='</select></label><button>Selecionar</button></form>';
 if(isset($_SESSION['mensagem_caixa'])){$h.='<p>'.$esc($_SESSION['mensagem_caixa']).'</p>';unset($_SESSION['mensagem_caixa']);}
 $s=$db->prepare("SELECT id,nome FROM contas_financeiras WHERE empresa_id=? AND ativa=1 AND tipo='CAIXA' ORDER BY nome,id");$s->execute([$e]);
 $h.='<h3>Abrir caixa</h3>'.$form('abrir').'<label>Conta<select name="conta" required><option value="">Selecione</option>';
 foreach($s->fetchAll(PDO::FETCH_ASSOC) as $x)$h.='<option value="'.(int)$x['id'].'">'.$esc($x['nome']).'</option>';
 $h.='</select></label><label>Saldo inicial<input name="valor" type="number" min="0" step="0.01" required></label><button>Abrir</button></form>';
 $s=$db->prepare('SELECT c.*,f.nome FROM vendas_caixas c JOIN contas_financeiras f ON f.empresa_id=c.empresa_id AND f.id=c.conta_id WHERE c.empresa_id=? ORDER BY c.fechado_em IS NULL DESC,c.id DESC LIMIT 100');$s->execute([$e]);
 foreach($s->fetchAll(PDO::FETCH_ASSOC) as $x){
 $id=(int)$x['id'];$h.='<fieldset><legend>Caixa '.$id.' — '.$esc($x['nome']).'</legend><p>Operador: '.(int)$x['operador_id'].' | Abertura: '.$esc($x['aberto_em']).' | Saldo inicial: '.$esc($x['saldo_inicial']).'</p>';
 if($x['fechado_em']!==null){$h.='<p>Encerrado: '.$esc($x['fechado_em']).' | Esperado: '.$esc($x['saldo_esperado']).' | Informado: ' .$esc($x['saldo_informado']).'</p>';if($x['demonstrativo_fechamento']!==null){$hist=json_decode($x['demonstrativo_fechamento'],true,512,JSON_THROW_ON_ERROR);$h.='<h4>Demonstrativo no fechamento</h4>';foreach(['suprimentos'=>'Suprimentos','sangrias'=>'Sangrias','devolucoes'=>'Devoluções','divergencia'=>'Divergência'] as $k=>$nome)$h.='<p>'.$nome.': R$ '.number_format($hist[$k]/100,2,',','.').'</p>';foreach($hist['modalidades'] as $mod=>$valor)$h.='<p>'.$esc($mod).': R$ '.number_format($valor/100,2,',','.').'</p>';}else $h.='<p>Demonstrativo detalhado não registrado nesta sessão antiga.</p>';}
 elseif((int)$x['operador_id']===$u){
 $a=Caixas::conferir($c,$u,$o,$e,$id);
 foreach(['vendas'=>'Recebimentos líquidos','suprimentos'=>'Suprimentos','sangrias'=>'Sangrias','devolucoes'=>'Devoluções de sessões anteriores','esperado'=>'Saldo esperado'] as $k=>$nome)$h.='<p>'.$nome.': R$ '.number_format($a[$k]/100,2,',','.').'</p>';
 $h.='<h4>Vendas por modalidade</h4><p>Valores comerciais, não equivalem à liquidação bancária.</p>';foreach($a['modalidades'] as $mod=>$valor)$h.='<p>'.$esc($mod).': R$ '.number_format($valor/100,2,',','.').'</p>';
 $q=$db->prepare('SELECT id,nome FROM contas_financeiras WHERE empresa_id=? AND ativa=1 AND id<>? ORDER BY nome,id');$q->execute([$e,$x['conta_id']]);$op='<option value="">Selecione</option>';foreach($q->fetchAll(PDO::FETCH_ASSOC) as $conta)$op.='<option value="'.(int)$conta['id'].'">'.$esc($conta['nome']).'</option>';
 $h.=$form('movimentar',$id).'<input type="hidden" name="chave" value="'.bin2hex(random_bytes(32)).'"><label>Tipo<select name="tipo"><option>SUPRIMENTO</option><option>SANGRIA</option></select></label><label>Valor<input name="valor" type="number" min="0.01" step="0.01" required></label><label>Conta de origem (suprimento) ou destino (sangria)<select name="contrapartida" required>'.$op.'</select></label><label>Motivo<input name="motivo" maxlength="200" required></label><button>Registrar movimento</button></form>';
 $h.=$form('fechar',$id).'<label>Dinheiro contado<input name="valor" type="number" min="0" step="0.01" required></label><label><input type="checkbox" name="confirmar" value="1" required> Confirmo o encerramento</label><button>Fechar caixa</button></form>';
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
