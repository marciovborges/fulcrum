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
