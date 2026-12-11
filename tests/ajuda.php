<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/Nucleo/Ajuda.php';
use Fulcrum\Nucleo\Ajuda;
$raiz=dirname(__DIR__);
$arquivos=[$raiz.'/public/index.php',...glob($raiz.'/app/Modulos/*/Rotas/*.php')];
foreach($arquivos as $a){
 preg_match_all("/\\\$r->adicionar\\(\\s*'GET'\\s*,\\s*'([^']+)'/",file_get_contents($a),$m);
 foreach($m[1] as $rota){
  if(in_array($rota,['/saude','/financeiro/documentos/baixar','/comercial/documentos/baixar','/comercial/contratos/catalogo'],true))continue;
  if(!isset(Ajuda::TEXTOS[$rota]))throw new RuntimeException('Ajuda ausente: '.$rota);
 }
}
echo "Ajuda contextual: OK\n";
