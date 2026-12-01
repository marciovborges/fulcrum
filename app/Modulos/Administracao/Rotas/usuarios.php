<?php
use Fulcrum\Modulos\Administracao\Servicos\UsuariosMaster;
use Fulcrum\Nucleo\LimitesUsuarios;
$r->adicionar('GET','/cadastros/usuarios',static function():void{
 if(!\Fulcrum\Nucleo\Autenticacao::autenticado())ir('/login');
 try{
  $c=\Fulcrum\Nucleo\BancoDados::central();$u=(int)$_SESSION['usuario_id'];$o=(int)($_SESSION['organizacao_id']??0);
  $apos=filter_var($_GET['apos']??0,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);if($apos===false)throw new DomainException('Página inválida.');
  $lista=UsuariosMaster::listar($c,$u,$o,$apos);$lim=LimitesUsuarios::consultar($c,$o);
  $e=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
  $csrf=$e(\Fulcrum\Nucleo\ProtecaoCsrf::token());
  $h='<section class="painel"><h2>Plano '.$e($lim['plano']).'</h2><p>Usuários utilizados: '.$lim['utilizados'].' de '.$lim['limite'].' — vagas disponíveis: '.$lim['disponiveis'].'</p></section>';
  if(isset($_SESSION['usuarios_mensagem'])){$h.='<p role="status">'.$e($_SESSION['usuarios_mensagem']).'</p>';unset($_SESSION['usuarios_mensagem']);}
  if($lim['disponiveis']>0)$h.='<section class="painel"><h2>Novo usuário</h2><form method="post" action="/cadastros/usuarios"><input type="hidden" name="csrf" value="'.$csrf.'"><input type="hidden" name="acao" value="criar"><label>Nome<input name="nome" required maxlength="180"></label><label>E-mail<input name="email" type="email" required maxlength="190"></label><label>Senha inicial<input name="senha" type="password" required minlength="12" maxlength="72" autocomplete="new-password"></label><button>Cadastrar</button></form></section>';
  $h.='<section class="painel"><h2>Usuários da organização</h2><div class="tabela-rolagem"><table><thead><tr><th>Nome</th><th>E-mail</th><th>Tipo</th><th>Situação</th><th>Ações</th></tr></thead><tbody>';
  foreach($lista as $v){
   $ativo=(bool)$v['ativo']&&(bool)$v['identidade_ativa'];$h.='<tr><td>'.$e($v['nome']).'</td><td>'.$e($v['email']).'</td><td>'.($v['administrador']?'Master':'Operacional').'</td><td>'.($ativo?'Ativo':'Inativo').'</td><td>';
   if(!$v['administrador']&&$v['identidade_ativa'])$h.='<form method="post" action="/cadastros/usuarios"><input type="hidden" name="csrf" value="'.$csrf.'"><input type="hidden" name="acao" value="estado"><input type="hidden" name="id" value="'.(int)$v['id'].'"><input type="hidden" name="ativo" value="'.($ativo?'0':'1').'"><button'.(!$ativo&&$lim['disponiveis']===0?' disabled':'').'>'.($ativo?'Inativar':'Reativar').'</button></form>';
   $h.='</td></tr>';
  }
  $h.='</tbody></table></div>';if(count($lista)===100)$h.='<a href="/cadastros/usuarios?apos='.(int)end($lista)['id'].'">Próxima página</a>';
  pagina('Usuários',$h.'</section>');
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
  }elseif(($_POST['acao']??null)==='estado'){
   $id=filter_var($_POST['id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);if(!$id||!in_array($_POST['ativo']??null,['0','1'],true))throw new DomainException('Dados inválidos.');
   UsuariosMaster::alterarEstado($c,$u,$o,$id,$_POST['ativo']==='1');
  }else throw new DomainException('Operação inválida.');
  $_SESSION['usuarios_mensagem']='Operação concluída.';ir('/cadastros/usuarios');
 }catch(DomainException $x){http_response_code(403);pagina('Operação recusada','<p>'.htmlspecialchars($x->getMessage(),ENT_QUOTES,'UTF-8').'</p><a href="/cadastros/usuarios">Voltar</a>');}catch(Throwable $x){http_response_code(409);pagina('Operação não concluída','<a href="/cadastros/usuarios">Voltar</a>');}
});
