<?php
declare(strict_types=1);
use Fulcrum\Nucleo\{Autenticacao,BancoDados,ProtecaoCsrf,Ambiente,Permissoes};
use Fulcrum\Modulos\Financeiro\Servicos\CadastrosBasicos;
use Fulcrum\Modulos\Vendas\Servicos\FormasPagamento;
$r->adicionar('GET','/cadastros/formas-pagamento',static function():void{
 if(!Autenticacao::autenticado())ir('/login');
 if(Ambiente::obter('VENDAS_HABILITADAS','false')!=='true'){http_response_code(404);return;}
 try{
 $c=BancoDados::central();$u=(int)$_SESSION['usuario_id'];$o=(int)($_SESSION['organizacao_id']??0);
 [$db,$emp]=CadastrosBasicos::contexto($c,$u,$o,'cadastros.editar');
 $emp=array_values(array_filter($emp,fn($x)=>Permissoes::empresa($c,$u,$o,(int)$x['id'],'financeiro.editar')));
 $ids=array_map('intval',array_column($emp,'id'));$e=filter_var($_GET['empresa']??($ids[0]??0),FILTER_VALIDATE_INT);
 if(!in_array($e,$ids,true))throw new DomainException('Empresa não autorizada.');
 $esc=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
 $h='<form method="get"><label>Empresa<select name="empresa">';
 foreach($emp as $x)$h.='<option value="'.(int)$x['id'].'"'.((int)$x['id']===$e?' selected':'').'>'.$esc($x['nome']).'</option>';
 $h.='</select></label><button>Selecionar</button></form>';
 if(isset($_SESSION['mensagem_formas'])){$h.='<p>'.$esc($_SESSION['mensagem_formas']).'</p>';unset($_SESSION['mensagem_formas']);}
 $s=$db->prepare('SELECT id,nome,ativa FROM contas_financeiras WHERE empresa_id=? ORDER BY nome,id');$s->execute([$e]);$contas=$s->fetchAll(PDO::FETCH_ASSOC);
 $formas=FormasPagamento::listar($c,$u,$o,$e,false);
 $codigo=filter_var($_GET['editar']??0,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
 if($codigo===false)throw new DomainException('Código inválido.');
 $selecionadas=$codigo?array_values(array_filter($formas,static fn($f)=>(int)$f['id']===$codigo)):[['id'=>0,'nome'=>'','modalidade'=>'PIX','conta_id'=>null,'ativo'=>1]];
 if(!$selecionadas)throw new DomainException('Forma de pagamento indisponível.');
 $h.='<div class="ui-cadastro"><div class="ui-acoes"><a class="ui-acao ui-novo" href="/cadastros/formas-pagamento?empresa='.$e.'&amp;novo=1">+ Nova forma de pagamento</a><button type="button" class="ui-acao" data-ui-painel aria-controls="formas-filtro" aria-expanded="false">Filtrar</button><a class="ui-acao" href="/cadastros/formas-pagamento?empresa='.$e.'">Limpar filtros</a></div><section id="formas-filtro" class="ui-painel ui-filtros"><label>Pesquisar nesta listagem<input class="filtro-tabela" data-ui-busca aria-controls="formas-lista"></label></section>';
 foreach($selecionadas as $f){
 $h.='<section class="ui-painel"'.(!$codigo&&!isset($_GET['novo'])?' hidden':'').'>';
 $h.='<form method="post"><fieldset><legend>'.$esc($f['id']?$f['nome']:'Novo cadastro').'</legend><input type="hidden" name="csrf" value="'.$esc(ProtecaoCsrf::token()).'"><input type="hidden" name="empresa" value="'.$e.'"><input type="hidden" name="id" value="'.(int)$f['id'].'"><label>Nome<input name="nome" maxlength="120" required value="'.$esc($f['nome']).'"></label><label>Modalidade<select name="modalidade">';
 foreach(FormasPagamento::MODALIDADES as $m)$h.='<option'.($m===$f['modalidade']?' selected':'').'>'.$esc($m).'</option>';
 $h.='</select></label><label>Conta financeira<select name="conta"><option value="">Sem vínculo</option>';
 foreach($contas as $x)$h.='<option value="'.(int)$x['id'].'"'.((int)$x['id']===(int)$f['conta_id']?' selected':'').'>'.$esc($x['nome'].($x['ativa']?'':' (inativa)')).'</option>';
 $h.='</select></label><label>Situação<select name="ativo"><option value="1"'.($f['ativo']?' selected':'').'>Ativa</option><option value="0"'.(!$f['ativo']?' selected':'').'>Inativa</option></select></label><button>Salvar</button></fieldset></form><a href="/cadastros/formas-pagamento?empresa='.$e.'">Cancelar</a></section>';
 }
 $h.='<div class="ui-listagem" id="formas-lista"><table><thead><tr><th>Nome</th><th>Modalidade</th><th>Situação</th><th>Ações</th></tr></thead><tbody>';
 foreach($formas as $f)$h.='<tr><td>'.$esc($f['nome']).'</td><td>'.$esc($f['modalidade']).'</td><td>'.($f['ativo']?'Ativa':'Inativa').'</td><td><a href="/cadastros/formas-pagamento?empresa='.$e.'&amp;editar='.(int)$f['id'].'">Editar</a></td></tr>';
 $h.='</tbody></table></div></div>';
 pagina('Formas de pagamento',$h);
 }catch(DomainException $x){http_response_code(400);pagina('Formas de pagamento','<p>'.htmlspecialchars($x->getMessage(),ENT_QUOTES,'UTF-8').'</p>');}catch(Throwable $x){http_response_code(503);pagina('Formas de pagamento','<p>Consulta indisponível.</p>');}
});
$r->adicionar('POST','/cadastros/formas-pagamento',static function():void{
 if(!Autenticacao::autenticado())ir('/login');
 if(Ambiente::obter('VENDAS_HABILITADAS','false')!=='true'){http_response_code(404);return;}
 if(!ProtecaoCsrf::validar(is_string($_POST['csrf']??null)?$_POST['csrf']:null)){http_response_code(403);return;}
 $e=0;
 try{
 $e=filter_var($_POST['empresa']??null,FILTER_VALIDATE_INT);$id=filter_var($_POST['id']??null,FILTER_VALIDATE_INT);
 $conta=($_POST['conta']??null)===''?null:filter_var($_POST['conta']??null,FILTER_VALIDATE_INT);
 $nome=$_POST['nome']??null;$m=$_POST['modalidade']??null;$ativo=$_POST['ativo']??null;
 if(!$e||$e<1||$id===false||$id<0||($conta!==null&&(!$conta||$conta<1))||!is_string($nome)||!is_string($m)||!in_array($ativo,['0','1'],true))throw new DomainException('Dados inválidos.');
 FormasPagamento::salvar(BancoDados::central(),(int)$_SESSION['usuario_id'],(int)($_SESSION['organizacao_id']??0),$e,$id,$nome,$m,$conta,$ativo==='1');
 $_SESSION['mensagem_formas']='Forma de pagamento salva.';
 }catch(DomainException $x){$_SESSION['mensagem_formas']=$x->getMessage();}catch(Throwable $x){$_SESSION['mensagem_formas']='Não foi possível salvar.';}
 ir('/cadastros/formas-pagamento'.($e?'?empresa='.$e:''));
});
