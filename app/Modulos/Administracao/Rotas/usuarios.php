<?php
use Fulcrum\Modulos\Administracao\Servicos\UsuariosMaster;
use Fulcrum\Nucleo\LimitesUsuarios;
use Fulcrum\Modulos\Administracao\Servicos\PerfisOperacionais;
use Fulcrum\Modulos\Administracao\Servicos\PermissoesIndividuais;
$r->adicionar('GET','/cadastros/usuarios',static function():void{
 if(!\Fulcrum\Nucleo\Autenticacao::autenticado())ir('/login');
 try{
  $c=\Fulcrum\Nucleo\BancoDados::central();$u=(int)$_SESSION['usuario_id'];$o=(int)($_SESSION['organizacao_id']??0);
  $busca=$_GET['busca']??'';$situacao=$_GET['situacao']??'';$pg=filter_var($_GET['pagina']??1,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>100000]]);
  if(!is_string($busca)||!is_string($situacao)||$pg===false)throw new DomainException('Filtro inválido.');
  $p=UsuariosMaster::paginar($c,$u,$o,$busca,$situacao,$pg);$lista=$p['registros'];$pg=$p['pagina'];$lim=LimitesUsuarios::consultar($c,$o);
  $e=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
  $csrf=$e(\Fulcrum\Nucleo\ProtecaoCsrf::token());
  $h='<div class="ui-cadastro"><section class="painel"><h2>Plano '.$e($lim['plano']).'</h2><p>Usuários utilizados: '.$lim['utilizados'].' de '.$lim['limite'].' — vagas disponíveis: '.$lim['disponiveis'].'</p></section>';
  if(isset($_SESSION['usuarios_mensagem'])){$h.='<p role="status">'.$e($_SESSION['usuarios_mensagem']).'</p>';unset($_SESSION['usuarios_mensagem']);}
  $h.='<div class="ui-acoes">'.($lim['disponiveis']>0?'<button type="button" class="ui-acao ui-novo" data-ui-painel aria-controls="usuario-novo" aria-expanded="false">+ Novo usuário</button>':'').'<button type="button" class="ui-acao" data-ui-painel aria-controls="usuario-filtros" aria-expanded="false">Filtrar</button><a class="ui-acao" href="/cadastros/usuarios">Limpar filtros</a></div><section id="usuario-filtros" class="ui-painel ui-filtros"><form method="get" action="/cadastros/usuarios"><label>Nome ou e-mail<input name="busca" maxlength="190" value="'.$e($busca).'"></label><label>Situação<select name="situacao"><option value="">Todas</option><option value="1"'.($situacao==='1'?' selected':'').'>Ativo</option><option value="0"'.($situacao==='0'?' selected':'').'>Inativo</option></select></label><button>Aplicar filtros</button></form></section>';
  if($lim['disponiveis']>0)$h.='<section id="usuario-novo" class="ui-painel"><h2>Novo usuário</h2><form method="post" action="/cadastros/usuarios"><input type="hidden" name="csrf" value="'.$csrf.'"><input type="hidden" name="acao" value="criar"><label>Nome<input name="nome" required maxlength="180"></label><label>E-mail<input name="email" type="email" required maxlength="190"></label><label>Senha inicial<input name="senha" type="password" required minlength="12" maxlength="72" autocomplete="new-password"></label><button>Cadastrar</button><button type="button" class="ui-acao" data-ui-fechar>Cancelar</button></form></section>';
  $h.='<section class="painel"><h2>Usuários da organização</h2><div id="usuario-lista" class="tabela-rolagem ui-listagem"><table><thead><tr><th>Nome</th><th>E-mail</th><th>Tipo</th><th>Situação</th><th>Ações</th></tr></thead><tbody>';
  if(!$lista)$h.='<tr><td colspan="5">Nenhum usuário encontrado nesta página.</td></tr>';
  foreach($lista as $v){
   $ativo=(bool)$v['ativo']&&(bool)$v['identidade_ativa'];$h.='<tr><td>'.$e($v['nome']).'</td><td>'.$e($v['email']).'</td><td>'.($v['administrador']?'Master':'Operacional').'</td><td>'.($ativo?'Ativo':'Inativo').'</td><td>';
   if(!$v['administrador']&&$v['identidade_ativa'])$h.='<form method="post" action="/cadastros/usuarios"><input type="hidden" name="csrf" value="'.$csrf.'"><input type="hidden" name="acao" value="estado"><input type="hidden" name="id" value="'.(int)$v['id'].'"><input type="hidden" name="ativo" value="'.($ativo?'0':'1').'"><button'.(!$ativo&&$lim['disponiveis']===0?' disabled':'').'>'.($ativo?'Inativar':'Reativar').'</button></form>';
   if(!$v['administrador']&&$ativo)$h.=' <a href="/cadastros/usuarios?configurar='.(int)$v['id'].'">Empresas e perfis</a>';
   if(!$v['administrador'])$h.=' <a href="/cadastros/usuarios?editar='.(int)$v['id'].'">Editar</a>';
   $h.='</td></tr>';
  }
  $h.='</tbody></table></div>';$h.='<p>Total: '.$p['total'].' usuários · Página '.$pg.' de '.max(1,(int)ceil($p['total']/50)).'</p>';foreach([$pg-1=>'Anterior',$pg+1=>'Próxima'] as $n=>$rotulo)if($n>=1&&$n<=ceil($p['total']/50))$h.='<a class="ui-acao" href="/cadastros/usuarios?'.$e(http_build_query(['busca'=>$busca,'situacao'=>$situacao,'pagina'=>$n])).'">'.$rotulo.'</a> ';
  $h.='</section>';
  if(isset($_GET['auditoria'])){
   $a=\Fulcrum\Modulos\Administracao\Servicos\AuditoriaAdministrativa::class;
   $acao=$_GET['operacao']??'';$inicio=$_GET['inicio']??'';$fim=$_GET['fim']??'';
   $autor=filter_var($_GET['autor']??0,FILTER_VALIDATE_INT);$antes=filter_var($_GET['antes']??0,FILTER_VALIDATE_INT);
   $empresaAud=filter_var($_GET['empresa_auditoria']??0,FILTER_VALIDATE_INT);$alvoAud=filter_var($_GET['alvo_auditoria']??0,FILTER_VALIDATE_INT);
   if(!is_string($acao)||!is_string($inicio)||!is_string($fim)||$autor===false||$antes===false||$empresaAud===false||$alvoAud===false)throw new DomainException('Filtro inválido.');
   $registros=$a::consultar($c,$u,$o,$acao,$autor,$inicio,$fim,$antes,$empresaAud,$alvoAud);
   $h='<div class="ui-cadastro"><div class="ui-acoes"><button type="button" class="ui-acao" data-ui-painel aria-controls="auditoria-filtros" aria-expanded="false">Filtrar</button><a class="ui-acao" href="/cadastros/usuarios?auditoria=1">Limpar filtros</a></div><section id="auditoria-filtros" class="ui-painel ui-filtros"><form method="get"><input type="hidden" name="auditoria" value="1"><label>Operação<select name="operacao"><option value="">Todas</option>';
   foreach($a::ACOES as $op)$h.='<option value="'.$e($op).'"'.($op===$acao?' selected':'').'>'.$e($op).'</option>';
   $h.='</select></label><label>ID do responsável<input type="number" min="0" name="autor" value="'.$autor.'"></label><label>ID da empresa (0 = todas)<input type="number" min="0" name="empresa_auditoria" value="'.$empresaAud.'"></label><label>ID do usuário afetado (0 = todos)<input type="number" min="0" name="alvo_auditoria" value="'.$alvoAud.'"></label><label>Início<input type="date" name="inicio" value="'.$e($inicio).'"></label><label>Fim<input type="date" name="fim" value="'.$e($fim).'"></label><button>Aplicar filtros</button></form></section><section class="painel"><div class="tabela-rolagem ui-listagem"><table><thead><tr><th>Data</th><th>Responsável</th><th>Operação</th><th>Detalhes</th></tr></thead><tbody>';
   if(!$registros)$h.='<tr><td colspan="4">Nenhum evento encontrado.</td></tr>';
   foreach($registros as $reg)$h.='<tr><td>'.$e(\Fulcrum\Nucleo\Formato::data($reg['criado_em'])).'</td><td>'.$e($reg['usuario_id']).'</td><td>'.$e($reg['acao']).'</td><td>'.$e($reg['detalhes']).'</td></tr>';
   $h.='</tbody></table></div>';
   if(count($registros)===100)$h.='<a href="/cadastros/usuarios?'.$e(http_build_query(['auditoria'=>1,'operacao'=>$acao,'autor'=>$autor,'inicio'=>$inicio,'fim'=>$fim,'empresa_auditoria'=>$empresaAud,'alvo_auditoria'=>$alvoAud,'antes'=>(int)end($registros)['id']])).'">Próxima página</a>';
   $h.='</section>';
  }
  if(isset($_GET['auditoria'])){pagina('Auditoria administrativa',$h.'</div>');return;}
  if(isset($_GET['modelos'])){
   $h='<div class="ui-cadastro">';
   if(isset($_SESSION['usuarios_mensagem'])){$h.='<p role="status">'.$e($_SESSION['usuarios_mensagem']).'</p>';unset($_SESSION['usuarios_mensagem']);}
   $id=filter_var($_GET['modelos'],FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);if($id===false)throw new DomainException('Perfil inválido.');
   $perfil=$id?PerfisOperacionais::consultar($c,$u,$o,$id):['nome'=>'','permissoes'=>[]];
   $h.='<div class="ui-acoes"><a class="ui-acao ui-novo" href="/cadastros/usuarios?modelos=0&amp;novo=1">+ Novo perfil</a></div><section class="painel"><div class="ui-listagem"><table><thead><tr><th>Perfil</th><th>Ações</th></tr></thead><tbody>';
   $perfis=PerfisOperacionais::listar($c,$u,$o);foreach($perfis as $p)$h.='<tr><td>'.$e($p['nome']).'</td><td><a href="/cadastros/usuarios?modelos='.(int)$p['id'].'">Editar</a></td></tr>';if(!$perfis)$h.='<tr><td colspan="2">Nenhum perfil encontrado.</td></tr>';$h.='</tbody></table></div></section>';
   if(!$id&&!isset($_GET['novo'])){pagina('Modelos de perfis',$h.'</div>');return;}
   $h.='<section class="painel">';
   $h.='<form method="post" action="/cadastros/usuarios"><input type="hidden" name="csrf" value="'.$csrf.'"><input type="hidden" name="acao" value="modelo"><input type="hidden" name="id" value="'.$id.'"><label>Nome do perfil<input name="nome" maxlength="100" required value="'.$e($perfil['nome']).'"></label><p>Alterações afetam todos os usuários que herdam este perfil.</p>';
   foreach(PermissoesIndividuais::CATALOGO as $grupo=>$acoes){$h.='<fieldset><legend>'.$e($grupo).'</legend>';foreach($acoes as $p=>$nome)$h.='<label><input type="checkbox" name="permissoes[]" value="'.$e($p).'"'.(in_array($p,$perfil['permissoes'],true)?' checked':'').'>'.$e($nome).'</label>';$h.='</fieldset>';}
   $h.='<div class="ui-acoes ui-rodape-formulario"><button class="ui-acao ui-novo">Salvar perfil</button></div><a class="ui-acao" href="/cadastros/usuarios?modelos=0">Cancelar</a></form></section>';pagina('Modelos de perfis',$h.'</div>');return;
  }
  if(isset($_GET['editar'])){
   $id=filter_var($_GET['editar'],FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);if(!$id)throw new DomainException('Usuário inválido.');
   $q=$c->prepare('SELECT u.nome,u.email FROM usuarios u JOIN usuarios_organizacoes v ON v.usuario_id=u.id WHERE u.id=? AND v.organizacao_id=? AND v.administrador=0 AND u.administrador_plataforma=0');$q->execute([$id,$o]);$v=$q->fetch(PDO::FETCH_ASSOC);if(!$v)throw new DomainException('Usuário indisponível.');
   $h.='<section class="painel"><h2>Editar usuário</h2><form method="post" action="/cadastros/usuarios"><input type="hidden" name="csrf" value="'.$csrf.'"><input type="hidden" name="acao" value="editar"><input type="hidden" name="id" value="'.$id.'"><label>Nome<input name="nome" required maxlength="180" value="'.$e($v['nome']).'"></label><label>E-mail<input name="email" type="email" required maxlength="190" value="'.$e($v['email']).'"></label><div class="ui-acoes ui-rodape-formulario"><button class="ui-acao ui-novo">Salvar alterações</button></div></form></section>';
  }
  if(isset($_GET['configurar'])){
   $alvo=filter_var($_GET['configurar'],FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
   $q=$c->prepare('SELECT u.nome FROM usuarios_organizacoes v JOIN usuarios u ON u.id=v.usuario_id WHERE v.organizacao_id=? AND v.usuario_id=? AND v.ativo=1 AND v.administrador=0 AND u.ativo=1');$q->execute([$o,$alvo]);$nome=$q->fetchColumn();if(!$nome)throw new DomainException('Usuário indisponível.');
   $db=\Fulcrum\Nucleo\ContextoEmpresa::banco($c,$u,$o);
   $empresas=$db->query('SELECT id,nome FROM empresas WHERE ativa=1 ORDER BY nome')->fetchAll(PDO::FETCH_ASSOC);
   $perfis=$db->query('SELECT id,nome FROM perfis ORDER BY nome')->fetchAll(PDO::FETCH_ASSOC);
   $q=$db->prepare('SELECT empresa_id,perfil_id FROM usuarios_empresas_perfis WHERE usuario_id=?');$q->execute([$alvo]);$atuais=[];foreach($q->fetchAll(PDO::FETCH_ASSOC) as $v)$atuais[(int)$v['empresa_id']][]=(int)$v['perfil_id'];
   $q=$db->prepare('SELECT empresa_id FROM usuarios_empresas WHERE usuario_id=? AND ativo=1');$q->execute([$alvo]);$vinculos=array_map('intval',$q->fetchAll(PDO::FETCH_COLUMN));
   $h.='<section class="painel"><h2>Empresas e perfis — '.$e($nome).'</h2>';
   foreach($empresas as $emp){
    $id=(int)$emp['id'];$h.='<form method="post" action="/cadastros/usuarios"><input type="hidden" name="csrf" value="'.$csrf.'"><input type="hidden" name="acao" value="vincular"><input type="hidden" name="id" value="'.$alvo.'"><input type="hidden" name="empresa" value="'.$id.'"><h3>'.$e($emp['nome']).'</h3><p>'.(in_array($id,$vinculos,true)?'Vinculado':'Sem vínculo ativo').'</p>';
    foreach($perfis as $p)$h.='<label><input type="checkbox" name="perfis[]" value="'.(int)$p['id'].'"'.(in_array((int)$p['id'],$atuais[$id]??[],true)?' checked':'').'>'.$e($p['nome']).'</label>';
    $h.='<div class="ui-acoes ui-rodape-formulario"><button class="ui-acao ui-novo">Salvar vínculo e perfis</button></div></form>';
    if(in_array($id,$vinculos,true))$h.='<form method="post" action="/cadastros/usuarios"><input type="hidden" name="csrf" value="'.$csrf.'"><input type="hidden" name="acao" value="desvincular"><input type="hidden" name="id" value="'.$alvo.'"><input type="hidden" name="empresa" value="'.$id.'"><p>Revogar remove os perfis e permissões individuais desta empresa. Um novo vínculo exige nova configuração.</p><label><input type="checkbox" required> Confirmo a revogação do acesso</label><button>Revogar acesso à empresa</button></form>';
    if(in_array($id,$vinculos,true)&&\Fulcrum\Nucleo\Ambiente::obter('PERMISSOES_INDIVIDUAIS_HABILITADAS','false')==='true')$h.='<a href="/cadastros/usuarios?configurar='.$alvo.'&amp;permissoes='.$id.'">Permissões individuais</a>';
   }
   $h.='</section>';
  }
  if(isset($_GET['permissoes'])){
   $alvo=filter_var($_GET['configurar']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);$empresa=filter_var($_GET['permissoes'],FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
   if(!$alvo||!$empresa)throw new DomainException('Dados inválidos.');
   $matriz=PermissoesIndividuais::consultar($c,$u,$o,$alvo,$empresa);
   $h.='<section class="painel"><h2>Permissões individuais</h2><p>Herdar utiliza o perfil; permitir ou negar substitui a regra do perfil.</p><form method="post" action="/cadastros/usuarios"><input type="hidden" name="csrf" value="'.$csrf.'"><input type="hidden" name="acao" value="permissoes"><input type="hidden" name="id" value="'.$alvo.'"><input type="hidden" name="empresa" value="'.$empresa.'">';
   foreach($matriz as $grupo=>$acoes){
    $h.='<fieldset><legend>'.$e($grupo).'</legend>';
    foreach($acoes as $p=>$v){
     $h.='<label>'.$e($v['nome']).' — '.($v['efetiva']?'Permitido':'Bloqueado').'<select name="estados['.$e($p).']">';
     foreach(['HERDAR'=>'Herdar perfil','PERMITIR'=>'Permitir','NEGAR'=>'Negar'] as $k=>$rotulo)$h.='<option value="'.$k.'"'.($v['estado']===$k?' selected':'').'>'.$rotulo.'</option>';
     $h.='</select></label>';
    }
    $h.='</fieldset>';
   }
   $h.='<button name="modo" value="individual">Salvar permissões</button><button name="modo" value="PERMITIR">Liberar todas</button><button name="modo" value="NEGAR">Bloquear todas</button><button name="modo" value="HERDAR">Restaurar perfil</button></form></section>';
  }
  pagina('Usuários',$h.'</div>');
 }catch(DomainException $x){http_response_code(403);pagina('Acesso indisponível','<p>'.htmlspecialchars($x->getMessage(),ENT_QUOTES,'UTF-8').'</p>');}catch(Throwable $x){http_response_code(503);pagina('Serviço indisponível','<p>Tente novamente.</p>');}
});
$r->adicionar('POST','/cadastros/usuarios',static function():void{
 if(!\Fulcrum\Nucleo\Autenticacao::autenticado()){http_response_code(401);return;}
 if(!\Fulcrum\Nucleo\ProtecaoCsrf::validar(is_string($_POST['csrf']??null)?$_POST['csrf']:null)){http_response_code(403);return;}
 try{
  $c=\Fulcrum\Nucleo\BancoDados::central();$u=(int)$_SESSION['usuario_id'];$o=(int)($_SESSION['organizacao_id']??0);
  if(($_POST['acao']??null)==='criar'){
   foreach(['nome','email','senha'] as $k)if(!is_string($_POST[$k]??null))throw new DomainException('Dados inválidos.');
   UsuariosMaster::criar($c,$u,$o,$_POST['nome'],$_POST['email'],$_POST['senha']);
  }elseif(($_POST['acao']??null)==='modelo'){
   $id=filter_var($_POST['id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);$permissoes=$_POST['permissoes']??[];
   if($id===false||!is_string($_POST['nome']??null)||!is_array($permissoes)||count($permissoes)>100)throw new DomainException('Dados inválidos.');
   $id=PerfisOperacionais::salvar($c,$u,$o,$id,$_POST['nome'],$permissoes);
   $_SESSION['usuarios_mensagem']='Perfil atualizado.';ir('/cadastros/usuarios?modelos='.$id);
  }elseif(($_POST['acao']??null)==='editar'){
   $id=filter_var($_POST['id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
   if(!$id||!is_string($_POST['nome']??null)||!is_string($_POST['email']??null))throw new DomainException('Dados inválidos.');
   UsuariosMaster::editar($c,$u,$o,$id,$_POST['nome'],$_POST['email']);
  }elseif(($_POST['acao']??null)==='estado'){
   $id=filter_var($_POST['id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);if(!$id||!in_array($_POST['ativo']??null,['0','1'],true))throw new DomainException('Dados inválidos.');
   UsuariosMaster::alterarEstado($c,$u,$o,$id,$_POST['ativo']==='1');
  }elseif(($_POST['acao']??null)==='vincular'){
   $id=filter_var($_POST['id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);$empresa=filter_var($_POST['empresa']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);$perfis=$_POST['perfis']??[];
   if(!$id||!$empresa||!is_array($perfis)||count($perfis)>100)throw new DomainException('Dados inválidos.');
   $ids=[];foreach($perfis as $p){$n=filter_var($p,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);if(!$n)throw new DomainException('Perfil inválido.');$ids[]=$n;}
   UsuariosMaster::vincularEmpresa($c,$u,$o,$id,$empresa,$ids);
   $_SESSION['usuarios_mensagem']='Vínculo e perfis atualizados.';ir('/cadastros/usuarios?configurar='.$id);
  }elseif(($_POST['acao']??null)==='desvincular'){
   $id=filter_var($_POST['id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);$empresa=filter_var($_POST['empresa']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
   if(!$id||!$empresa)throw new DomainException('Dados inválidos.');
   UsuariosMaster::desvincularEmpresa($c,$u,$o,$id,$empresa);
   $_SESSION['usuarios_mensagem']='Acesso à empresa revogado.';ir('/cadastros/usuarios?configurar='.$id);
  }elseif(($_POST['acao']??null)==='permissoes'){
   $id=filter_var($_POST['id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);$empresa=filter_var($_POST['empresa']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);$modo=$_POST['modo']??'individual';$estados=$_POST['estados']??[];
   if(!$id||!$empresa||!is_array($estados)||!in_array($modo,['individual','HERDAR','PERMITIR','NEGAR'],true))throw new DomainException('Dados inválidos.');
   if($modo!=='individual'){$estados=[];foreach(PermissoesIndividuais::CATALOGO as $acoes)foreach($acoes as $p=>$rotulo)$estados[$p]=$modo;}
   PermissoesIndividuais::salvar($c,$u,$o,$id,$empresa,$estados);
   $_SESSION['usuarios_mensagem']='Permissões atualizadas.';ir('/cadastros/usuarios?configurar='.$id.'&permissoes='.$empresa);
  }else throw new DomainException('Operação inválida.');
  $_SESSION['usuarios_mensagem']='Operação concluída.';ir('/cadastros/usuarios');
 }catch(DomainException $x){http_response_code(403);pagina('Operação recusada','<p>'.htmlspecialchars($x->getMessage(),ENT_QUOTES,'UTF-8').'</p><a href="/cadastros/usuarios">Voltar</a>');}catch(Throwable $x){http_response_code(409);pagina('Operação não concluída','<a href="/cadastros/usuarios">Voltar</a>');}
});
