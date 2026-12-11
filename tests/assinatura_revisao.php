<?php
declare(strict_types=1);
require dirname(__DIR__).'/vendor/autoload.php';
use Fulcrum\Modulos\Comercial\Servicos\RevisaoComposicao as R;
$nova=['itens'=>[],'total'=>'750.00'];
$linhas=[['titulo_id'=>1,'parcela_id'=>2,'elegivel'=>true,'anterior'=>'600.00','proposto'=>'750.00']];
$a=R::assinatura(1,2,3,'2027-01-01','600.00',$nova,'Revisão',$linhas);
$casos=[
 R::assinatura(1,2,3,'2027-01-01','600.00',$nova,'Revisão',$linhas)===$a,
 R::assinatura(2,2,3,'2027-01-01','600.00',$nova,'Revisão',$linhas)!==$a,
 R::assinatura(1,2,4,'2027-01-01','600.00',$nova,'Revisão',$linhas)!==$a,
 R::assinatura(1,2,3,'2027-02-01','600.00',$nova,'Revisão',$linhas)!==$a,
 R::assinatura(1,2,3,'2027-01-01','601.00',$nova,'Revisão',$linhas)!==$a,
 R::assinatura(1,2,3,'2027-01-01','600.00',$nova,'Outro',$linhas)!==$a,
 R::assinatura(1,2,3,'2027-01-01','600.00',$nova,'Revisão',[])!==$a,
 R::assinatura(1,2,3,'2027-01-01','600.00',['itens'=>[],'total'=>'751.00'],'Revisão',$linhas)!==$a
];
foreach($casos as $i=>$ok)if(!$ok)throw new RuntimeException('Assinatura: caso '.($i+1));
echo "OK: 8 casos de assinatura de revisão\n";
