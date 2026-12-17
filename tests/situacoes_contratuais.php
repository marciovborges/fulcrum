<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/Modulos/Comercial/Servicos/Contratos.php';
use Fulcrum\Modulos\Comercial\Servicos\Contratos;
foreach(['ATIVO','SUSPENSO','ENCERRADO','CANCELADO'] as $a)foreach(['ATIVO','SUSPENSO','ENCERRADO','CANCELADO','INVALIDO'] as $b){
 $esperado=($a==='ATIVO'&&in_array($b,['SUSPENSO','ENCERRADO','CANCELADO'],true))||($a==='SUSPENSO'&&in_array($b,['ATIVO','ENCERRADO','CANCELADO'],true));
 if(Contratos::transicao($a,$b)!==$esperado)throw new RuntimeException('Transição incorreta');
}
echo "Situações contratuais: OK\n";
