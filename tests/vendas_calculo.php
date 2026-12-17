<?php
declare(strict_types=1);
require __DIR__.'/../vendor/autoload.php';
use Fulcrum\Modulos\Vendas\Servicos\Calculo as C;

foreach ([
 ['1','10.50','0','10.50'],
 ['3','0.10','0','0.30'],
 ['0.5','0.01','0','0.01'],
 ['0.4999','0.01','0','0.00'],
 ['1.2345','10.00','0.35','12.00'],
 ['2','10','20','0.00'],
 ['1','9999999999999.99','0','9999999999999.99'],
] as [$q,$p,$d,$esperado]) {
 if (C::item($q,$p,$d)!==$esperado) throw new RuntimeException('Total de venda incorreto.');
}
foreach ([
 ['0','1','0'], ['-1','1','0'], ['1.00001','1','0'],
 ['1','1.001','0'], ['1','-1','0'], ['1','1','1.01'],
 ['2','9999999999999.99','0'], ['1','1e2','0'],
] as $args) {
 try { C::item(...$args); throw new RuntimeException('Venda inválida aceita.'); }
 catch (DomainException $e) {}
}
echo "Calculo monetario de vendas OK\n";
