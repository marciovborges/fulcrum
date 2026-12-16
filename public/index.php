<?php
declare(strict_types=1);
$raiz = dirname(__DIR__);
if (!is_file($raiz . '/bootstrap/iniciar.php')) {
    $raiz = dirname(__DIR__, 2) . '/fulcrum_app';
}
if (!is_file($raiz . '/bootstrap/iniciar.php')) {
    http_response_code(503);
    exit('Serviço indisponível.');
}
// Barreira anterior ao bootstrap, independente de banco e sessao.
$manutencao = $raiz . '/.manutencao';
$rotaSaude = ($_SERVER['REQUEST_METHOD'] ?? '') === 'GET'
    && parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) === '/saude';
// O descritor permanece aberto ate o encerramento da requisicao.
// Nunca remover ou substituir o arquivo de trava durante a operacao.
$travaRequisicao = null;
$bloqueado = false;
if (!$rotaSaude) {
    if (is_file($manutencao)) {
        $bloqueado = true;
    } else {
        $travaRequisicao = @fopen($raiz . '/.requisicoes.lock', 'c');
        $bloqueado = $travaRequisicao === false
            || !flock($travaRequisicao, LOCK_SH | LOCK_NB);
        clearstatcache(true, $manutencao);
        $bloqueado = $bloqueado || is_file($manutencao);
    }
}
if (!$rotaSaude && ($bloqueado || is_file($manutencao))) {
    http_response_code(503);
    header('Retry-After: 300');
    header('Cache-Control: no-store');
    header('Content-Type: text/html; charset=UTF-8');
    header('X-Content-Type-Options: nosniff');
    echo '<!doctype html><html lang="pt-BR"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Fulcrum</title><link rel="icon" type="image/svg+xml" href="/assets/favicon.svg"><main><h1>FULCRUM</h1><h2>Manutenção temporária</h2><p>Estamos realizando uma atualização. Tente novamente em alguns minutos.</p></main></html>';
    exit;
}
ini_set('display_errors','0');
require $raiz . '/bootstrap/iniciar.php';
\Fulcrum\Nucleo\Incidentes::iniciar();
use Fulcrum\Nucleo\Autenticacao;
use Fulcrum\Nucleo\Permissoes;
use Fulcrum\Modulos\Administracao\Servicos\Cadastros;
use Fulcrum\Nucleo\ContextoEmpresa;
use Fulcrum\Nucleo\BancoDados;
use Fulcrum\Nucleo\GerenciadorOrganizacoes;
use Fulcrum\Nucleo\ProtecaoCsrf;
use Fulcrum\Nucleo\Roteador;
use Fulcrum\Nucleo\Sessao;
Sessao::iniciar();
if (Autenticacao::autenticado()) {
    try {
        if (!Autenticacao::revalidar(BancoDados::central())) {
            Sessao::encerrar();
            header('Location: /login',true,303);
            exit;
        }
    } catch (Throwable $e) {
        error_log('[Fulcrum] Falha de revalidação de sessão');
        http_response_code(503);
        exit('Serviço indisponível.');
    }
}
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header("Content-Security-Policy: default-src 'self'; style-src 'self'; script-src 'self'; object-src 'none'; frame-ancestors 'none'");
function recurso(string $arquivo): string {
    $hash=is_file(__DIR__.$arquivo)?hash_file('sha256',__DIR__.$arquivo):false;
    return $arquivo.($hash?'?v='.substr($hash,0,16):'');
}
function pagina(string $titulo,string $conteudo): void {
    $usuario = htmlspecialchars((string)($_SESSION['usuario_nome'] ?? ''), ENT_QUOTES, 'UTF-8');
    $barra = Autenticacao::autenticado() ? '<span class="breadcrumb"> - Início / '.htmlspecialchars($titulo,ENT_QUOTES,'UTF-8').'</span>' : '';
    $logado=Autenticacao::autenticado();
    $contexto='';
    if($logado)try{
        $central=BancoDados::central();$uid=(int)$_SESSION['usuario_id'];$orgs=GerenciadorOrganizacoes::listar($central,$uid);
        $org=(int)($_SESSION['organizacao_id']??0);$nomes=array_column($orgs,'nome','id');$esc=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
        $csrf=$esc(ProtecaoCsrf::token());$emp=[];$sel=[];
        if(isset($nomes[$org])){$db=ContextoEmpresa::banco($central,$uid,$org);$emp=ContextoEmpresa::listar($db,$uid);$sel=ContextoEmpresa::atuais($db,$uid);}
        $contexto='<button type="button" class="menu-contexto" data-janela="contexto-empresarial" aria-haspopup="dialog">'.$esc($nomes[$org]??'Selecionar organização').'<small>'.count($sel).(count($sel)===1?' empresa selecionada':' empresas selecionadas').'</small></button><dialog id="contexto-empresarial" class="janela-sobreposta" aria-labelledby="contexto-titulo"><header class="janela-sobreposta-cabecalho"><h3 id="contexto-titulo">Contexto empresarial</h3><button type="button" class="janela-fechar" aria-label="Fechar">×</button></header><section class="janela-sobreposta-corpo">';
        if(count($orgs)>1||!isset($nomes[$org])){$contexto.='<form method="post" action="/organizacao/selecionar"><input type="hidden" name="csrf" value="'.$csrf.'"><label>Organização<select name="organizacao_id" required><option value="">Selecione</option>';foreach($orgs as $x)$contexto.='<option value="'.(int)$x['id'].'"'.((int)$x['id']===$org?' selected':'').'>'.$esc($x['nome']).'</option>';$contexto.='</select></label><button>Selecionar organização</button></form>';}
        else $contexto.='<p>'.$esc($nomes[$org]).'</p>';
        if($emp){$contexto.='<form id="selecao-empresas" method="post" action="/empresas/selecionar"><input type="hidden" name="csrf" value="'.$csrf.'">';foreach($emp as $x){$id=(int)$x['id'];$contexto.='<label class="empresa"><input type="checkbox" name="empresas[]" value="'.$id.'"'.(in_array($id,$sel,true)?' checked':'').'> '.$esc($x['nome']).'</label>';}$contexto.='<div class="acoes-selecao"><button type="button" id="selecionar-todas">Marcar todas</button><button type="button" id="limpar-selecao">Limpar</button></div><button>Aplicar seleção</button></form>';}
        else $contexto.='<p>Nenhuma empresa autorizada no contexto atual.</p>';
        $contexto.='</section></dialog>';
    }catch(Throwable $e){\Fulcrum\Nucleo\Incidentes::registrar('menu.contexto',$e);}
    $menu=$logado?'<aside class="lateral" id="menu-lateral"><a class="marca" href="/" aria-label="Fulcrum"><span class="marca-completa">FULCRUM</span><span class="marca-curta" aria-hidden="true">F</span></a><nav>'.\Fulcrum\Nucleo\Menu::renderizar().'<div class="menu-rodape"><a href="/minha-conta" class="menu-usuario" title="'.$usuario.'" aria-label="Usuário conectado: '.$usuario.'"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="10"/><circle cx="12" cy="9" r="3"/><path d="M5 19a7 7 0 0114 0"/></svg><span class="menu-usuario-nome">'.$usuario.'</span></a>'.$contexto.'</div><form class="menu-sair" method="post" action="/sair"><input type="hidden" name="csrf" value="'.ProtecaoCsrf::token().'"><button type="submit" title="Sair" aria-label="Sair"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 17l5-5-5-5m5 5H3m11-9h6v18h-6"/></svg><span class="menu-texto">Sair</span></button></form></nav></aside>':'';
    echo '<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Fulcrum</title><link rel="icon" type="image/svg+xml" href="'.recurso('/assets/favicon.svg').'"><link rel="stylesheet" href="'.recurso('/assets/css/estilo.css').'"></head><body class="'.($logado?'aplicacao':'acesso').'">'.$menu.($logado?'<button type="button" id="alternar-menu" class="alternar-menu" aria-controls="menu-lateral" aria-expanded="true" aria-label="Recolher menu" title="Recolher menu"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 5l-7 7 7 7"/></svg></button>':'').'<main class="'.($logado?'conteudo':'cartao').'">'.'<header><h1>FULCRUM</h1><p class="subtitulo">ERP SaaS · Gestão empresarial'.$barra.'</p></header><div class="ui-titulo-pagina"><h2>'.
    htmlspecialchars($titulo,ENT_QUOTES,'UTF-8').'</h2>'.\Fulcrum\Nucleo\Ajuda::renderizar($titulo).'</div>'.$conteudo.'</main><script src="'.recurso('/assets/js/interface.js').'" defer></script></body></html>';
}
function ir(string $destino): void {header('Location: '.$destino,true,303);exit;}
$r=new Roteador();
$r->adicionar('GET','/saude',static function():void{
 header('Content-Type: application/json; charset=UTF-8');
 try{BancoDados::central()->query('SELECT 1')->fetchColumn();echo '{"estado":"disponivel"}';}
 catch(Throwable $e){\Fulcrum\Nucleo\Incidentes::registrar('saude.central',$e);http_response_code(503);echo '{"estado":"indisponivel"}';}
});

$r->adicionar('GET','/login',static function(): void {
    if(Autenticacao::autenticado())ir('/');
    pagina('Acesso ao sistema','<form method="post" action="/login"><input type="hidden" name="csrf" value="'.ProtecaoCsrf::token().'"><label>E-mail<input name="email" type="email" required></label><label>Senha<input name="senha" type="password" required></label><button>Entrar</button></form>'.(\Fulcrum\Nucleo\Ambiente::obter('RECUPERACAO_HABILITADA','false')==='true'?'<p><a href="/recuperar">Esqueci minha senha</a></p><p><a href="/ativar">Ativar primeiro acesso</a></p>':''));
});
$r->adicionar('POST','/login',static function(): void {
    if(!ProtecaoCsrf::validar(is_string($_POST['csrf']??null)?$_POST['csrf']:null)){http_response_code(403);return;}
    try {
        $email=is_string($_POST['email']??null)?$_POST['email']:'';
        $senha=is_string($_POST['senha']??null)?$_POST['senha']:'';
        $db=BancoDados::central();
        if (!\Fulcrum\Nucleo\LimiteLogin::reservar($db,(string)($_SERVER['REMOTE_ADDR']??''),$email)) {
            http_response_code(429);pagina('Acesso temporariamente limitado','<p>Aguarde alguns minutos e tente novamente.</p>');return;
        }
        if(Autenticacao::entrar($db,$email,$senha))ir('/');
        if(isset($_SESSION['mfa_pendente']))ir('/login/mfa');
    }catch(Throwable $e){\Fulcrum\Nucleo\Incidentes::registrar('login',$e);}
    http_response_code(401);pagina('Acesso não autorizado','<p>Credenciais inválidas ou serviço indisponível.</p><a href="/login">Tentar novamente</a>');
});
require $raiz.'/app/Modulos/Administracao/Rotas/recuperacao.php';
require $raiz.'/app/Modulos/Administracao/Rotas/conta.php';
$r->adicionar('GET','/login/mfa',static function():void{
 if(Autenticacao::autenticado())ir('/');
 if(!isset($_SESSION['mfa_pendente']))ir('/login');
 pagina('Verificação em duas etapas','<form method="post"><input type="hidden" name="csrf" value="'.ProtecaoCsrf::token().'"><label>Código autenticador ou de recuperação<input name="codigo" autocomplete="one-time-code" maxlength="32" required></label><button>Verificar</button></form><a href="/login">Voltar</a>');
});
$r->adicionar('POST','/login/mfa',static function():void{
 if(!ProtecaoCsrf::validar(is_string($_POST['csrf']??null)?$_POST['csrf']:null)){http_response_code(403);return;}
 try{
  $db=BancoDados::central();$p=$_SESSION['mfa_pendente']??null;
  if(is_array($p)&&\Fulcrum\Nucleo\LimiteLogin::reservar($db,(string)($_SERVER['REMOTE_ADDR']??''),'mfa:'.$p['id'])&&Autenticacao::concluirMfa($db,is_string($_POST['codigo']??null)?trim($_POST['codigo']):''))ir('/');
 }catch(Throwable $e){error_log('[Fulcrum] Falha MFA');}
 http_response_code(401);pagina('Verificação não concluída','<p>Código inválido ou desafio expirado.</p><a href="/login/mfa">Tentar novamente</a> | <a href="/login">Novo acesso</a>');
});
$r->adicionar('GET','/',static function():void{
    if(!Autenticacao::autenticado())ir('/login');
    try{
        $lista=GerenciadorOrganizacoes::listar(BancoDados::central(),(int)$_SESSION['usuario_id']);
        $ids=array_map('intval',array_column($lista,'id'));$atual=(int)($_SESSION['organizacao_id']??0);$selecionadas=[];
        if(!in_array($atual,$ids,true)){unset($_SESSION['organizacao_id'],$_SESSION['empresas_ids']);$atual=0;}
        if(!$atual&&count($ids)===1){GerenciadorOrganizacoes::selecionar(BancoDados::central(),(int)$_SESSION['usuario_id'],$ids[0]);$atual=$ids[0];}
        if($atual){$banco=ContextoEmpresa::banco(BancoDados::central(),(int)$_SESSION['usuario_id'],$atual);$permitidas=ContextoEmpresa::listar($banco,(int)$_SESSION['usuario_id']);$selecionadas=ContextoEmpresa::atuais($banco,(int)$_SESSION['usuario_id']);if(!$selecionadas&&count($permitidas)===1){ContextoEmpresa::selecionar($banco,(int)$_SESSION['usuario_id'],[$permitidas[0]['id']]);$selecionadas=[(int)$permitidas[0]['id']];}}
        $painel='';
        if($atual&&$selecionadas){
            try{$painel=\Fulcrum\Modulos\Financeiro\Visoes\Painel::renderizar(\Fulcrum\Modulos\Financeiro\Servicos\Painel::consultar(BancoDados::central(),(int)$_SESSION['usuario_id'],$atual));}
            catch(Throwable $x){error_log('[Fulcrum] Falha no dashboard');$painel='<p>Indicadores temporariamente indisponíveis.</p>';}
        }
        if($atual&&$selecionadas){
            $blocos=\Fulcrum\Modulos\Financeiro\Servicos\Painel::operacionais(BancoDados::central(),(int)$_SESSION['usuario_id'],$atual);
            $esc=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
            if($blocos){$painel.='<h3 class="indicadores-operacionais-titulo">Indicadores operacionais</h3><div class="grade indicadores indicadores-operacionais">';foreach($blocos as $b){$painel.='<section class="painel indicador-operacional"><h3><a href="'.$esc($b['url']).'">'.$esc($b['titulo']).'<span aria-hidden="true">›</span></a></h3><dl>';foreach($b['dados'] as $n=>$v)$painel.='<div class="indicador-operacional-linha"><dt>'.$esc($n).'</dt><dd>'.$esc($v).'</dd></div>';$painel.='</dl></section>';}$painel.='</div>';}
        }
        pagina('Visão geral',$painel?:'<p>Selecione a organização e as empresas no menu lateral para consultar os indicadores.</p>');
    }catch(Throwable $e){\Fulcrum\Nucleo\Incidentes::registrar('painel.organizacoes',$e);http_response_code(503);pagina('Serviço indisponível','<p>Falha ao carregar organizações.</p>');}
});
$r->adicionar('POST','/organizacao/selecionar',static function():void{
    if(!Autenticacao::autenticado()){http_response_code(401);return;}
    if(!ProtecaoCsrf::validar(is_string($_POST['csrf']??null)?$_POST['csrf']:null)){http_response_code(403);return;}
    try{
        $id=$_POST['organizacao_id']??null;
        if(!is_string($id)||!preg_match('/^[1-9][0-9]*$/D',$id)||(string)(int)$id!==$id)throw new DomainException('Organização inválida.');
        if(!session_regenerate_id(true))throw new RuntimeException('Não foi possível renovar a sessão.');
        GerenciadorOrganizacoes::selecionar(BancoDados::central(),(int)$_SESSION['usuario_id'],(int)$id);
        ir('/');
    }catch(Throwable $e){http_response_code(403);pagina('Acesso negado','<p>Organização não autorizada.</p>');}
});
$r->adicionar('POST','/empresas/selecionar',static function():void{
    if(!Autenticacao::autenticado()){http_response_code(401);return;}
    if(!ProtecaoCsrf::validar(is_string($_POST['csrf']??null)?$_POST['csrf']:null)){http_response_code(403);return;}
    try{
        $usuario=(int)$_SESSION['usuario_id'];
        $banco=ContextoEmpresa::banco(BancoDados::central(),$usuario,(int)($_SESSION['organizacao_id']??0));
        ContextoEmpresa::selecionar($banco,$usuario,is_array($_POST['empresas']??null)?$_POST['empresas']:[]);
        ir('/');
    }catch(DomainException $e){http_response_code(403);pagina('Acesso negado','<p>Seleção não autorizada.</p><a href="/">Voltar</a>');}
    catch(Throwable $e){http_response_code(503);pagina('Serviço indisponível','<a href="/">Voltar</a>');}
});
$r->adicionar('GET','/administracao',static function():void{
    if(!Autenticacao::autenticado())ir('/login');
    try{
        $db=BancoDados::central();$u=(int)$_SESSION['usuario_id'];$org=(int)($_SESSION['organizacao_id']??0);
        $formas=[];
        if(Permissoes::plataforma($db,$u))$formas+=['organizacao'=>['nome','identificador'],'usuario'=>['nome','email','senha'],'vinculo_organizacao'=>['usuario_id','organizacao_id','administrador'],'editar_usuario'=>['id','nome','email'],'editar_organizacao'=>['id','nome']];
        if(Permissoes::organizacao($db,$u,$org))$formas+=['empresa'=>['nome'],'perfil'=>['nome'],'permissao'=>['perfil_id','permissao'],'vinculo_empresa'=>['usuario_id','empresa_id'],'vinculo_perfil'=>['usuario_id','empresa_id','perfil_id'],'editar_empresa'=>['id','nome'],'editar_perfil'=>['id','nome'],'estado_empresa'=>['id','ativo']];
        $formas=array_filter($formas,static fn($acao)=>Cadastros::operacaoDisponivel($acao),ARRAY_FILTER_USE_KEY);
        if(!$formas){http_response_code(403);pagina('Acesso negado','<p>Sem permissão administrativa.</p>');return;}
        $sec=$_GET['secao']??null;
        $grupos=\Fulcrum\Nucleo\Menu::ADMIN;
        if($sec===null){foreach($grupos as $k=>$v)if(array_intersect(array_keys($formas),$v[1]))ir('/administracao?secao='.$k);}
        if(!is_string($sec)||!isset($grupos[$sec])||!array_intersect(array_keys($formas),$grupos[$sec][1]))throw new DomainException('Seção não autorizada.');
        $formas=array_intersect_key($formas,array_flip($grupos[$sec][1]));
        $html=isset($_SESSION['mensagem_admin'])?'<p role="status" class="painel">'.htmlspecialchars((string)$_SESSION['mensagem_admin'],ENT_QUOTES,'UTF-8').'</p>':'';unset($_SESSION['mensagem_admin']);$html.='<div class="ui-cadastro"><div class="ui-acoes">';
        $rotulos=['organizacao'=>'Nova organização','usuario'=>'Novo usuário','vinculo_organizacao'=>'Vincular usuário à organização','editar_usuario'=>'Editar usuário','editar_organizacao'=>'Editar organização','empresa'=>'Nova empresa','perfil'=>'Novo perfil','permissao'=>'Atribuir permissão','vinculo_empresa'=>'Vincular usuário à empresa','vinculo_perfil'=>'Vincular perfil','editar_empresa'=>'Editar empresa','editar_perfil'=>'Editar perfil','estado_empresa'=>'Alterar situação da empresa'];
        $camposRotulos=['id'=>'ID do registro','usuario_id'=>'ID do usuário','organizacao_id'=>'ID da organização','empresa_id'=>'ID da empresa','perfil_id'=>'ID do perfil','administrador'=>'Administrador','ativo'=>'Situação','permissao'=>'Permissão','identificador'=>'Identificador','nome'=>'Nome','email'=>'E-mail','senha'=>'Senha'];
        foreach($formas as $acao=>$campos)$html.='<button type="button" class="ui-acao'.(in_array($acao,['empresa','perfil','usuario','organizacao'],true)?' ui-novo':'').'" data-ui-painel aria-controls="admin-form-'.$acao.'" aria-expanded="false">'.htmlspecialchars($rotulos[$acao],ENT_QUOTES,'UTF-8').'</button>';
        $html.='</div>';
        foreach($formas as $acao=>$campos){
            $html.='<section id="admin-form-'.$acao.'" class="ui-painel"><h3>'.htmlspecialchars($rotulos[$acao],ENT_QUOTES,'UTF-8').'</h3><form method="post" action="/administracao"><input type="hidden" name="csrf" value="'.ProtecaoCsrf::token().'"><input type="hidden" name="acao" value="'.$acao.'">';
            foreach($campos as $campo){
                $html.='<label>'.htmlspecialchars($camposRotulos[$campo],ENT_QUOTES,'UTF-8');
                if(in_array($campo,['administrador','ativo'],true)){
                    $html.='<select required name="'.$campo.'"><option value="">Selecione</option><option value="1">'.($campo==='ativo'?'Ativa':'Sim').'</option><option value="0">'.($campo==='ativo'?'Inativa':'Não').'</option></select>';
                }else{
                    $numero=$campo==='id'||str_ends_with($campo,'_id');
                    $tipo=$numero?'number':($campo==='senha'?'password':($campo==='email'?'email':'text'));
                    $html.='<input required type="'.$tipo.'" name="'.$campo.'"'.($numero?' min="1" step="1"':'').($campo==='senha'?' autocomplete="new-password"':'').'>';
                }
                $html.='</label>';
            }
            $html.='<button>Salvar</button><button type="button" class="ui-acao" data-ui-fechar>Cancelar</button></form></section>';
        }
        $listas=\Fulcrum\Modulos\Administracao\Servicos\Consultas::listar($db,$u,$org);
        pagina($grupos[$sec][0],$html.'</div>'.\Fulcrum\Modulos\Administracao\Visoes\Tabelas::renderizar(array_intersect_key($listas,array_flip($grupos[$sec][2])),$formas));
    }catch(DomainException $e){http_response_code(403);pagina('Acesso negado','<a href="/">Voltar</a>');
    }catch(Throwable $e){http_response_code(503);pagina('Serviço indisponível','<p>Não foi possível carregar os cadastros.</p>');}
});
$r->adicionar('POST','/administracao',static function():void{
    if(!Autenticacao::autenticado()){http_response_code(401);return;}
    if(!ProtecaoCsrf::validar(is_string($_POST['csrf']??null)?$_POST['csrf']:null)){http_response_code(403);return;}
    try{
        Cadastros::executar(BancoDados::central(),(int)$_SESSION['usuario_id'],(int)($_SESSION['organizacao_id']??0),is_string($_POST['acao']??null)?$_POST['acao']:'',$_POST);$_SESSION['mensagem_admin']='Operação concluída.';ir('/administracao?secao='.\Fulcrum\Nucleo\Menu::secaoAdmin((string)$_POST['acao']));
    }catch(DomainException $e){http_response_code(403);pagina('Operação recusada','<p>Dados inválidos ou acesso negado.</p>');}
    catch(Throwable $e){http_response_code(409);pagina('Operação não concluída','<p>Verifique os dados e vínculos existentes.</p>');}
});
$r->adicionar('GET','/cadastros',static function():void{
    if(!Autenticacao::autenticado())ir('/login');
    try{
        $central=BancoDados::central();$u=(int)$_SESSION['usuario_id'];$org=(int)($_SESSION['organizacao_id']??0);
        [$db,$empresas]=\Fulcrum\Modulos\Financeiro\Servicos\CadastrosBasicos::contexto($central,$u,$org,'cadastros.consultar');
        [, $editaveis]=\Fulcrum\Modulos\Financeiro\Servicos\CadastrosBasicos::contexto($central,$u,$org,'cadastros.editar');
        $editaveis=array_values(array_filter($editaveis,static fn($e)=>in_array((int)$e['id'],array_map('intval',array_column($empresas,'id')),true)));
        if(!$empresas){http_response_code(403);pagina('Cadastros','<p>Selecione uma empresa autorizada.</p><a href="/">Voltar</a>');return;}
        $tipos=\Fulcrum\Modulos\Financeiro\Servicos\CadastrosBasicos::TIPOS;
        $tipo=$_GET['tipo']??null;
        if($tipo===null)ir('/cadastros?tipo=pessoas');
        if(!is_string($tipo)||!isset($tipos[$tipo]))throw new DomainException('Cadastro inválido.');
        $filtros=array_intersect_key($_GET,array_flip(['busca','empresa','situacao','pagina','_ui_filtro','natureza','tipo_categoria']));
        $p=\Fulcrum\Modulos\Financeiro\Servicos\CadastrosBasicos::paginar($db,$tipo,$empresas,$filtros);
        $listas=[$tipo=>$p['registros']];
        pagina($tipos[$tipo][0],\Fulcrum\Modulos\Financeiro\Visoes\Cadastros::renderizar($listas,$empresas,$editaveis,[$tipo=>$p],$filtros));
    }catch(DomainException $e){http_response_code(403);pagina('Acesso negado','<a href="/">Voltar</a>');}
    catch(Throwable $e){error_log('[Fulcrum] Falha nos cadastros');http_response_code(503);pagina('Serviço indisponível','<a href="/">Voltar</a>');}
});
$r->adicionar('POST','/cadastros',static function():void{
    if(!Autenticacao::autenticado()){http_response_code(401);return;}
    if(!ProtecaoCsrf::validar(is_string($_POST['csrf']??null)?$_POST['csrf']:null)){http_response_code(403);return;}
    try{\Fulcrum\Modulos\Financeiro\Servicos\CadastrosBasicos::salvar(BancoDados::central(),(int)$_SESSION['usuario_id'],(int)($_SESSION['organizacao_id']??0),$_POST);ir('/cadastros?tipo='.rawurlencode((string)$_POST['tipo_cadastro']));}
    catch(DomainException $e){http_response_code(403);pagina('Operação recusada','<p>'.htmlspecialchars($e->getMessage(),ENT_QUOTES,'UTF-8').'</p><a href="/cadastros">Voltar</a>');}
    catch(Throwable $e){http_response_code(409);pagina('Operação não concluída','<p>Verifique os dados e registros existentes.</p><a href="/cadastros">Voltar</a>');}
});
require $raiz.'/app/Modulos/Financeiro/Rotas/edicao.php';
require $raiz.'/app/Modulos/Comercial/Rotas/documentos.php';
require $raiz.'/app/Modulos/Comercial/Rotas/contratos.php';
require $raiz.'/app/Modulos/Financeiro/Rotas/documentos.php';
require $raiz.'/app/Modulos/Financeiro/Rotas/fechamento.php';
require $raiz.'/app/Modulos/Estoque/Rotas/consulta.php';
require $raiz.'/app/Modulos/Vendas/Rotas/vendas.php';
require $raiz.'/app/Modulos/Vendas/Rotas/caixas.php';
require $raiz.'/app/Modulos/Vendas/Rotas/formas_pagamento.php';
require $raiz.'/app/Modulos/Administracao/Rotas/usuarios.php';
$r->adicionar('GET','/financeiro',static function():void{
    if(!Autenticacao::autenticado())ir('/login');
    try{
        $c=BancoDados::central();$u=(int)$_SESSION['usuario_id'];$o=(int)($_SESSION['organizacao_id']??0);
        $n=($_GET['natureza']??'')==='RECEITA'?'RECEITA':'DESPESA';
        [$db,$emp]=\Fulcrum\Modulos\Financeiro\Servicos\CadastrosBasicos::contexto($c,$u,$o,'financeiro.consultar');
        [, $ed]=\Fulcrum\Modulos\Financeiro\Servicos\CadastrosBasicos::contexto($c,$u,$o,'financeiro.editar');
        $ed=array_values(array_filter($ed,static fn($e)=>in_array((int)$e['id'],array_map('intval',array_column($emp,'id')),true)));
        if(!$emp)throw new DomainException('Sem empresa autorizada.');
        $pg=filter_var($_GET['pagina']??1,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>100000]]);if($pg===false)throw new DomainException('Página inválida.');
        $anexos=$_GET['anexos']??'todos';if(!is_string($anexos)||!in_array($anexos,['todos','com','sem'],true))throw new DomainException('Filtro inválido.');
        $empresa=null;if(($_GET['empresa']??'todas')!=='todas'){$empresa=filter_var($_GET['empresa'],FILTER_VALIDATE_INT);if(!$empresa||!in_array($empresa,array_map('intval',array_column($emp,'id')),true))throw new DomainException('Empresa inválida.');}
        $periodo=$_GET['periodo']??'atual';
        if(!is_string($periodo))throw new DomainException('Período inválido.');
        $inicio=$_GET['inicio']??null;$fim=$_GET['fim']??null;
        if(($inicio!==null&&!is_string($inicio))||($fim!==null&&!is_string($fim)))throw new DomainException('Datas inválidas.');
        [$inicio,$fim]=\Fulcrum\Modulos\Financeiro\Servicos\PeriodoConsulta::resolver($periodo,$inicio,$fim);
        $p=\Fulcrum\Modulos\Financeiro\Servicos\ConsultasFinanceiras::parcelas($c,$u,$o,$n,$pg,$anexos,$empresa,$inicio,$fim);$mais=count($p)>50;$p=array_slice($p,0,50);
        $indicadores=\Fulcrum\Modulos\Financeiro\Servicos\ConsultasFinanceiras::indicadores($c,$u,$o,$n,$anexos,$empresa,$inicio,$fim);
        pagina($n==='RECEITA'?'Contas a receber':'Contas a pagar',\Fulcrum\Modulos\Financeiro\Visoes\Financeiro::renderizar($db,$emp,$ed,$p,$n,$pg,$mais,$anexos,$empresa,$periodo,$inicio,$fim,$indicadores));
    }catch(DomainException $e){http_response_code(403);pagina('Acesso negado','<a href="/">Voltar</a>');}
    catch(Throwable $e){error_log('[Fulcrum] Falha financeira');http_response_code(503);pagina('Serviço indisponível','<a href="/">Voltar</a>');}
});
$r->adicionar('POST','/financeiro',static function():void{
    if(!Autenticacao::autenticado()){http_response_code(401);return;}
    if(!ProtecaoCsrf::validar(is_string($_POST['csrf']??null)?$_POST['csrf']:null)){http_response_code(403);return;}
    try{
        $c=BancoDados::central();$u=(int)$_SESSION['usuario_id'];$o=(int)($_SESSION['organizacao_id']??0);
        $e=filter_var($_POST['empresa_id']??null,FILTER_VALIDATE_INT);if(!$e||$e<1)throw new DomainException('Empresa inválida.');
        [, $emp]=\Fulcrum\Modulos\Financeiro\Servicos\CadastrosBasicos::contexto($c,$u,$o,'financeiro.consultar');
        if(!in_array($e,array_map('intval',array_column($emp,'id')),true))throw new DomainException('Empresa não autorizada.');
        $a=$_POST['acao']??'';$n=($_POST['natureza']??'')==='RECEITA'?'RECEITA':'DESPESA';
        if($a==='criar'){
            $ps=\Fulcrum\Modulos\Financeiro\Servicos\Edicao::parcelamento($_POST);
            \Fulcrum\Modulos\Financeiro\Servicos\Titulos::criar($c,$u,$o,$e,$_POST,$ps,\Fulcrum\Modulos\Financeiro\Servicos\Documentos::opcional($_FILES['arquivo']??[],$_POST));
        }elseif($a==='editar_parcela'||$a==='reparcelar'||$a==='editar_titulo'){
            \Fulcrum\Modulos\Financeiro\Servicos\Edicao::salvar($c,$u,$o,$e,$_POST);
        }elseif($a==='cancelar'){
            $t=filter_var($_POST['titulo_id']??null,FILTER_VALIDATE_INT);
            if(!$t||$t<1)throw new DomainException('Título inválido.');
            \Fulcrum\Modulos\Financeiro\Servicos\Movimentacoes::cancelar($c,$u,$o,$e,$t);
        }elseif(in_array($a,['baixa','estorno'],true)){
            $p=filter_var($_POST['parcela_id']??null,FILTER_VALIDATE_INT);$b=$a==='estorno'?filter_var($_POST['estorno_id']??null,FILTER_VALIDATE_INT):null;
            if(!$p||$p<1||($a==='estorno'&&(!$b||$b<1)))throw new DomainException('Registro inválido.');
            \Fulcrum\Modulos\Financeiro\Servicos\Baixas::registrar($c,$u,$o,$e,$p,$_POST,$b,\Fulcrum\Modulos\Financeiro\Servicos\Documentos::opcional($_FILES['arquivo']??[],$_POST));
        }else throw new DomainException('Operação inválida.');
        $retorno=['natureza'=>$n];
        $consulta=$_POST['retorno_consulta']??'';
        if(is_string($consulta)&&strlen($consulta)<=1000){
            parse_str($consulta,$filtrosRetorno);
            $anexosRetorno=$filtrosRetorno['anexos']??'todos';
            if(in_array($anexosRetorno,['todos','com','sem'],true))$retorno['anexos']=$anexosRetorno;
            $empresaRetorno=filter_var($filtrosRetorno['empresa']??null,FILTER_VALIDATE_INT);
            if(in_array($empresaRetorno,array_map('intval',array_column($emp,'id')),true))$retorno['empresa']=$empresaRetorno;
            $periodoRetorno=$filtrosRetorno['periodo']??'atual';
            $inicioRetorno=$filtrosRetorno['inicio']??null;$fimRetorno=$filtrosRetorno['fim']??null;
            if(is_string($periodoRetorno)&&($inicioRetorno===null||is_string($inicioRetorno))&&($fimRetorno===null||is_string($fimRetorno))){
                try{
                    [$ini,$fim]=\Fulcrum\Modulos\Financeiro\Servicos\PeriodoConsulta::resolver($periodoRetorno,$inicioRetorno,$fimRetorno);
                    $retorno+=['periodo'=>$periodoRetorno,'inicio'=>$ini,'fim'=>$fim];
                }catch(DomainException $ignorada){}
            }
        }
        ir('/financeiro?'.http_build_query($retorno));
    }catch(DomainException $e){http_response_code(400);pagina('Operação recusada','<p>'.htmlspecialchars($e->getMessage(),ENT_QUOTES,'UTF-8').'</p><a href="/financeiro">Voltar</a>');}
    catch(Throwable $e){error_log('[Fulcrum] Falha ao gravar operação financeira');http_response_code(409);pagina('Operação não concluída','<a href="/financeiro">Voltar</a>');}
});
$r->adicionar('GET','/financeiro/extrato',static function():void{
 if(!Autenticacao::autenticado())ir('/login');
 try{
 $i=$_GET['inicio']??date('Y-m-01');$f=$_GET['fim']??date('Y-m-t');
 if(!is_string($i)||!is_string($f))throw new DomainException('Período inválido.');
 $int=static function($k,$padrao){$v=filter_var($_GET[$k]??$padrao,FILTER_VALIDATE_INT);if($v===false)throw new DomainException('Filtro inválido.');return $v;};
 $empresa=$int('empresa',0);$conta=$int('conta',0);$p=$int('pagina',1);
 $res=\Fulcrum\Modulos\Financeiro\Servicos\Extrato::consultar(BancoDados::central(),(int)$_SESSION['usuario_id'],(int)($_SESSION['organizacao_id']??0),$i,$f,$empresa,$conta,$p);
 $e=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');$nomes=array_column($res['empresas'],'nome','id');
 $h='<div class="ui-cadastro"><div class="ui-acoes"><button type="button" class="ui-acao" data-ui-painel aria-controls="extrato-filtros" aria-expanded="false">Filtrar</button><a class="ui-acao" href="/financeiro/extrato">Limpar filtros</a></div><section id="extrato-filtros" class="ui-painel ui-filtros" data-ui-aberto="'.(isset($_GET['inicio'])||isset($_GET['fim'])?'true':'false').'"><form method="get"><label>Início<input type="date" name="inicio" value="'.$e($i).'" required></label><label>Fim<input type="date" name="fim" value="'.$e($f).'" required></label><label>Empresa<select name="empresa"><option value="0">Todas selecionadas</option>';
 foreach($res['empresas'] as $a)$h.='<option value="'.(int)$a['id'].'" '.((int)$a['id']===$empresa?'selected':'').'>'.$e($a['nome']).'</option>';
 $h.='</select></label><label>Conta<select name="conta"><option value="0">Todas</option>';
 foreach($res['contas'] as $a)$h.='<option value="'.(int)$a['id'].'" '.((int)$a['id']===$conta?'selected':'').'>'.$e(($nomes[$a['empresa_id']]??'').' — '.$a['nome']).'</option>';
 $h.='</select></label><button>Consultar</button></form></section><p>Movimentações de liquidação e transferências. Saldos de abertura não são movimentações.</p><div class="painel ui-listagem"><table><thead><tr><th>Data</th><th>Empresa</th><th>Conta</th><th>Descrição</th><th>Operação</th><th>Valor (R$)</th></tr></thead><tbody>';
 foreach($res['linhas'] as $l)$h.='<tr><td>'.$e($l['dia']).'</td><td>'.$e($nomes[$l['empresa_id']]??'').'</td><td>'.$e($l['conta']).'</td><td>'.$e($l['descricao']).'</td><td>'.$e($l['operacao']).'</td><td>'.$e($l['valor']).'</td></tr>';
 $h.='</tbody></table><p>Página '.$p.'</p>';
 $url=static fn($n)=>'/financeiro/extrato?'.http_build_query(['inicio'=>$i,'fim'=>$f,'empresa'=>$empresa,'conta'=>$conta,'pagina'=>$n]);
 if($p>1)$h.='<a href="'.$e($url($p-1)).'">Anterior</a> ';
 if($res['mais']&&$p<100000)$h.='<a href="'.$e($url($p+1)).'">Próxima</a>';
 pagina('Extrato financeiro',$h.'</div></div>');
 }catch(DomainException $e){http_response_code(400);pagina('Consulta recusada','<a href="/financeiro/extrato">Limpar filtros</a>');}
 catch(Throwable $e){error_log('[Fulcrum] Falha no extrato');http_response_code(503);pagina('Serviço indisponível','<a href="/financeiro">Voltar</a>');}
});
$r->adicionar('GET','/financeiro/disponibilidades',static function():void{
 if(!Autenticacao::autenticado())ir('/login');
 try{
 $c=BancoDados::central();$u=(int)$_SESSION['usuario_id'];$o=(int)($_SESSION['organizacao_id']??0);
 [$db,$emp]=\Fulcrum\Modulos\Financeiro\Servicos\CadastrosBasicos::contexto($c,$u,$o,'financeiro.consultar');
 [, $ed]=\Fulcrum\Modulos\Financeiro\Servicos\CadastrosBasicos::contexto($c,$u,$o,'financeiro.editar');
 if(!$emp)throw new DomainException('Sem empresa autorizada.');
 $ed=array_values(array_filter($ed,static fn($e)=>in_array((int)$e['id'],array_map('intval',array_column($emp,'id')),true)));
 $d=$_GET['data']??date('Y-m-d');if(!is_string($d))throw new DomainException('Data inválida.');
 $ls=\Fulcrum\Modulos\Financeiro\Servicos\Disponibilidades::saldos($c,$u,$o,$d);
 pagina('Disponibilidades financeiras',\Fulcrum\Modulos\Financeiro\Visoes\Disponibilidades::renderizar($db,$emp,$ed,$ls,$d));
 }catch(DomainException $e){http_response_code(400);pagina('Consulta recusada','<a href="/financeiro">Voltar</a>');}
 catch(Throwable $e){error_log('[Fulcrum] Falha nas disponibilidades');http_response_code(503);pagina('Serviço indisponível','<a href="/financeiro">Voltar</a>');}
});
$r->adicionar('GET','/financeiro/transferencias',static function():void{
 if(!Autenticacao::autenticado())ir('/login');
 try{
 $c=BancoDados::central();$u=(int)$_SESSION['usuario_id'];$o=(int)($_SESSION['organizacao_id']??0);
 [$db,$emp]=\Fulcrum\Modulos\Financeiro\Servicos\CadastrosBasicos::contexto($c,$u,$o,'financeiro.consultar');
 [, $ed]=\Fulcrum\Modulos\Financeiro\Servicos\CadastrosBasicos::contexto($c,$u,$o,'financeiro.editar');
 if(!$emp)throw new DomainException('Sem empresa autorizada.');
 $ed=array_values(array_filter($ed,static fn($e)=>in_array((int)$e['id'],array_map('intval',array_column($emp,'id')),true)));
 $d=date('Y-m-d');
 $ls=\Fulcrum\Modulos\Financeiro\Servicos\Disponibilidades::saldos($c,$u,$o,$d);
 pagina('Transferências financeiras',\Fulcrum\Modulos\Financeiro\Visoes\Disponibilidades::transferencias($db,$emp,$ed,$ls,$_GET));
 }catch(DomainException $e){http_response_code(400);pagina('Consulta recusada','<a href="/financeiro">Voltar</a>');}
 catch(Throwable $e){\Fulcrum\Nucleo\Incidentes::registrar('financeiro.transferencias',$e);http_response_code(503);pagina('Serviço indisponível','<a href="/financeiro">Voltar</a>');}
});
$r->adicionar('POST','/financeiro/disponibilidades',static function():void{
 if(!Autenticacao::autenticado()){http_response_code(401);return;}
 if(!ProtecaoCsrf::validar(is_string($_POST['csrf']??null)?$_POST['csrf']:null)){http_response_code(403);return;}
 try{
 $c=BancoDados::central();$u=(int)$_SESSION['usuario_id'];$o=(int)($_SESSION['organizacao_id']??0);
 $id=static function(string $k):int{$v=filter_var($_POST[$k]??null,FILTER_VALIDATE_INT);if(!$v||$v<1)throw new DomainException('Identificador inválido.');return $v;};
 $e=$id('empresa_id');[, $emp]=\Fulcrum\Modulos\Financeiro\Servicos\CadastrosBasicos::contexto($c,$u,$o,'financeiro.consultar');
 if(!in_array($e,array_map('intval',array_column($emp,'id')),true))throw new DomainException('Empresa não autorizada.');
 $d=$_POST['data']??null;$v=$_POST['valor']??'';if(!is_string($d)||!is_string($v))throw new DomainException('Dados inválidos.');
 switch($_POST['acao']??''){
 case 'abertura':\Fulcrum\Modulos\Financeiro\Servicos\Disponibilidades::saldoInicial($c,$u,$o,$e,$id('conta_id'),$d,$v);break;
 case 'transferir':\Fulcrum\Modulos\Financeiro\Servicos\Disponibilidades::transferir($c,$u,$o,$e,$id('origem'),$id('destino'),$d,$v);break;
 case 'estorno':\Fulcrum\Modulos\Financeiro\Servicos\Disponibilidades::transferir($c,$u,$o,$e,0,0,$d,'0',$id('estorno_id'));break;
 default:throw new DomainException('Operação inválida.');
 }
 ir(($_POST['acao']??'')==='abertura'?'/financeiro/disponibilidades':'/financeiro/transferencias');
 }catch(DomainException $e){http_response_code(400);pagina('Operação recusada','<p>'.htmlspecialchars($e->getMessage(),ENT_QUOTES,'UTF-8').'</p><a href="/financeiro/disponibilidades">Voltar</a>');}
 catch(Throwable $e){error_log('[Fulcrum] Falha ao gravar disponibilidades');http_response_code(409);pagina('Operação não concluída','<a href="/financeiro/disponibilidades">Voltar</a>');}
});
$r->adicionar('GET','/financeiro/fluxo',static function():void{
 if(!Autenticacao::autenticado())ir('/login');
 try{
 $i=$_GET['inicio']??date('Y-m-01');$f=$_GET['fim']??date('Y-m-t');
 if(!is_string($i)||!is_string($f))throw new DomainException('Período inválido.');
 $ls=\Fulcrum\Modulos\Financeiro\Servicos\FluxoCaixa::consultar(BancoDados::central(),(int)$_SESSION['usuario_id'],(int)($_SESSION['organizacao_id']??0),$i,$f);
 $e=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
 $h='<div class="ui-cadastro"><div class="ui-acoes"><button type="button" class="ui-acao" data-ui-painel aria-controls="fluxo-filtros" aria-expanded="false">Filtrar</button><a class="ui-acao" href="/financeiro/fluxo">Limpar filtros</a></div><section id="fluxo-filtros" class="ui-painel ui-filtros" data-ui-aberto="'.(isset($_GET['inicio'])||isset($_GET['fim'])?'true':'false').'"><form method="get"><label>Início<input type="date" name="inicio" value="'.$e($i).'" required></label><label>Fim<input type="date" name="fim" value="'.$e($f).'" required></label><button>Consultar</button></form></section><p>Empresas autorizadas selecionadas. Transferências internas excluídas. Projeção baseada no saldo em aberto atual, por vencimento, inclusive atrasados no período.</p>';
 foreach($ls as $tipo=>$linhas){$h.='<section class="painel"><h3>'.ucfirst($tipo).'</h3><div class="ui-listagem"><table><thead><tr><th>Data</th><th>Natureza</th><th>Valor líquido (R$)</th></tr></thead><tbody>';
 foreach($linhas as $l)$h.='<tr><td>'.$e($l['dia']).'</td><td>'.$e($l['natureza']).'</td><td>'.$e($l['valor']).'</td></tr>';
 $h.='</tbody></table></div></section>';}
 pagina('Fluxo de caixa',$h.'</div>');
 }catch(DomainException $e){http_response_code(400);pagina('Consulta recusada','<a href="/financeiro">Voltar</a>');}
 catch(Throwable $e){error_log('[Fulcrum] Falha no fluxo de caixa');http_response_code(503);pagina('Serviço indisponível','<a href="/financeiro">Voltar</a>');}
});
$r->adicionar('GET','/financeiro/conciliacao',static function():void{
 if(!Autenticacao::autenticado())ir('/login');
 try{
 $c=BancoDados::central();$u=(int)$_SESSION['usuario_id'];$o=(int)($_SESSION['organizacao_id']??0);
 [$db,$emp]=\Fulcrum\Modulos\Financeiro\Servicos\CadastrosBasicos::contexto($c,$u,$o,'financeiro.consultar');
 [, $ed]=\Fulcrum\Modulos\Financeiro\Servicos\CadastrosBasicos::contexto($c,$u,$o,'financeiro.editar');
 if(!$emp)throw new DomainException('Sem empresa autorizada.');
 $e=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
 $a=filter_var($_GET['conta']??0,FILTER_VALIDATE_INT);if($a===false||$a<0)throw new DomainException('Conta inválida.');
 $h='<div class="ui-cadastro"><div class="ui-acoes"><button type="button" class="ui-acao" data-ui-painel aria-controls="conc-filtros" aria-expanded="false">Filtrar</button><a class="ui-acao" href="/financeiro/conciliacao">Limpar filtros</a></div><section id="conc-filtros" class="ui-painel ui-filtros" data-ui-aberto="'.($a?'false':'true').'"><form method="get"><label>Conta<select name="conta" required><option value="">Selecione</option>';
 $es=0;$ativa=false;
 foreach($emp as $x){$s=$db->prepare('SELECT id,nome,ativa FROM contas_financeiras WHERE empresa_id=? ORDER BY nome');$s->execute([$x['id']]);foreach($s->fetchAll(PDO::FETCH_ASSOC) as $l){$id=(int)$l['id'];$h.='<option value="'.$id.'" '.($a===$id?'selected':'').'>'.$e($x['nome'].' — '.$l['nome']).'</option>';if($a===$id){$es=(int)$x['id'];$ativa=(bool)$l['ativa'];}}}
 $h.='</select></label><button>Consultar</button></form></section>';
 if($a&&!$es)throw new DomainException('Conta não autorizada.');
 if($es){
 $edit=in_array($es,array_map('intval',array_column($ed,'id')),true);
 $form=static fn($acao,$multi=false)=>'<form method="post" action="/financeiro/conciliacao" '.($multi?'enctype="multipart/form-data"':'').'><input type="hidden" name="csrf" value="'.htmlspecialchars(ProtecaoCsrf::token(),ENT_QUOTES,'UTF-8').'"><input type="hidden" name="acao" value="'.$acao.'"><input type="hidden" name="empresa" value="'.$es.'"><input type="hidden" name="conta" value="'.$a.'">';
 if($edit&&$ativa)$h.='<div class="ui-acoes"><button type="button" class="ui-acao ui-novo" data-ui-painel aria-controls="conc-importar" aria-expanded="false">+ Importar extrato</button></div><section id="conc-importar" class="ui-painel">'.$form('importar',true).'<p>Confirme que o arquivo pertence à conta selecionada. CSV UTF-8: data,valor,descricao,id; data ISO e decimal com ponto.</p><label>Formato<select name="tipo"><option>OFX</option><option>CSV</option></select></label><label>Separador CSV<select name="sep"><option value=";">Ponto e vírgula</option><option value=",">Vírgula</option><option value="tab">Tabulação</option></select></label><label>Arquivo<input type="file" name="arquivo" accept=".ofx,.csv" required></label><button>Importar</button></form></section>';
 $janelas='';
 $acaoJanela=static function(string $id,string $rotulo,string $icone,string $corpo)use(&$janelas,$e):string{
 $janelas.='<dialog id="'.$id.'" class="janela-sobreposta" aria-labelledby="'.$id.'-titulo"><header class="janela-sobreposta-cabecalho"><h3 id="'.$id.'-titulo">'.$e($rotulo).'</h3><button type="button" class="janela-fechar" aria-label="Fechar">×</button></header><section class="janela-sobreposta-corpo">'.$corpo.'</section></dialog>';
 return '<button type="button" class="acao-icone" data-icone="'.$icone.'" data-janela="'.$id.'" title="'.$e($rotulo).'" aria-label="'.$e($rotulo).'" aria-haspopup="dialog">'.$e($rotulo).'</button>';
 };
 $h.='<h3>Pendentes (até 50)</h3><div class="tabela-rolagem ui-listagem"><table><thead><tr><th>Data</th><th>Descrição do extrato</th><th>Valor (R$)</th><th>Correspondência</th><th>Ações</th></tr></thead><tbody>';
 foreach(\Fulcrum\Modulos\Financeiro\Servicos\Conciliacao::pendentes($c,$u,$o,$es,$a) as $l){
 $candidatos=$l['candidatos']?:[null];
 foreach($candidatos as $i=>$m){
 $h.='<tr><td>'.$e($l['data_movimento']).'</td><td>'.$e($l['descricao']).'</td><td class="valor-tabela">'.$e($l['valor']).'</td><td>'.($m?$e($m['dia'].' — '.$m['descricao'].' — R$ '.$m['valor']):'Sem correspondência').'</td><td>';
 if($edit&&$m)$h.=$acaoJanela('conciliar-'.(int)$l['id'].'-'.(int)$i,'Confirmar correspondência','baixa','<p>'.$e($l['descricao'].' — R$ '.$l['valor'].' → '.$m['descricao']).'</p>'.$form('confirmar').'<input type="hidden" name="extrato" value="'.(int)$l['id'].'"><input type="hidden" name="tipo" value="'.$e($m['tipo']).'"><input type="hidden" name="movimento" value="'.(int)$m['movimento_id'].'"><button>Confirmar correspondência</button></form>');
 $h.='</td></tr>';
 }}
 $h.='</tbody></table></div><h3>Conciliados (últimos 50)</h3><div class="tabela-rolagem ui-listagem"><table><thead><tr><th>Data</th><th>Descrição</th><th>Valor (R$)</th><th>Movimento</th><th>Ações</th></tr></thead><tbody>';
 foreach(\Fulcrum\Modulos\Financeiro\Servicos\Conciliacao::conciliados($c,$u,$o,$es,$a) as $l){
 $h.='<tr><td>'.$e($l['data_movimento']).'</td><td>'.$e($l['descricao']).'</td><td class="valor-tabela">'.$e($l['valor']).'</td><td>'.$e($l['tipo'].' #'.$l['movimento_id']).'</td><td>';
 if($edit)$h.=$acaoJanela('desconciliar-'.(int)$l['id'],'Desfazer conciliação','estorno','<p>Confirme a remoção do vínculo de '.$e($l['descricao']).'.</p>'.$form('desfazer').'<input type="hidden" name="extrato" value="'.(int)$l['id'].'"><button>Desfazer conciliação</button></form>');
 $h.='</td></tr>';
 }
 $h.='</tbody></table></div>'.$janelas;
 }
 pagina('Conciliação bancária',$h.'</div>');
 }catch(DomainException $x){http_response_code(400);pagina('Consulta recusada','<a href="/financeiro/conciliacao">Voltar</a>');}
 catch(Throwable $x){error_log('[Fulcrum] Falha na conciliação');http_response_code(503);pagina('Serviço indisponível','<a href="/financeiro">Voltar</a>');}
});
$r->adicionar('POST','/financeiro/conciliacao',static function():void{
 if(!Autenticacao::autenticado()){http_response_code(401);return;}
 if(!ProtecaoCsrf::validar(is_string($_POST['csrf']??null)?$_POST['csrf']:null)){http_response_code(403);return;}
 try{
 $c=BancoDados::central();$u=(int)$_SESSION['usuario_id'];$o=(int)($_SESSION['organizacao_id']??0);
 $id=static function($k){$v=filter_var($_POST[$k]??null,FILTER_VALIDATE_INT);if(!$v||$v<1)throw new DomainException('Identificador inválido.');return $v;};
 $e=$id('empresa');$a=$id('conta');[, $emp]=\Fulcrum\Modulos\Financeiro\Servicos\CadastrosBasicos::contexto($c,$u,$o,'financeiro.consultar');if(!in_array($e,array_map('intval',array_column($emp,'id')),true))throw new DomainException('Empresa não autorizada.');
 $tipo=$_POST['tipo']??'';if(!is_string($tipo))throw new DomainException('Tipo inválido.');
 switch($_POST['acao']??''){
 case 'importar':
 $f=$_FILES['arquivo']??null;if(!is_array($f)||($f['error']??null)!==UPLOAD_ERR_OK||!is_string($f['tmp_name']??null)||!is_uploaded_file($f['tmp_name'])||($f['size']??0)>5000000)throw new DomainException('Arquivo inválido ou acima do limite.');
 $s=$_POST['sep']??';';if(!is_string($s))throw new DomainException('Separador inválido.');$s=$s==='tab'?"\t":$s;
 $b=file_get_contents($f['tmp_name'],false,null,0,5000001);if($b===false)throw new DomainException('Falha na leitura.');
 $res=\Fulcrum\Modulos\Financeiro\Servicos\Conciliacao::importar($c,$u,$o,$e,$a,$tipo,$b,$s);
 pagina('Importação concluída','<p>Novos: '.(int)$res['novos'].'; duplicados: '.(int)$res['duplicados'].'</p><a href="/financeiro/conciliacao?conta='.$a.'">Continuar</a>');return;
 case 'confirmar':\Fulcrum\Modulos\Financeiro\Servicos\Conciliacao::confirmar($c,$u,$o,$e,$a,$id('extrato'),$tipo,$id('movimento'));break;
 case 'desfazer':\Fulcrum\Modulos\Financeiro\Servicos\Conciliacao::desfazer($c,$u,$o,$e,$a,$id('extrato'));break;
 default:throw new DomainException('Operação inválida.');
 }ir('/financeiro/conciliacao?conta='.$a);
 }catch(DomainException $x){http_response_code(400);pagina('Operação recusada','<p>'.htmlspecialchars($x->getMessage(),ENT_QUOTES,'UTF-8').'</p><a href="/financeiro/conciliacao">Voltar</a>');}
 catch(Throwable $x){error_log('[Fulcrum] Falha ao gravar conciliação');http_response_code(409);pagina('Operação não concluída','<a href="/financeiro/conciliacao">Voltar</a>');}
});
$r->adicionar('GET','/relatorios',static function():void{
 if(!Autenticacao::autenticado())ir('/login');
 try{
  $inicio=is_string($_GET['inicio']??null)?$_GET['inicio']:date('Y-m-01');$fim=is_string($_GET['fim']??null)?$_GET['fim']:date('Y-m-d');
  $filtro=$_GET['empresa']??'';if(!is_string($filtro))throw new DomainException('Empresa inválida.');$empresa=$filtro===''?null:filter_var($filtro,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);if($empresa===false)throw new DomainException('Empresa inválida.');
  $filtroCategoria=$_GET['categoria']??'';if(!is_string($filtroCategoria))throw new DomainException('Categoria inválida.');$categoria=$filtroCategoria===''?null:filter_var($filtroCategoria,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);if($categoria===false)throw new DomainException('Categoria inválida.');
  $d=\Fulcrum\Modulos\Financeiro\Servicos\Relatorios::competencia(BancoDados::central(),(int)$_SESSION['usuario_id'],(int)($_SESSION['organizacao_id']??0),$inicio,$fim,$empresa,$categoria);
  if(($_GET['formato']??null)==='csv'){\Fulcrum\Modulos\Financeiro\Visoes\Relatorios::csv($d);return;}
  pagina('Resultado gerencial por competência',\Fulcrum\Modulos\Financeiro\Visoes\Relatorios::renderizar($d,$inicio,$fim));
 }catch(DomainException $e){http_response_code(400);pagina('Relatórios','<p>'.htmlspecialchars($e->getMessage(),ENT_QUOTES,'UTF-8').'</p><a href="/">Voltar</a>');}
 catch(Throwable $e){error_log('[Fulcrum] Falha nos relatórios');http_response_code(503);pagina('Relatórios','<p>Relatório indisponível.</p>');}
});
$r->adicionar('GET','/plataforma',static function():void{
 if(\Fulcrum\Nucleo\PlataformaExterna::habilitada()){if(!Permissoes::plataforma(BancoDados::central(),(int)($_SESSION['usuario_id']??0))){http_response_code(403);return;}header('Location: '.\Fulcrum\Nucleo\PlataformaExterna::URL,true,303);return;}
 if(!Autenticacao::autenticado())ir('/login');
 try{
  $d=\Fulcrum\Modulos\Administracao\Servicos\Plataforma::consultar(BancoDados::central(),(int)$_SESSION['usuario_id']);
  $sec=$_GET['secao']??null;
  if($sec===null)ir('/plataforma?secao=organizacoes');
  if(!is_string($sec)||!isset(\Fulcrum\Nucleo\Menu::SAAS[$sec]))throw new DomainException('Seção inválida.');
  $h='<div class="grade indicadores">';
  foreach(['organizacoes'=>'Organizações','planos'=>'Planos comerciais','assinaturas'=>'Assinaturas recentes (até 200)'] as $k=>$n)if($k===$sec)$h.='<section class="painel indicador"><span>'.$n.'</span><strong>'.count($d[$k]).'</strong></section>';
  $h.='</div>';
  foreach(['organizacoes'=>'Organizações','planos'=>'Planos comerciais','assinaturas'=>'Histórico de assinaturas (até 200)'] as $k=>$n){
   if($k!==$sec)continue;
   $h.='<h2>'.$n.'</h2><div class="tabela-rolagem">';
   if(!$d[$k]){$h.='<p>Nenhum registro.</p></div>';continue;}
   $h.='<table><thead><tr>';foreach(array_keys($d[$k][0]) as $campo)$h.='<th>'.htmlspecialchars(ucfirst(str_replace('_',' ',$campo)),ENT_QUOTES,'UTF-8').'</th>';
   $h.='</tr></thead><tbody>';foreach($d[$k] as $linha){$h.='<tr>';foreach($linha as $v)$h.='<td>'.htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8').'</td>';$h.='</tr>';}$h.='</tbody></table></div>';
  }
  $csrf=ProtecaoCsrf::token();$form=static fn($acao)=>'<form method="post" action="/plataforma"><input type="hidden" name="csrf" value="'.$csrf.'"><input type="hidden" name="acao" value="'.$acao.'">';
  $f='';$partes=[];$f='<section class="painel"><h3>Novo plano</h3>'.$form('plano').'<label>Nome<input name="nome" required maxlength="120"></label><label>Limite de empresas<input type="number" min="1" name="limite_empresas" required></label><label>Limite de usuários<input type="number" min="1" name="limite_usuarios" required></label><label>Mensalidade<input type="number" min="0" step="0.01" name="mensalidade" required></label><button>Cadastrar</button></form></section>';
  $partes['planos']=($partes['planos']??'').$f;
  $f='<section class="painel"><h3>Nova assinatura</h3>'.$form('assinatura').'<label>Organização<select name="organizacao_id" required>';
  foreach($d['organizacoes'] as $o)$f.='<option value="'.(int)$o['id'].'">'.htmlspecialchars($o['nome'],ENT_QUOTES,'UTF-8').'</option>';
  $f.='</select></label><label>Plano<select name="plano_id" required>';foreach($d['planos'] as $p)if($p['ativo'])$f.='<option value="'.(int)$p['id'].'">'.htmlspecialchars($p['nome'],ENT_QUOTES,'UTF-8').'</option>';
  $f.='</select></label><label>Início<input type="date" name="inicio" required></label><label>Fim (opcional)<input type="date" name="fim"></label><button>Cadastrar</button></form></section>';
  $partes['assinaturas']=($partes['assinaturas']??'').$f;
  $f='<section class="painel"><h3>Estado do plano</h3>'.$form('estado_plano').'<label>Plano<select name="id" required>';foreach($d['planos'] as $p)$f.='<option value="'.(int)$p['id'].'">'.htmlspecialchars($p['nome'],ENT_QUOTES,'UTF-8').'</option>';
  $f.='</select></label><label>Estado<select name="ativo"><option value="1">Ativo</option><option value="0">Inativo</option></select></label><button>Salvar</button></form></section>';
  $partes['planos']=($partes['planos']??'').$f;
  $f='<section class="painel"><h3>Estado da assinatura</h3>'.$form('estado_assinatura').'<label>Assinatura<select name="id" required>';foreach($d['assinaturas'] as $a)if($a['estado']!=='ENCERRADA')$f.='<option value="'.(int)$a['id'].'">'.htmlspecialchars($a['organizacao'].' / '.$a['plano'].' / '.$a['inicio'],ENT_QUOTES,'UTF-8').'</option>';
  $f.='</select></label><label>Estado<select name="estado"><option>ATIVA</option><option>SUSPENSA</option><option>ENCERRADA</option></select></label><button>Salvar</button></form></section>';
  $partes['assinaturas']=($partes['assinaturas']??'').$f;
  $f='<section class="painel"><h3>Estado da organização</h3>'.$form('estado_organizacao').'<label>Organização<select name="id" required>';foreach($d['organizacoes'] as $o)$f.='<option value="'.(int)$o['id'].'">'.htmlspecialchars($o['nome'],ENT_QUOTES,'UTF-8').'</option>';
  $f.='</select></label><label>Estado<select name="ativo"><option value="1">Ativa</option><option value="0">Suspensa</option></select></label><button>Salvar</button></form></section>';
  $f.='<section class="painel"><h3>Personalização da organização</h3>'.$form('personalizar_organizacao').'<label>Organização<select name="id" required>';foreach($d['organizacoes'] as $o)$f.='<option value="'.(int)$o['id'].'">'.htmlspecialchars($o['nome'],ENT_QUOTES,'UTF-8').'</option>';
  $f.='</select></label><label>Nome de exibição (vazio para restaurar o original)<input name="nome_exibicao" maxlength="120"></label><button>Salvar</button></form></section>';
  $msg=htmlspecialchars((string)($_SESSION['mensagem_plataforma']??''),ENT_QUOTES,'UTF-8');unset($_SESSION['mensagem_plataforma']);
  $partes['organizacoes']=$f;
  pagina(\Fulcrum\Nucleo\Menu::SAAS[$sec],($msg!==''?'<p role="status">'.$msg.'</p>':'').$h.'<div class="grade">'.$partes[$sec].'</div>');
 }catch(DomainException $e){http_response_code(403);pagina('Acesso negado','<p>Acesso restrito à administração da plataforma.</p>');}
 catch(Throwable $e){error_log('[Fulcrum] Falha na plataforma');http_response_code(503);pagina('Plataforma','<p>Serviço indisponível.</p>');}
});
$r->adicionar('GET','/plataforma/provisionamento',static function():void{
 if(\Fulcrum\Nucleo\PlataformaExterna::habilitada()){if(!Permissoes::plataforma(BancoDados::central(),(int)($_SESSION['usuario_id']??0))){http_response_code(403);return;}header('Location: '.\Fulcrum\Nucleo\PlataformaExterna::URL,true,303);return;}
 if(!Autenticacao::autenticado())ir('/login');
 $db=BancoDados::central();$u=(int)$_SESSION['usuario_id'];if(!Permissoes::plataforma($db,$u)){http_response_code(403);return;}
 $h='<section class="painel"><h2>Verificar banco operacional</h2><form method="get"><label>Organização<select name="organizacao_id" required>';
 foreach($db->query('SELECT id,nome FROM organizacoes ORDER BY nome') as $o)$h.='<option value="'.(int)$o['id'].'">'.htmlspecialchars($o['nome'],ENT_QUOTES,'UTF-8').'</option>';
 $h.='</select></label><button>Verificar</button></form></section>';
 $id=filter_var($_GET['organizacao_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
 if($id!==false&&$id!==null){try{$v=\Fulcrum\Modulos\Administracao\Servicos\Provisionamento::verificar($db,$u,$id);$h.='<section class="painel"><h2>Organização #'.$id.'</h2><p>'.(match($v['diagnostico']){'IDENTIDADE_INVALIDA'=>'Identidade do banco incompatível ou ausente. Não libere acesso.','ESTRUTURA_INCOMPLETA'=>'Conexão válida, estrutura básica incompleta.','ESTRUTURA_BASE_OK'=>'Identidade e estrutura básica verificadas.','CONEXAO_INDISPONIVEL'=>'Conexão indisponível. Revise a configuração privada.',default=>'Diagnóstico indisponível.'}).'</p><p>'.($v['faltantes']?'Tabelas não verificadas: '.htmlspecialchars(implode(', ',$v['faltantes']),ENT_QUOTES,'UTF-8'):'Todas as tabelas básicas esperadas estão presentes. A homologação integral permanece necessária.').'</p></section>';}catch(Throwable $e){$h.='<p>Não foi possível verificar a organização.</p>';}}
 pagina('Provisionamento',$h);
});
$r->adicionar('GET','/plataforma/auditoria',static function():void{
 if(\Fulcrum\Nucleo\PlataformaExterna::habilitada()){if(!Permissoes::plataforma(BancoDados::central(),(int)($_SESSION['usuario_id']??0))){http_response_code(403);return;}header('Location: '.\Fulcrum\Nucleo\PlataformaExterna::URL,true,303);return;}
 if(!Autenticacao::autenticado())ir('/login');
 $db=BancoDados::central();$u=(int)$_SESSION['usuario_id'];if(!Permissoes::plataforma($db,$u)){http_response_code(403);return;}
 try{
 $h='<section class="painel"><h3>Indicadores administrativos</h3><ul>';
 foreach(['Organizações ativas'=>'SELECT COUNT(*) FROM organizacoes WHERE ativa=1','Organizações suspensas'=>'SELECT COUNT(*) FROM organizacoes WHERE ativa=0','Usuários ativos'=>'SELECT COUNT(*) FROM usuarios WHERE ativo=1','Assinaturas ativas e vigentes'=>"SELECT COUNT(*) FROM assinaturas WHERE estado='ATIVA' AND inicio<=CURRENT_DATE AND (fim IS NULL OR fim>=CURRENT_DATE)"] as $n=>$sql)$h.='<li>'.$n.': '.(int)$db->query($sql)->fetchColumn().'</li>';
 $h.='</ul></section><section class="painel"><h3>Últimos 200 eventos administrativos</h3><div class="tabela-rolagem"><table><thead><tr><th>Data</th><th>Usuário</th><th>Ação</th></tr></thead><tbody>';
 foreach($db->query('SELECT a.criado_em,a.usuario_id,a.acao FROM auditoria a ORDER BY a.id DESC LIMIT 200') as $l){$h.='<tr>';foreach($l as $v)$h.='<td>'.htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8').'</td>';$h.='</tr>';}
 pagina('Auditoria da plataforma',$h.'</tbody></table></div></section>');
 }catch(Throwable $e){http_response_code(503);pagina('Auditoria','<p>Consulta indisponível.</p>');}
});
$r->adicionar('POST','/plataforma',static function():void{
 if(\Fulcrum\Nucleo\PlataformaExterna::habilitada()){http_response_code(409);pagina('Plataforma SaaS','<p>Operação não realizada. Utilize o Proventus.</p>');return;}
 if(!Autenticacao::autenticado())ir('/login');
 if(!ProtecaoCsrf::validar(is_string($_POST['csrf']??null)?$_POST['csrf']:null)){http_response_code(403);return;}
 $db=BancoDados::central();$u=(int)$_SESSION['usuario_id'];if(!Permissoes::plataforma($db,$u)){http_response_code(403);return;}
 try{\Fulcrum\Modulos\Administracao\Servicos\Plataforma::salvar($db,$u,$_POST);$_SESSION['mensagem_plataforma']='Operação realizada.';}
 catch(DomainException $e){$_SESSION['mensagem_plataforma']=$e->getMessage();}
 catch(Throwable $e){error_log('[Fulcrum] Falha ao salvar plataforma');$_SESSION['mensagem_plataforma']='Não foi possível concluir a operação.';}
 ir('/plataforma?secao='.\Fulcrum\Nucleo\Menu::secaoSaas(is_string($_POST['acao']??null)?$_POST['acao']:''));
});
$r->adicionar('POST','/sair',static function():void{
    if(!ProtecaoCsrf::validar(is_string($_POST['csrf']??null)?$_POST['csrf']:null)){http_response_code(403);return;}
    Sessao::encerrar();ir('/login');
});
$r->executar($_SERVER['REQUEST_METHOD']??'GET',$_SERVER['REQUEST_URI']??'/');
