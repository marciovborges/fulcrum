<?php
declare(strict_types=1);
require dirname(__DIR__).'/bootstrap/iniciar.php';
use Fulcrum\Modulos\Comercial\Servicos\Indicadores;
foreach(['0'=>'R$ 0,00','1.2'=>'R$ 1,20','1234567.89'=>'R$ 1.234.567,89','999999999999999999999.99'=>'R$ 999.999.999.999.999.999.999,99'] as $entrada=>$esperado){
 if(Indicadores::moeda((string)$entrada)!==$esperado)throw new RuntimeException('Formatacao monetaria incorreta.');
}
echo "Indicadores comerciais: formatacao decimal OK\n";
