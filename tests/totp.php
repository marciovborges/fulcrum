<?php
declare(strict_types=1);
require dirname(__DIR__).'/bootstrap/iniciar.php';
use Fulcrum\Nucleo\Totp;
$s='12345678901234567890';
foreach([59=>'94287082',1111111109=>'07081804',1111111111=>'14050471',1234567890=>'89005924',2000000000=>'69279037',20000000000=>'65353130'] as $t=>$v)if(Totp::codigo($s,intdiv($t,30),8)!==$v)throw new RuntimeException('Vetor RFC 6238 inválido');
if(Totp::base32('foobar')!=='MZXW6YTBOI')throw new RuntimeException('Base32 inválida');
if(Totp::verificar($s,Totp::codigo($s,10),300,10)!==null)throw new RuntimeException('Repetição aceita');
echo "OK: TOTP\n";
