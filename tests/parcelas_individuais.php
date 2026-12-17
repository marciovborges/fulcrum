<?php
declare(strict_types=1);
require dirname(__DIR__).'/bootstrap/iniciar.php';
use Fulcrum\Modulos\Financeiro\Servicos\Edicao;
$d=['modo'=>'datas','valor'=>'100.00','parcelas_personalizadas'=>"2026-12-10;40,00\n2027-01-03;60.00"];
$p=Edicao::parcelamento($d);
if($p!==[['vencimento'=>'2026-12-10','valor'=>'40.00'],['vencimento'=>'2027-01-03','valor'=>'60.00']])throw new RuntimeException('Parcelas individuais divergentes.');
foreach(["2026-02-30;100","2026-12-10;99","2026-12-10;0"] as $linha){
 try{Edicao::parcelamento(array_replace($d,['parcelas_personalizadas'=>$linha]));throw new RuntimeException('Entrada inválida aceita.');}catch(DomainException $e){}
}
echo "OK: parcelas individuais\n";
