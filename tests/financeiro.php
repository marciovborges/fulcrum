<?php
declare(strict_types=1);
require dirname(__DIR__).'/bootstrap/iniciar.php';
use Fulcrum\Modulos\Financeiro\Servicos\Titulos;
foreach(['0.01'=>1,'12.34'=>1234,'100'=>10000] as $v=>$c){
 if(Titulos::centavos((string)$v)!==$c)throw new RuntimeException('Conversão monetária incorreta');
}
foreach(['-1','1.001','1e3','1,25'] as $v){
 try{Titulos::centavos($v);}catch(DomainException $e){continue;}
 throw new RuntimeException('Valor inválido aceito');
}
echo "OK: conversão monetária\n";
