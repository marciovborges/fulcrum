<?php
declare(strict_types=1);
require dirname(__DIR__).'/bootstrap/iniciar.php';
use Fulcrum\Modulos\Comercial\Servicos\CalendarioContratual as C;
$c=['inicio'=>'2026-02-15','termino'=>null,'primeira_competencia'=>'2026-02-01','situacao'=>'ATIVO','proporcional'=>1,'mes_cobranca'=>'SEGUINTE','dia_geracao'=>1,'dia_vencimento'=>1];
$r=C::calcular($c,'2026-02-01',100000,['2026-03-02']);
if($r!==['competencia'=>'2026-02-01','geracao'=>'2026-03-01','vencimento'=>'2026-03-03','centavos'=>50000])throw new RuntimeException('Cálculo contratual divergente.');
$c['situacao']='SUSPENSO';if(C::calcular($c,'2026-02-01',100000,[])!==null)throw new RuntimeException('Suspensão ignorada.');
$c['situacao']='ATIVO';$c['proporcional']=0;$c['mes_cobranca']='PROPRIO';$c['dia_vencimento']=31;
$r=C::calcular($c,'2026-02-01',100000,[]);if($r['vencimento']!=='2026-03-02'||$r['centavos']!==100000)throw new RuntimeException('Vencimento divergente.');
echo "OK: calendário contratual\n";

use Fulcrum\Modulos\Comercial\Servicos\ParcelamentoContratual as P;
if(P::calcular('100.00',3,'DIVIDIR')!==['33.34','33.33','33.33'])throw new RuntimeException('Rateio de centavos divergente.');
if(P::calcular('1500.00',3,'REPETIR')!==['1500.00','1500.00','1500.00'])throw new RuntimeException('Repetição divergente.');
$plano=P::planejar('100.00',3,'DIVIDIR','2028-01-31','2028-01-01',1);
if(array_column($plano,'vencimento')!==['2028-01-31','2028-02-29','2028-03-31'])throw new RuntimeException('Vencimentos mensais divergentes.');
$ajustes=[['valor'=>'40.00'],['valor'=>'30.00'],['valor'=>'30.00']];
if(array_column(P::personalizar($plano,$ajustes),'valor')!==['40.00','30.00','30.00'])throw new RuntimeException('Personalização divergente.');
$ajustes[0]['valor']='41.00';
try{P::personalizar($plano,$ajustes);throw new RuntimeException('Total divergente aceito.');}catch(DomainException $e){}
echo "OK: parcelamento contratual\n";
