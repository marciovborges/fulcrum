<?php
declare(strict_types=1);
require dirname(__DIR__).'/vendor/autoload.php';
use Fulcrum\Modulos\Comercial\Servicos\ValoresContratuais as V;
$casos=[
 [V::ajustar('195.00','10','5'),'200.00'],
 [V::ajustar('0.01','0','0.01'),'0.00'],
 [V::total([['quantidade'=>'2','preco'=>'75','desconto'=>'10'],['quantidade'=>'1','preco'=>'100']],'5','15'),'230.00'],
 [V::parcelas('100',3,'DIVIDIR'),['33.34','33.33','33.33']],
 [V::parcelas('1500',12,'REPETIR'),array_fill(0,12,'1500.00')],
 [V::total([['quantidade'=>'1','preco'=>'0']]),'0.00'],
];
foreach($casos as [$real,$esperado])if($real!==$esperado)throw new RuntimeException('Resultado contratual incorreto.');
foreach([fn()=>V::ajustar('10','0','10.01'),fn()=>V::ajustar('9999999999999.99','0.01','0'),fn()=>V::parcelas('0.01',2,'DIVIDIR'),fn()=>V::parcelas('10',0,'REPETIR'),fn()=>V::parcelas('10',2,'OUTRO'),fn()=>V::total([]),fn()=>V::total([['quantidade'=>'1','preco'=>'10']],'0','11')] as $caso){
 try{$caso();}catch(DomainException $e){continue;}
 throw new RuntimeException('Entrada inválida aceita.');
}
echo "Valores contratuais: 13 casos OK\n";
