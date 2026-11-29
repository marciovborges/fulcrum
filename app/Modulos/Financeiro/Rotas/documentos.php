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
