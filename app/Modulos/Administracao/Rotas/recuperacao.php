<?php
declare(strict_types=1);
use Fulcrum\Nucleo\{Ambiente,Autenticacao,BancoDados,ProtecaoCsrf,RecuperacaoSenha,Correio,LimiteRecuperacao};
if(Ambiente::obter('RECUPERACAO_HABILITADA','false')!=='true')return;
$r->adicionar('GET','/recuperar',static function():void{
 if(Autenticacao::autenticado())ir('/');
 pagina('Recuperar senha','<form method="post"><input type="hidden" name="csrf" value="'.ProtecaoCsrf::token().'"><label>E-mail<input type="email" name="email" maxlength="190" required></label><button>Enviar instruções</button></form>');
});
$r->adicionar('POST','/recuperar',static function():void{
 if(Autenticacao::autenticado())ir('/');
 if(!ProtecaoCsrf::validar(is_string($_POST['csrf']??null)?$_POST['csrf']:null)){http_response_code(403);return;}
 try{
  $db=BancoDados::central();$email=is_string($_POST['email']??null)?mb_strtolower(trim($_POST['email'])):'';
  $url=rtrim(Ambiente::obter('APP_URL'),'/');
  if(!preg_match('~^https://[a-zA-Z0-9.-]+(?::[0-9]+)?$~D',$url))throw new RuntimeException('Origem inválida.');
  if(LimiteRecuperacao::reservar($db,(string)($_SERVER['REMOTE_ADDR']??''))){
   $token=RecuperacaoSenha::emitir($db,$email);
   if($token!==null)Correio::enviar($email,'Fulcrum — recuperação de senha',"Redefina sua senha em até 30 minutos:\n".$url.'/redefinir?token='.$token."\nIgnore esta mensagem se não solicitou a recuperação.");
  }
 }catch(Throwable $e){error_log('[Fulcrum] Falha na solicitação de recuperação');}
 pagina('Solicitação recebida','<p>Se o endereço estiver cadastrado, você receberá as instruções.</p><a href="/login">Voltar</a>');
});
$r->adicionar('GET','/ativar',static function():void{
 header('Cache-Control: no-store');header('Referrer-Policy: no-referrer');
 if(Autenticacao::autenticado())ir('/');
 pagina('Ativar acesso','<form method="post"><input type="hidden" name="csrf" value="'.ProtecaoCsrf::token().'"><label>Token de ativação<input name="token" minlength="64" maxlength="64" pattern="[a-f0-9]{64}" autocomplete="off" required></label><button>Continuar</button></form>');
});
$r->adicionar('POST','/ativar',static function():void{
 header('Cache-Control: no-store');header('Referrer-Policy: no-referrer');
 if(Autenticacao::autenticado())ir('/');
 if(!ProtecaoCsrf::validar(is_string($_POST['csrf']??null)?$_POST['csrf']:null)){http_response_code(403);return;}
 $token=$_POST['token']??null;
 if(!is_string($token)||!preg_match('/^[a-f0-9]{64}$/D',$token)){http_response_code(400);pagina('Token inválido','<a href="/ativar">Tentar novamente</a>');return;}
 $_SESSION['token_recuperacao']=$token;ir('/redefinir/formulario');
});
$r->adicionar('GET','/redefinir',static function():void{
 header('Referrer-Policy: no-referrer');
 $token=is_string($_GET['token']??null)?$_GET['token']:'';
 if(!preg_match('/^[a-f0-9]{64}$/D',$token)){http_response_code(400);pagina('Link inválido','<a href="/recuperar">Solicitar novo link</a>');return;}
 $_SESSION['token_recuperacao']=$token;ir('/redefinir/formulario');
});
$r->adicionar('GET','/redefinir/formulario',static function():void{
 header('Referrer-Policy: no-referrer');
 if(!isset($_SESSION['token_recuperacao']))ir('/recuperar');
 pagina('Redefinir senha','<form method="post" action="/redefinir"><input type="hidden" name="csrf" value="'.ProtecaoCsrf::token().'"><label>Nova senha (mínimo 12 bytes)<input type="password" name="senha" autocomplete="new-password" minlength="12" required></label><label>Confirmar senha<input type="password" name="confirmacao" autocomplete="new-password" required></label><button>Redefinir</button></form>');
});
$r->adicionar('POST','/redefinir',static function():void{
 if(!ProtecaoCsrf::validar(is_string($_POST['csrf']??null)?$_POST['csrf']:null)){http_response_code(403);return;}
 try{
  $db=BancoDados::central();if(!LimiteRecuperacao::reservar($db,(string)($_SERVER['REMOTE_ADDR']??'')))throw new DomainException('Limite atingido.');
  $senha=$_POST['senha']??null;$token=$_SESSION['token_recuperacao']??null;
  if(!is_string($senha)||$senha!==($_POST['confirmacao']??null)||!is_string($token))throw new DomainException('Dados inválidos.');
  RecuperacaoSenha::redefinir($db,$token,$senha);
  unset($_SESSION['token_recuperacao']);\Fulcrum\Nucleo\Sessao::encerrar();ir('/login');
 }catch(Throwable $e){pagina('Redefinição não concluída','<p>Confira os dados ou solicite um novo link.</p><a href="/redefinir/formulario">Tentar novamente</a>');}
});
