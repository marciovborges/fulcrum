<?php
declare(strict_types=1);
require dirname(__DIR__).'/bootstrap/iniciar.php';
use Fulcrum\Modulos\Financeiro\Servicos\Parcelamento as P;
function conferir($a,$b):void{if($a!==$b)throw new RuntimeException('Parcelamento divergente.');}
conferir(array_column(P::gerar('100.00','2026-01-31',3),'vencimento'),['2026-01-31','2026-02-28','2026-03-31']);
conferir(array_column(P::gerar('100.00','2026-12-10',3,'quinzenal'),'vencimento'),['2026-12-10','2026-12-25','2027-01-09']);
conferir(array_column(P::gerar('100.00','2026-01-01',3,'prazos',30,[0,15,45]),'valor'),['33.34','33.33','33.33']);
conferir(array_column(P::gerar('10','2026-01-01',2,'intervalo',45),'vencimento'),['2026-01-01','2026-02-15']);
try{P::gerar('10','2026-01-01',2,'prazos',30,[30,15]);throw new RuntimeException('Prazo inválido aceito.');}catch(DomainException $e){}
echo "OK: parcelamento flexível\n";
