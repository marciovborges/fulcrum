<?php
declare(strict_types=1);
use Fulcrum\Nucleo\Autenticacao;
use Fulcrum\Nucleo\BancoDados;
use Fulcrum\Nucleo\ProtecaoCsrf;
use Fulcrum\Modulos\Financeiro\Servicos\Documentos;
$r->adicionar('GET','/financeiro/documentos/baixar',static function():void{
    if(!Autenticacao::autenticado())ir('/login');
    try{
        $e=filter_var($_GET['empresa']??null,FILTER_VALIDATE_INT);$c=filter_var($_GET['titulo']??null,FILTER_VALIDATE_INT);$id=filter_var($_GET['documento']??null,FILTER_VALIDATE_INT);
        if(!$e||!$c||!$id||min($e,$c,$id)<1)throw new DomainException('Documento inválido.');
        $d=Documentos::obter(BancoDados::central(),(int)$_SESSION['usuario_id'],(int)($_SESSION['organizacao_id']??0),$e,$c,$id);
        header('Content-Type: application/octet-stream');
        header("Content-Disposition: attachment; filename=\"documento-".$id."\"; filename*=UTF-8''".rawurlencode($d['nome_original']));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        header('Content-Length: '.strlen($d['conteudo']));
        echo $d['conteudo'];exit;
    }catch(DomainException $x){http_response_code(404);pagina('Documento indisponível','<a href="/">Voltar</a>');}
});

$r->adicionar('GET','/financeiro/documentos',static function():void{
 if(!Autenticacao::autenticado())ir('/login');
 try{
 $e=filter_var($_GET['empresa']??null,FILTER_VALIDATE_INT);$t=filter_var($_GET['titulo']??null,FILTER_VALIDATE_INT);
 if(!$e||!$t||min($e,$t)<1)throw new DomainException('Título inválido.');
 $central=BancoDados::central();$u=(int)$_SESSION['usuario_id'];$o=(int)($_SESSION['organizacao_id']??0);
 [$db,$emp]=\Fulcrum\Modulos\Financeiro\Servicos\CadastrosBasicos::contexto($central,$u,$o,'financeiro.consultar');
 if(!in_array($e,array_map('intval',array_column($emp,'id')),true))throw new DomainException('Empresa não autorizada.');
 $q=$db->prepare('SELECT descricao,natureza FROM titulos_financeiros WHERE empresa_id=? AND id=?');$q->execute([$e,$t]);$titulo=$q->fetch(PDO::FETCH_ASSOC);if(!$titulo)throw new DomainException('Título indisponível.');
 $editar=false;try{\Fulcrum\Modulos\Financeiro\Servicos\Edicao::contexto($central,$u,$o,$e);$editar=true;}catch(DomainException $x){}
 $esc=static fn($x)=>htmlspecialchars((string)$x,ENT_QUOTES,'UTF-8');
 $base='/financeiro/documentos?empresa='.$e.'&amp;titulo='.$t;
 $form=static fn($acao)=>'<form method="post" enctype="multipart/form-data" action="/financeiro/documentos"><input type="hidden" name="csrf" value="'.$esc(ProtecaoCsrf::token()).'"><input type="hidden" name="empresa" value="'.$e.'"><input type="hidden" name="titulo" value="'.$t.'"><input type="hidden" name="acao" value="'.$acao.'">';
 $h='<div class="painel"><h3>'.$esc($titulo['descricao']).'</h3>';
 if($editar){
 $h.=$form('anexar').'<label>Vincular a<select name="vinculo"><option value="0:0">Título inteiro</option>';
 $q=$db->prepare('SELECT p.id,p.numero,b.id baixa,b.data_baixa,b.estorno_de FROM parcelas_financeiras p LEFT JOIN baixas_financeiras b ON b.empresa_id=p.empresa_id AND b.parcela_id=p.id WHERE p.empresa_id=? AND p.titulo_id=? ORDER BY p.numero,b.id');$q->execute([$e,$t]);$vistos=[];
 foreach($q->fetchAll(PDO::FETCH_ASSOC) as $p){$pid=(int)$p['id'];if(!isset($vistos[$pid])){$h.='<option value="'.$pid.':0">Parcela '.$esc($p['numero']).'</option>';$vistos[$pid]=true;}if($p['baixa'])$h.='<option value="'.$pid.':'.(int)$p['baixa'].'">Parcela '.$esc($p['numero']).' / '.($p['estorno_de']?'Estorno':'Baixa').' #'.(int)$p['baixa'].' - '.$esc($p['data_baixa']).'</option>';}
 $h.='</select></label><label>Tipo<select name="tipo" required>';
 foreach(['NOTA_FISCAL'=>'Nota fiscal','FATURA'=>'Fatura','BOLETO'=>'Boleto','COMPROVANTE'=>'Comprovante','COBRANCA'=>'Cobrança','OUTRO'=>'Outro'] as $k=>$l)$h.='<option value="'.$k.'">'.$l.'</option>';
 $h.='</select></label><label>Descrição<input name="descricao" maxlength="180" required></label><label class="ui-anexo">Selecionar documento<input type="file" name="arquivo" accept=".pdf,.jpg,.jpeg,.png" required><small>Formatos PDF, JPEG e PNG. Limite de 10 MiB. Envio obrigatório.</small></label><div class="ui-acoes ui-rodape-formulario"><button class="ui-acao ui-novo">Anexar</button></div></form>';
 }
 foreach(Documentos::listar($central,$u,$o,$e,$t) as $d){
 $id=(int)$d['id'];$h.='<div class="painel"><strong>'.$esc($d['nome_original']).'</strong><p>'.$esc($d['descricao']).' | '.$esc($d['tipo']).' | '.$esc($d['criado_em']).' | '.($d['arquivado_em']?'Arquivado':'Ativo').'</p><p>Parcela ID: '.$esc($d['parcela_id']??'-').' / Baixa ID: '.$esc($d['baixa_id']??'-').'</p><a class="acao-icone" data-icone="baixar" title="Baixar documento" aria-label="Baixar documento" href="/financeiro/documentos/baixar?empresa='.$e.'&amp;titulo='.$t.'&amp;documento='.$id.'">Baixar</a>';
 if($editar){
  $acao=$d['arquivado_em']?'restaurar':'arquivar';$rotulo=$d['arquivado_em']?'Restaurar':'Arquivar';$janela='doc-fin-'.$id;
  $h.='<button type="button" class="acao-icone" data-icone="'.$acao.'" data-janela="'.$janela.'" title="'.$rotulo.' documento" aria-label="'.$rotulo.' documento" aria-haspopup="dialog">'.$rotulo.'</button>';
  $h.='<dialog id="'.$janela.'" class="janela-sobreposta" aria-labelledby="'.$janela.'-titulo"><header class="janela-sobreposta-cabecalho"><h3 id="'.$janela.'-titulo">'.$rotulo.' documento</h3><button type="button" class="janela-fechar" aria-label="Fechar">×</button></header><section class="janela-sobreposta-corpo"><p>Confirme a operação para '.$esc($d['nome_original']).'.</p>'.$form($acao).'<input type="hidden" name="documento" value="'.$id.'"><button>Confirmar '.$rotulo.'</button></form></section></dialog>';
 }
 $h.='</div>';
 }
 pagina('Documentos financeiros',$h.'</div><a href="/financeiro?natureza='.$esc($titulo['natureza']).'">Voltar</a>');
 }catch(DomainException $x){http_response_code(403);pagina('Operação recusada','<a href="/financeiro">Voltar</a>');}
});
$r->adicionar('POST','/financeiro/documentos',static function():void{
 if(!Autenticacao::autenticado())ir('/login');
 if(!ProtecaoCsrf::validar(is_string($_POST['csrf']??null)?$_POST['csrf']:null)){http_response_code(403);return;}
 $e=filter_var($_POST['empresa']??null,FILTER_VALIDATE_INT);$t=filter_var($_POST['titulo']??null,FILTER_VALIDATE_INT);
 if(!$e||!$t||min($e,$t)<1){http_response_code(400);return;}
 try{
 $central=BancoDados::central();$u=(int)$_SESSION['usuario_id'];$o=(int)($_SESSION['organizacao_id']??0);
 $acao=$_POST['acao']??'';
 if($acao==='anexar'){
 $v=$_POST['vinculo']??'';if(!is_string($v)||!preg_match('/^\d{1,18}:\d{1,18}$/D',$v))throw new DomainException('Vínculo inválido.');
 [$p,$b]=array_map('intval',explode(':',$v));
 Documentos::anexar($central,$u,$o,$e,$t,$_FILES['arquivo']??[],(string)($_POST['tipo']??''),(string)($_POST['descricao']??''),$p?:null,$b?:null);
 }elseif(in_array($acao,['arquivar','restaurar'],true)){
 $id=filter_var($_POST['documento']??null,FILTER_VALIDATE_INT);if(!$id||$id<1)throw new DomainException('Documento inválido.');
 Documentos::arquivar($central,$u,$o,$e,$t,$id,$acao==='arquivar');
 }else throw new DomainException('Operação inválida.');
 ir('/financeiro/documentos?empresa='.$e.'&titulo='.$t);
 }catch(DomainException $x){http_response_code(400);pagina('Operação recusada','<p>'.htmlspecialchars($x->getMessage(),ENT_QUOTES,'UTF-8').'</p><a href="/financeiro/documentos?empresa='.$e.'&amp;titulo='.$t.'">Voltar</a>');}
});
