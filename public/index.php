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
require $raiz . '/bootstrap/iniciar.php';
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
function pagina(string $titulo,string $conteudo): void {
    $usuario = htmlspecialchars((string)($_SESSION['usuario_nome'] ?? ''), ENT_QUOTES, 'UTF-8');
    $barra = Autenticacao::autenticado() ? '<div class="barra-superior"><button type="button" id="alternar-menu" aria-controls="menu-lateral" aria-expanded="true">Menu</button><span>'.$usuario.'</span><form method="post" action="/sair"><input type="hidden" name="csrf" value="'.ProtecaoCsrf::token().'"><button class="secundario">Sair</button></form></div><p class="breadcrumb">Início / '.htmlspecialchars($titulo,ENT_QUOTES,'UTF-8').'</p>' : '';
    $logado=Autenticacao::autenticado();
    $menu=$logado?'<aside class="lateral" id="menu-lateral"><a class="marca" href="/">FULCRUM</a><small>GESTÃO EMPRESARIAL</small><nav><a href="/">Visão geral</a><a href="/administracao">Administração</a><a href="/cadastros">Cadastros</a><a href="/financeiro">Financeiro</a><span>Relatórios · em breve</span></nav></aside>':'';
    echo '<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'.
    htmlspecialchars($titulo,ENT_QUOTES,'UTF-8').' | Fulcrum</title><link rel="stylesheet" href="/assets/css/estilo.css"></head><body class="'.($logado?'aplicacao':'acesso').'">'.$menu.'<main class="'.($logado?'conteudo':'cartao').'">'.$barra.'<header><h1>FULCRUM</h1><p class="subtitulo">ERP SaaS · Gestão empresarial</p></header><h2>'.
    htmlspecialchars($titulo,ENT_QUOTES,'UTF-8').'</h2>'.$conteudo.'</main><script src="/assets/js/interface.js" defer></script></body></html>';
}
function ir(string $destino): void {header('Location: '.$destino,true,303);exit;}
$r=new Roteador();
$r->adicionar('GET','/login',static function(): void {
    if(Autenticacao::autenticado())ir('/');
    pagina('Acesso ao sistema','<form method="post" action="/login"><input type="hidden" name="csrf" value="'.ProtecaoCsrf::token().'"><label>E-mail<input name="email" type="email" required></label><label>Senha<input name="senha" type="password" required></label><button>Entrar</button></form>');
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
    }catch(Throwable $e){error_log('[Fulcrum] Falha de login: '.$e->getMessage());}
    http_response_code(401);pagina('Acesso não autorizado','<p>Credenciais inválidas ou serviço indisponível.</p><a href="/login">Tentar novamente</a>');
});
$r->adicionar('GET','/',static function():void{
    if(!Autenticacao::autenticado())ir('/login');
    try{
        $lista=GerenciadorOrganizacoes::listar(BancoDados::central(),(int)$_SESSION['usuario_id']);
        $opcoes='<option value="" disabled>Selecione uma organização</option>';
        $ids=array_map('intval',array_column($lista,'id'));
        $atual=(int)($_SESSION['organizacao_id']??0);
        if(!in_array($atual,$ids,true)){unset($_SESSION['organizacao_id'],$_SESSION['empresas_ids']);$atual=0;}
        if(!$atual && count($ids)===1){GerenciadorOrganizacoes::selecionar(BancoDados::central(),(int)$_SESSION['usuario_id'],$ids[0]);$atual=$ids[0];}
        $empresas='';
        if($atual){
            $banco=ContextoEmpresa::banco(BancoDados::central(),(int)$_SESSION['usuario_id'],$atual);
            $permitidas=ContextoEmpresa::listar($banco,(int)$_SESSION['usuario_id']);
            $selecionadas=ContextoEmpresa::atuais($banco,(int)$_SESSION['usuario_id']);
            if(!$selecionadas && count($permitidas)===1){ContextoEmpresa::selecionar($banco,(int)$_SESSION['usuario_id'],[$permitidas[0]['id']]);$selecionadas=[(int)$permitidas[0]['id']];}
            $empresas='<h2>Empresas em visualização</h2><form id="selecao-empresas" method="post" action="/empresas/selecionar"><input type="hidden" name="csrf" value="'.ProtecaoCsrf::token().'">';
            foreach($permitidas as $e){$id=(int)$e['id'];$empresas.='<label class="empresa"><input type="checkbox" name="empresas[]" value="'.$id.'" '.(in_array($id,$selecionadas,true)?'checked':'').'> '.htmlspecialchars($e['nome'],ENT_QUOTES,'UTF-8').'</label>';}
            $empresas.=$permitidas?'<div class="acoes-selecao"><button type="button" id="selecionar-todas">Marcar todas</button><button type="button" id="limpar-selecao">Limpar</button></div><button>Aplicar seleção</button></form>':'<p>Nenhuma empresa autorizada.</p></form>';
            $empresas.='<p>Empresas selecionadas: '.count($selecionadas).'</p>';
        }
        foreach($lista as $org){$opcoes.='<option value="'.(int)$org['id'].'" '.((int)$org['id']===$atual?'selected':'').'>'.htmlspecialchars($org['nome'],ENT_QUOTES,'UTF-8').'</option>';}
        $nome=htmlspecialchars((string)$_SESSION['usuario_nome'],ENT_QUOTES,'UTF-8');
        pagina('Painel inicial','<p>Bem-vindo(a), '.$nome.'.</p><form method="post" action="/organizacao/selecionar"><input type="hidden" name="csrf" value="'.ProtecaoCsrf::token().'"><label>Organização<select name="organizacao_id">'.$opcoes.'</select></label><button>Selecionar organização</button></form><p>Organização atual: '.htmlspecialchars((string)(array_column($lista,'nome','id')[$atual]??'Nenhuma'),ENT_QUOTES,'UTF-8').'</p>'.$empresas.'<form method="post" action="/sair"><input type="hidden" name="csrf" value="'.ProtecaoCsrf::token().'"><button class="secundario">Sair</button></form>');
    }catch(Throwable $e){error_log('[Fulcrum] Erro no painel: '.$e->getMessage());http_response_code(503);pagina('Serviço indisponível','<p>Falha ao carregar organizações.</p>');}
});
$r->adicionar('POST','/organizacao/selecionar',static function():void{
    if(!Autenticacao::autenticado()){http_response_code(401);return;}
    if(!ProtecaoCsrf::validar(is_string($_POST['csrf']??null)?$_POST['csrf']:null)){http_response_code(403);return;}
    try{
        GerenciadorOrganizacoes::selecionar(BancoDados::central(),(int)$_SESSION['usuario_id'],(int)($_POST['organizacao_id']??0));
        session_regenerate_id(true);ir('/');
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
        if(!$formas){http_response_code(403);pagina('Acesso negado','<p>Sem permissão administrativa.</p>');return;}
        $html=isset($_SESSION['mensagem_admin'])?'<p role="status" class="painel">'.htmlspecialchars((string)$_SESSION['mensagem_admin'],ENT_QUOTES,'UTF-8').'</p>':'';unset($_SESSION['mensagem_admin']);$html.='<div class="grade">';
        foreach($formas as $acao=>$campos){
            $html.='<section class="painel"><h3>'.htmlspecialchars(ucfirst(str_replace('_',' ',$acao))).'</h3><form method="post" action="/administracao"><input type="hidden" name="csrf" value="'.ProtecaoCsrf::token().'"><input type="hidden" name="acao" value="'.$acao.'">';
            foreach($campos as $campo){$tipo=$campo==='senha'?'password':($campo==='email'?'email':'text');$html.='<label>'.htmlspecialchars(str_replace('_',' ',$campo)).'<input required type="'.$tipo.'" name="'.$campo.'"></label>';}
            $html.='<button>Salvar</button></form></section>';
        }
        $listas=\Fulcrum\Modulos\Administracao\Servicos\Consultas::listar($db,$u,$org);
        pagina('Administração',$html.'</div>'.\Fulcrum\Modulos\Administracao\Visoes\Tabelas::renderizar($listas));
    }catch(Throwable $e){http_response_code(503);pagina('Serviço indisponível','<p>Não foi possível carregar os cadastros.</p>');}
});
$r->adicionar('POST','/administracao',static function():void{
    if(!Autenticacao::autenticado()){http_response_code(401);return;}
    if(!ProtecaoCsrf::validar(is_string($_POST['csrf']??null)?$_POST['csrf']:null)){http_response_code(403);return;}
    try{
        Cadastros::executar(BancoDados::central(),(int)$_SESSION['usuario_id'],(int)($_SESSION['organizacao_id']??0),is_string($_POST['acao']??null)?$_POST['acao']:'',$_POST);$_SESSION['mensagem_admin']='Operação concluída.';ir('/administracao');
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
        $listas=[];foreach(\Fulcrum\Modulos\Financeiro\Servicos\CadastrosBasicos::TIPOS as $tipo=>$def)$listas[$tipo]=\Fulcrum\Modulos\Financeiro\Servicos\CadastrosBasicos::listar($db,$tipo,$empresas);
        pagina('Cadastros',\Fulcrum\Modulos\Financeiro\Visoes\Cadastros::renderizar($listas,$empresas,$editaveis));
    }catch(DomainException $e){http_response_code(403);pagina('Acesso negado','<a href="/">Voltar</a>');}
    catch(Throwable $e){error_log('[Fulcrum] Falha nos cadastros');http_response_code(503);pagina('Serviço indisponível','<a href="/">Voltar</a>');}
});
$r->adicionar('POST','/cadastros',static function():void{
    if(!Autenticacao::autenticado()){http_response_code(401);return;}
    if(!ProtecaoCsrf::validar(is_string($_POST['csrf']??null)?$_POST['csrf']:null)){http_response_code(403);return;}
    try{\Fulcrum\Modulos\Financeiro\Servicos\CadastrosBasicos::salvar(BancoDados::central(),(int)$_SESSION['usuario_id'],(int)($_SESSION['organizacao_id']??0),$_POST);ir('/cadastros');}
    catch(DomainException $e){http_response_code(403);pagina('Operação recusada','<p>'.htmlspecialchars($e->getMessage(),ENT_QUOTES,'UTF-8').'</p><a href="/cadastros">Voltar</a>');}
    catch(Throwable $e){http_response_code(409);pagina('Operação não concluída','<p>Verifique os dados e registros existentes.</p><a href="/cadastros">Voltar</a>');}
});
$r->adicionar('GET','/financeiro',static function():void{
    if(!Autenticacao::autenticado())ir('/login');
    try{
        $c=BancoDados::central();$u=(int)$_SESSION['usuario_id'];$o=(int)($_SESSION['organizacao_id']??0);
        $n=($_GET['natureza']??'')==='RECEITA'?'RECEITA':'DESPESA';
        [$db,$emp]=\Fulcrum\Modulos\Financeiro\Servicos\CadastrosBasicos::contexto($c,$u,$o,'financeiro.consultar');
        [, $ed]=\Fulcrum\Modulos\Financeiro\Servicos\CadastrosBasicos::contexto($c,$u,$o,'financeiro.editar');
        $ed=array_values(array_filter($ed,static fn($e)=>in_array((int)$e['id'],array_map('intval',array_column($emp,'id')),true)));
        if(!$emp)throw new DomainException('Sem empresa autorizada.');
        $p=\Fulcrum\Modulos\Financeiro\Servicos\ConsultasFinanceiras::parcelas($c,$u,$o,$n);
        pagina($n==='RECEITA'?'Contas a receber':'Contas a pagar',\Fulcrum\Modulos\Financeiro\Visoes\Financeiro::renderizar($db,$emp,$ed,$p,$n));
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
            $q=filter_var($_POST['quantidade']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>360]]);
            $v=\Fulcrum\Modulos\Financeiro\Servicos\Titulos::centavos((string)($_POST['valor']??''));
            $d=DateTimeImmutable::createFromFormat('!Y-m-d',(string)($_POST['vencimento']??''));
            if(!$q||$v<$q||!$d||$d->format('Y-m-d')!==$_POST['vencimento'])throw new DomainException('Parcelamento inválido.');
            $ps=[];$dia=(int)$d->format('d');$base=$d->modify('first day of this month');
            for($i=0;$i<$q;$i++){$m=$base->modify('+'.$i.' months');$dt=$m->setDate((int)$m->format('Y'),(int)$m->format('m'),min($dia,(int)$m->format('t')));$ps[]=['vencimento'=>$dt->format('Y-m-d'),'valor'=>\Fulcrum\Modulos\Financeiro\Servicos\Titulos::decimal(intdiv($v,$q)+($i<$v%$q?1:0))];}
            \Fulcrum\Modulos\Financeiro\Servicos\Titulos::criar($c,$u,$o,$e,$_POST,$ps);
        }elseif($a==='cancelar'){
            $t=filter_var($_POST['titulo_id']??null,FILTER_VALIDATE_INT);
            if(!$t||$t<1)throw new DomainException('Título inválido.');
            \Fulcrum\Modulos\Financeiro\Servicos\Movimentacoes::cancelar($c,$u,$o,$e,$t);
        }elseif(in_array($a,['baixa','estorno'],true)){
            $p=filter_var($_POST['parcela_id']??null,FILTER_VALIDATE_INT);$b=$a==='estorno'?filter_var($_POST['estorno_id']??null,FILTER_VALIDATE_INT):null;
            if(!$p||$p<1||($a==='estorno'&&(!$b||$b<1)))throw new DomainException('Registro inválido.');
            \Fulcrum\Modulos\Financeiro\Servicos\Baixas::registrar($c,$u,$o,$e,$p,$_POST,$b);
        }else throw new DomainException('Operação inválida.');
        ir('/financeiro?natureza='.$n);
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
 $h='<p><a href="/financeiro">Voltar ao financeiro</a></p><form method="get"><label>Início<input type="date" name="inicio" value="'.$e($i).'" required></label><label>Fim<input type="date" name="fim" value="'.$e($f).'" required></label><label>Empresa<select name="empresa"><option value="0">Todas selecionadas</option>';
 foreach($res['empresas'] as $a)$h.='<option value="'.(int)$a['id'].'" '.((int)$a['id']===$empresa?'selected':'').'>'.$e($a['nome']).'</option>';
 $h.='</select></label><label>Conta<select name="conta"><option value="0">Todas</option>';
 foreach($res['contas'] as $a)$h.='<option value="'.(int)$a['id'].'" '.((int)$a['id']===$conta?'selected':'').'>'.$e(($nomes[$a['empresa_id']]??'').' — '.$a['nome']).'</option>';
 $h.='</select></label><button>Consultar</button></form><p>Movimentações de liquidação e transferências. Saldos de abertura não são movimentações.</p><div class="painel"><table><thead><tr><th>Data</th><th>Empresa</th><th>Conta</th><th>Descrição</th><th>Operação</th><th>Valor (R$)</th></tr></thead><tbody>';
 foreach($res['linhas'] as $l)$h.='<tr><td>'.$e($l['dia']).'</td><td>'.$e($nomes[$l['empresa_id']]??'').'</td><td>'.$e($l['conta']).'</td><td>'.$e($l['descricao']).'</td><td>'.$e($l['operacao']).'</td><td>'.$e($l['valor']).'</td></tr>';
 $h.='</tbody></table><p>Página '.$p.'</p>';
 $url=static fn($n)=>'/financeiro/extrato?'.http_build_query(['inicio'=>$i,'fim'=>$f,'empresa'=>$empresa,'conta'=>$conta,'pagina'=>$n]);
 if($p>1)$h.='<a href="'.$e($url($p-1)).'">Anterior</a> ';
 if($res['mais']&&$p<100000)$h.='<a href="'.$e($url($p+1)).'">Próxima</a>';
 pagina('Extrato financeiro',$h.'</div>');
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
 ir('/financeiro/disponibilidades');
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
 $h='<p><a href="/financeiro">Voltar ao financeiro</a></p><form method="get"><label>Início<input type="date" name="inicio" value="'.$e($i).'" required></label><label>Fim<input type="date" name="fim" value="'.$e($f).'" required></label><button>Consultar</button></form><p>Empresas autorizadas selecionadas. Transferências internas excluídas. Projeção baseada no saldo em aberto atual, por vencimento, inclusive atrasados no período.</p>';
 foreach($ls as $tipo=>$linhas){$h.='<section class="painel"><h3>'.ucfirst($tipo).'</h3><table><thead><tr><th>Data</th><th>Natureza</th><th>Valor líquido (R$)</th></tr></thead><tbody>';
 foreach($linhas as $l)$h.='<tr><td>'.$e($l['dia']).'</td><td>'.$e($l['natureza']).'</td><td>'.$e($l['valor']).'</td></tr>';
 $h.='</tbody></table></section>';}
 pagina('Fluxo de caixa',$h);
 }catch(DomainException $e){http_response_code(400);pagina('Consulta recusada','<a href="/financeiro">Voltar</a>');}
 catch(Throwable $e){error_log('[Fulcrum] Falha no fluxo de caixa');http_response_code(503);pagina('Serviço indisponível','<a href="/financeiro">Voltar</a>');}
});
$r->adicionar('POST','/sair',static function():void{
    if(!ProtecaoCsrf::validar(is_string($_POST['csrf']??null)?$_POST['csrf']:null)){http_response_code(403);return;}
    Sessao::encerrar();ir('/login');
});
$r->executar($_SERVER['REQUEST_METHOD']??'GET',$_SERVER['REQUEST_URI']??'/');
