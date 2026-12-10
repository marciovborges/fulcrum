<?php
declare(strict_types=1);
require dirname(__DIR__).'/vendor/autoload.php';
use Fulcrum\Modulos\Financeiro\Servicos\PeriodoConsulta as P;
$hoje=new DateTimeImmutable('2027-01-01');
foreach([
 ['hoje',['2027-01-01','2027-01-01']],
 ['semana',['2026-12-28','2027-01-03']],
 ['anterior',['2026-12-01','2026-12-31']],
 ['atual',['2027-01-01','2027-01-31']],
 ['proximo',['2027-02-01','2027-02-28']],
 ['todos',[null,null]]
] as [$p,$esperado])if(P::resolver($p,null,null,$hoje)!==$esperado)throw new RuntimeException('Periodo incorreto: '.$p);
if(P::resolver('atual',null,null,new DateTimeImmutable('2028-02-29'))!==['2028-02-01','2028-02-29'])throw new RuntimeException('Ano bissexto.');
if(P::resolver('personalizado','2027-01-05','2027-02-02')!==['2027-01-05','2027-02-02'])throw new RuntimeException('Personalizado.');
foreach([['invalido',null,null],['personalizado',null,'2027-02-01'],['personalizado','2027-02-29','2027-03-01'],['personalizado','2027-03-01','2027-02-01']] as $args){
 try{P::resolver(...$args);}catch(DomainException $e){continue;}
 throw new RuntimeException('Periodo invalido aceito.');
}
echo "Periodos financeiros: 12 casos OK\n";
