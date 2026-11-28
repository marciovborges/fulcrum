<?php
declare(strict_types=1);
require dirname(__DIR__).'/bootstrap/iniciar.php';
use Fulcrum\Nucleo\{CofreMfa,Migracoes,ContextoEmpresa};
putenv('MFA_CHAVE='.base64_encode(random_bytes(32)));
$s=random_bytes(20);$c=CofreMfa::cifrar($s,1);
if(CofreMfa::decifrar($c,1)!==$s)throw new RuntimeException('Cofre inválido');
try{CofreMfa::decifrar($c,2);$falhou=false;}catch(RuntimeException $e){$falhou=true;}
if(!$falhou)throw new RuntimeException('Segredo aceito para outro usuário');
$b=base64_decode($c,true);$b[30]=chr(ord($b[30])^1);
try{CofreMfa::decifrar(base64_encode($b),1);$falhou=false;}catch(RuntimeException $e){$falhou=true;}
if(!$falhou)throw new RuntimeException('Adulteração aceita');
foreach(['central','organizacao'] as $tipo){
 $m=Migracoes::inventario($tipo);if(count($m)<9)throw new RuntimeException('Inventário incompleto');
 foreach($m as $h)if(!preg_match('/^[a-f0-9]{64}$/D',$h))throw new RuntimeException('Checksum inválido');
}
try{ContextoEmpresa::validar([1,3],[1,2]);$falhou=false;}catch(DomainException $e){$falhou=true;}
if(!$falhou)throw new RuntimeException('Empresa não autorizada aceita');
putenv('MFA_CHAVE');
echo "OK: segurança unitária\n";
