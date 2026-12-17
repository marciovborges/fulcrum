<?php
declare(strict_types=1);
require dirname(__DIR__).'/vendor/autoload.php';
use Fulcrum\Modulos\Comercial\Servicos\ReajusteAntecipado as R;
$t=['cancelado'=>0,'data_competencia'=>'2027-03-01','valor'=>'1200.00'];
$p=['id'=>12,'valor'=>'1200.00','vencimento'=>'2027-03-10'];
$casos=[
 [$t,[$p],12,false,true],
 [array_replace($t,['cancelado'=>1]),[$p],12,false,false],
 [array_replace($t,['data_competencia'=>'2027-02-01']),[$p],12,false,false],
 [$t,[$p],12,true,false],
 [$t,[$p],13,false,false],
 [$t,[],12,false,false],
 [$t,[$p,$p],12,false,false],
 [$t,[array_replace($p,['valor'=>'1199.99'])],12,false,false],
 [$t,[array_replace($p,['vencimento'=>'2027-03-01'])],12,false,false],
 [$t,[array_replace($p,['vencimento'=>'2027-02-28'])],12,false,false],
];
foreach($casos as $i=>[$titulo,$parcelas,$id,$baixa,$esperado]){
 if(R::elegivel($titulo,$parcelas,$id,'2027-03-01','2027-03-01',$baixa)!==$esperado)throw new RuntimeException('Elegibilidade incorreta: '.$i);
}
echo "Revisão financeira: 10 casos OK\n";
