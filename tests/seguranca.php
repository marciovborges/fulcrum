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
$csrf=\Fulcrum\Nucleo\ProtecaoCsrf::class;
$_SESSION=[];
if($csrf::validar(str_repeat('a',64))||isset($_SESSION['csrf']))throw new RuntimeException('Validacao criou token CSRF');
$_SESSION['csrf']=['invalido'];
if($csrf::validar('invalido'))throw new RuntimeException('CSRF invalido aceito');
$t=$csrf::token();
if(!$csrf::validar($t)||$csrf::validar(null)||$csrf::validar($t.'x'))throw new RuntimeException('Validacao CSRF incorreta');
$_SESSION=[];
if($csrf::validar($t))throw new RuntimeException('Token de sessao anterior aceito');
putenv('MFA_CHAVE');
echo "OK: segurança unitária\n";

 // Valida diagnóstico sem registrar mensagens ou parâmetros sensíveis.
 $log=tempnam(sys_get_temp_dir(),'fulcrum-incidente-');
 if($log===false)throw new RuntimeException('Falha ao criar log descartável');
 $anterior=ini_get('error_log');
 try{
  ini_set('error_log',$log);
  $ex=new PDOException('SEGREDO_DE_TESTE',0);
  $ex->errorInfo=['42S22',1054,'SEGREDO_DE_TESTE'];
  \Fulcrum\Nucleo\Incidentes::registrar('teste.pdo',$ex);
  $saida=file_get_contents($log);
  if($saida===false||str_contains($saida,'SEGREDO_DE_TESTE')||!str_contains($saida,'"codigo_driver":1054')||!str_contains($saida,'"arquivo":"seguranca.php"')||!str_contains($saida,'"linha":'))throw new RuntimeException('Diagnóstico inseguro ou incompleto');
 }finally{ini_set('error_log',(string)$anterior);unlink($log);}
 echo "OK: diagnóstico privado de incidentes\n";
