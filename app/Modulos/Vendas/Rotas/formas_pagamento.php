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
 $ids=array_map('intval',array_column($emp,'id'));
 if(!$ids)throw new DomainException('Empresa não autorizada.');
 $esc=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
 $empresa=$_GET['empresa']??'';
 if(!is_string($empresa)||($empresa!==''&&!in_array(filter_var($empresa,FILTER_VALIDATE_INT),$ids,true)))throw new DomainException('Empresa não autorizada.');
 $h='';
 if(isset($_SESSION['mensagem_formas'])){$h.='<p>'.$esc($_SESSION['mensagem_formas']).'</p>';unset($_SESSION['mensagem_formas']);}
 if(!isset($_GET['editar'])&&!isset($_GET['novo'])){
 $busca=$_GET['busca']??'';$estado=$_GET['situacao']??'';
 $pg=filter_var($_GET['pagina']??1,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>100000]]);
 if($pg===false||!is_string($busca)||!mb_check_encoding($busca,'UTF-8')||mb_strlen($busca)>120||!in_array($estado,['','0','1'],true))throw new DomainException('Filtro inválido.');
 $sel=$empresa===''?$ids:[(int)$empresa];$args=$sel;
 $where=' WHERE empresa_id IN ('.implode(',',array_fill(0,count($sel),'?')).')';
 if(trim($busca)!==''){$where.=' AND CONVERT(nome USING utf8mb4) COLLATE utf8mb4_unicode_ci LIKE CONCAT(CHAR(37),REPLACE(REPLACE(REPLACE(CONVERT(? USING utf8mb4),CHAR(33),CHAR(33,33)),CHAR(37),CHAR(33,37)),CHAR(95),CHAR(33,95)),CHAR(37)) COLLATE utf8mb4_unicode_ci ESCAPE CHAR(33)';$args[]=trim($busca);}
 if($estado!==''){$where.=' AND ativo=?';$args[]=(int)$estado;}
 $q=$db->prepare('SELECT COUNT(*) FROM vendas_formas_pagamento'.$where);$q->execute($args);$total=(int)$q->fetchColumn();
 $ultima=max(1,(int)ceil($total/50));$pg=min($pg,$ultima);
 $q=$db->prepare('SELECT id,empresa_id,nome,modalidade,ativo FROM vendas_formas_pagamento'.$where.' ORDER BY nome,id,empresa_id LIMIT 50 OFFSET '.(($pg-1)*50));$q->execute($args);$rows=$q->fetchAll(PDO::FETCH_ASSOC);
 $nomes=array_column($emp,'nome','id');
 $h.='<div class="ui-cadastro"><div class="ui-acoes">'.(count($ids)===1?'<a class="ui-acao ui-novo" href="/cadastros/formas-pagamento?novo=1&amp;empresa='.$ids[0].'">+ Nova forma de pagamento</a>':'<button type="button" class="ui-acao ui-novo" data-ui-painel aria-controls="formas-nova" aria-expanded="false">+ Nova forma de pagamento</button>').'<button type="button" class="ui-acao" data-ui-painel aria-controls="formas-filtro" aria-expanded="false">Filtrar</button><a class="ui-acao" href="/cadastros/formas-pagamento">Limpar filtros</a></div>';
 $opcoes=static function(string $atual)use($emp,$esc):string{$h='';foreach($emp as $x)$h.='<option value="'.(int)$x['id'].'"'.((string)$x['id']===$atual?' selected':'').'>'.$esc($x['nome']).'</option>';return $h;};
 if(count($ids)>1)$h.='<section id="formas-nova" class="ui-painel"><form method="get"><input type="hidden" name="novo" value="1"><label>Empresa responsável<select name="empresa" required><option value="">Selecione</option>'.$opcoes('').'</select></label><button>Continuar</button></form></section>';
 $h.='<section id="formas-filtro" class="ui-painel ui-filtros"><form method="get"><label>Nome<input name="busca" maxlength="120" value="'.$esc($busca).'"></label>';
 if(count($ids)>1)$h.='<label>Empresa<select name="empresa"><option value="">Todas</option>'.$opcoes($empresa).'</select></label>';
 $h.='<label>Situação<select name="situacao">';foreach([''=>'Todas','1'=>'Ativa','0'=>'Inativa'] as $v=>$l)$h.='<option value="'.$v.'"'.((string)$v===$estado?' selected':'').'>'.$l.'</option>';
 $h.='</select></label><button>Aplicar filtros</button></form></section><p class="ui-listagem-info">Exibindo '.($total?($pg-1)*50+1:0).'–'.(($pg-1)*50+count($rows)).' de '.$total.' registros</p><div class="ui-listagem"><table><thead><tr><th>Empresa</th><th>Nome</th><th>Modalidade</th><th>Situação</th><th>Ações</th></tr></thead><tbody>';
 foreach($rows as $f)$h.='<tr><td>'.$esc($nomes[$f['empresa_id']]).'</td><td>'.$esc($f['nome']).'</td><td>'.$esc($f['modalidade']).'</td><td>'.($f['ativo']?'Ativa':'Inativa').'</td><td><a href="/cadastros/formas-pagamento?empresa='.(int)$f['empresa_id'].'&amp;editar='.(int)$f['id'].'">Editar</a></td></tr>';
 if(!$rows)$h.='<tr><td colspan="5">Nenhum registro encontrado.</td></tr>';
 $h.='</tbody></table></div>';
 foreach([$pg-1=>'Anterior',$pg+1=>'Próxima'] as $n=>$l)if($n>=1&&$n<=$ultima)$h.='<a class="ui-acao" href="/cadastros/formas-pagamento?'.$esc(http_build_query(['empresa'=>$empresa,'busca'=>$busca,'situacao'=>$estado,'pagina'=>$n])).'">'.$l.'</a> ';
 pagina('Formas de pagamento',$h.'</div>');return;
 }
 if(isset($_GET['editar'],$_GET['novo']))throw new DomainException('Operação inválida.');
 $e=$empresa===''?(count($ids)===1?$ids[0]:0):(int)$empresa;
 if(!in_array($e,$ids,true))throw new DomainException('Informe a empresa responsável.');
 $h.='<p>Empresa: '.$esc(array_column($emp,'nome','id')[$e]).'</p>';
 $s=$db->prepare('SELECT id,nome,ativa FROM contas_financeiras WHERE empresa_id=? ORDER BY nome,id');$s->execute([$e]);$contas=$s->fetchAll(PDO::FETCH_ASSOC);
 $formas=[];
 $codigo=filter_var($_GET['editar']??0,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
 if($codigo===false)throw new DomainException('Código inválido.');
 if($codigo){$q=$db->prepare('SELECT * FROM vendas_formas_pagamento WHERE empresa_id=? AND id=?');$q->execute([$e,$codigo]);$formas=$q->fetchAll(PDO::FETCH_ASSOC);}
 $selecionadas=$codigo?$formas:[['id'=>0,'nome'=>'','modalidade'=>'PIX','conta_id'=>null,'ativo'=>1]];
 if(!$selecionadas)throw new DomainException('Forma de pagamento indisponível.');
 $h.='<div class="ui-cadastro">';
 foreach($selecionadas as $f){
 $h.='<section class="ui-painel"'.(!$codigo&&!isset($_GET['novo'])?' hidden':'').'>';
 $h.='<form method="post"><fieldset><legend>'.$esc($f['id']?$f['nome']:'Novo cadastro').'</legend><input type="hidden" name="csrf" value="'.$esc(ProtecaoCsrf::token()).'"><input type="hidden" name="empresa" value="'.$e.'"><input type="hidden" name="id" value="'.(int)$f['id'].'"><label>Nome<input name="nome" maxlength="120" required value="'.$esc($f['nome']).'"></label><label>Modalidade<select name="modalidade">';
 foreach(FormasPagamento::MODALIDADES as $m)$h.='<option'.($m===$f['modalidade']?' selected':'').'>'.$esc($m).'</option>';
 $h.='</select></label><label>Conta financeira<select name="conta"><option value="">Sem vínculo</option>';
 foreach($contas as $x)$h.='<option value="'.(int)$x['id'].'"'.((int)$x['id']===(int)$f['conta_id']?' selected':'').'>'.$esc($x['nome'].($x['ativa']?'':' (inativa)')).'</option>';
 $h.='</select></label><label>Situação<select name="ativo"><option value="1"'.($f['ativo']?' selected':'').'>Ativa</option><option value="0"'.(!$f['ativo']?' selected':'').'>Inativa</option></select></label><div class="ui-acoes ui-rodape-formulario"><button class="ui-acao ui-novo">Salvar</button></div></fieldset></form><a href="/cadastros/formas-pagamento?empresa='.$e.'">Cancelar</a></section>';
 }
 $h.='</div>';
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
 ir('/cadastros/formas-pagamento');
});
