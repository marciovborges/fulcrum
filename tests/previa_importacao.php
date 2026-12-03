<?php
declare(strict_types=1);
require __DIR__.'/../bootstrap/iniciar.php';
use Fulcrum\Modulos\Financeiro\Servicos\PreviaImportacao;
$r=PreviaImportacao::analisar("\xEF\xBB\xBFNome;Documento\n\"Silva; Ltda\";001\nInvalida\nAna;002\n",';',1);
if($r!==['cabecalhos'=>['Nome','Documento'],'linhas'=>[['Silva; Ltda','001']],'total'=>3,'invalidas'=>1])throw new RuntimeException('Previa divergente');
$r=PreviaImportacao::analisar("Nome,Obs\nAna,\"linha 1\nlinha 2\"\n");
 // Separador incorreto nao deve ser inferido automaticamente.
if($r['cabecalhos']!==['Nome,Obs'])throw new RuntimeException('Separador inferido');
$r=PreviaImportacao::analisar("Nome,Obs\nAna,\"linha 1\nlinha 2\"\n",',');
if($r['linhas']!==[['Ana',"linha 1\nlinha 2"]])throw new RuntimeException('Campo multilinha');
foreach(["Nome;nome\n","Nome;\n","\xFF",""] as $csv){
 try{PreviaImportacao::analisar($csv);throw new RuntimeException('Arquivo invalido aceito');}catch(DomainException $e){}
}
echo "OK: previa de importacao CSV\n";
