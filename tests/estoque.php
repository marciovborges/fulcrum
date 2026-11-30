<?php
declare(strict_types=1);
require __DIR__.'/../vendor/autoload.php';
use Fulcrum\Modulos\Estoque\Servicos\PoliticaSaldo as P;
foreach([['5','8',false,true,'-3.0000'],['5','5',false,false,'0.0000'],['-3','1',true,false,'-2.0000'],['0.1000','0.0001',false,false,'0.0999']] as [$s,$q,$e,$p,$esperado]){
 if(P::calcular($s,$q,$e,$p)!==$esperado)throw new RuntimeException('Saldo incorreto.');
}
foreach([['5','8',false,false],['-3','1',false,false],['0','0',true,true],['0','-1',true,true],['0','1.00001',true,true],['99999999999999.9999','0.0001',true,true]] as $args){
 try{P::calcular(...$args);throw new RuntimeException('Operação inválida aceita.');}catch(DomainException $e){}
}
echo "Politica de estoque OK\n";
