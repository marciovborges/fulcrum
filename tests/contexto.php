<?php
declare(strict_types=1);
require dirname(__DIR__).'/bootstrap/iniciar.php';
use Fulcrum\Nucleo\ContextoEmpresa;
if(ContextoEmpresa::validar(['1','2','2'],[1,2])!==[1,2]) throw new RuntimeException('Seleção incorreta');
foreach([[3],[],['1x'],[['1']]] as $ids){
    try{ContextoEmpresa::validar($ids,[1,2]);}catch(DomainException $e){continue;}
    throw new RuntimeException('Seleção inválida aceita');
}
echo "OK: validação de contexto multiempresa\n";
