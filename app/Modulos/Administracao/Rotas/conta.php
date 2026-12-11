<?php
declare(strict_types=1);
use Fulcrum\Nucleo\{Autenticacao,BancoDados,ProtecaoCsrf,MinhaConta,Totp,CofreMfa,LimiteLogin,Sessao,Ambiente};
$r->adicionar('GET','/minha-conta',static function():void{
 if(!Autenticacao::autenticado())ir('/login');
 $db=BancoDados::central();$q=$db->prepare('SELECT 1 FROM usuarios_mfa WHERE usuario_id=?');$q->execute([$_SESSION['usuario_id']]);$m=(bool)$q->fetchColumn();
 $csrf='<input type="hidden" name="csrf" value="'.ProtecaoCsrf::token().'">';
 $senha='<label>Senha atual<input type="password" name="senha" autocomplete="current-password" required></label>';
 $codigo='<label>Código autenticador<input name="codigo" inputmode="numeric" maxlength="6" required></label>';
 $q=$db->prepare('SELECT nome,email FROM usuarios WHERE id=? AND ativo=1');$q->execute([$_SESSION['usuario_id']]);$dados=$q->fetch(PDO::FETCH_ASSOC);if(!$dados){ir('/login');return;}
 $e=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
 $h='<section class="painel"><h2>Dados pessoais</h2><form method="post">'.$csrf.'<input type="hidden" name="acao" value="dados"><label>Nome<input name="nome" maxlength="180" required value="'.$e($dados['nome']).'"></label><label>E-mail<input name="email" type="email" maxlength="190" required value="'.$e($dados['email']).'"></label>'.$senha.($m?$codigo:'').'<p>Após salvar, entre novamente com seus dados atualizados.</p><div class="ui-acoes ui-rodape-formulario"><button class="ui-acao ui-novo">Salvar dados pessoais</button></div></form></section>';
 $h.='<section class="painel"><h2>Alterar senha</h2><form method="post">'.$csrf.'<input type="hidden" name="acao" value="senha">'.$senha.($m?$codigo:'').'<label>Nova senha<input type="password" name="nova" minlength="12" autocomplete="new-password" required></label><label>Confirme<input type="password" name="confirmacao" required></label><div class="ui-acoes ui-rodape-formulario"><button class="ui-acao ui-novo">Alterar senha</button></div></form></section>';
 $h.='<section class="painel"><h2>Autenticação multifator</h2>';
 if($m)$h.='<p>Ativa</p><form method="post">'.$csrf.'<input type="hidden" name="acao" value="desativar">'.$senha.$codigo.'<button>Desativar MFA</button></form>';
 elseif(Ambiente::obter('MFA_HABILITADA','false')==='true'){
  $s=Totp::gerarSegredo();$_SESSION['mfa_cadastro']=['segredo'=>CofreMfa::cifrar($s,$_SESSION['usuario_id']),'expira'=>time()+300];
  $h.='<p>Cadastre manualmente a chave abaixo no autenticador: TOTP, SHA1, 6 dígitos, 30 segundos.</p><p><code>'.Totp::base32($s).'</code></p><form method="post">'.$csrf.'<input type="hidden" name="acao" value="ativar">'.$senha.$codigo.'<div class="ui-acoes ui-rodape-formulario"><button class="ui-acao ui-novo">Ativar MFA</button></div></form>';
 }else $h.='<p>Ativação ainda indisponível.</p>';
 pagina('Minha conta',$h.'</section>');
});
$r->adicionar('POST','/minha-conta',static function():void{
 if(!Autenticacao::autenticado())ir('/login');
 if(!ProtecaoCsrf::validar(is_string($_POST['csrf']??null)?$_POST['csrf']:null)){http_response_code(403);return;}
 try{
  $db=BancoDados::central();$id=$_SESSION['usuario_id'];
  if(!LimiteLogin::reservar($db,(string)($_SERVER['REMOTE_ADDR']??''),'conta:'.$id))throw new DomainException('Limite atingido.');
  $v=static fn($k)=>is_string($_POST[$k]??null)?$_POST[$k]:'';
  $acao=$v('acao');$s='';
  if($acao==='senha'&&$v('nova')!==$v('confirmacao'))throw new DomainException('Senhas diferentes.');
  if($acao==='ativar'){
   $p=$_SESSION['mfa_cadastro']??null;
   if(Ambiente::obter('MFA_HABILITADA','false')!=='true'||!is_array($p)||$p['expira']<time())throw new DomainException('Cadastro expirado.');
   $s=CofreMfa::decifrar($p['segredo'],$id);
  }
  $codigos=MinhaConta::executar($db,$id,$_SESSION['versao_sessao'],$acao,$v('senha'),trim($v('codigo')),$v('nova'),$s,$v('nome'),$v('email'));
  Sessao::encerrar();
  if(!$codigos)ir('/login');
  pagina('Guarde seus códigos de recuperação','<p>Exibidos somente agora. Guarde em local seguro.</p><pre>'.implode("\n",$codigos).'</pre><a href="/login">Entrar novamente</a>');
 }catch(Throwable $e){pagina('Operação não concluída','<p>Confira os dados e tente novamente.</p><a href="/minha-conta">Voltar</a>');}
});
