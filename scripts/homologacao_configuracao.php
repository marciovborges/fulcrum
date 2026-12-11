<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
if($argc!==3)exit(2);
$falha=false;
$teste=static function(string $nome,bool $ok)use(&$falha):void{
 echo $nome.': '.($ok?'OK':'FALHA').PHP_EOL;
 if(!$ok)$falha=true;
};
try{
 foreach([1,2] as $i)if(!is_file($argv[$i].'/bootstrap/iniciar.php'))exit(2);
 require $argv[1].'/bootstrap/iniciar.php';
 require $argv[2].'/bootstrap/iniciar.php';
 $f=\Fulcrum\Nucleo\Ambiente::class;
 $p=\Proventus\Nucleo\Ambiente::class;
 foreach(['DB_CENTRAL_HOST','DB_CENTRAL_NOME'] as $k){
  $a=$f::obter($k);$b=$p::obter($k);
  $teste($k.' compartilhado',$a!==''&&hash_equals($a,$b));
 }
 $teste('Porta central compartilhada',$f::obter('DB_CENTRAL_PORTA','3306')===$p::obter('DB_CENTRAL_PORTA','3306'));
 $a=base64_decode($f::obter('MFA_CHAVE'),true);$b=base64_decode($p::obter('MFA_CHAVE'),true);
 $teste('Chave MFA compartilhada',is_string($a)&&is_string($b)&&strlen($a)===32&&hash_equals($a,$b));
 unset($a,$b);
 foreach(['PROVENTUS_HABILITADO','RECUPERACAO_HABILITADA','MFA_HABILITADA','SESSAO_SEGURA'] as $k)$teste('Fulcrum '.$k,$f::obter($k)==='true');
 $teste('Proventus SESSAO_SEGURA',$p::obter('SESSAO_SEGURA','true')==='true');
}catch(Throwable $e){echo "Configuracao compartilhada: FALHA\n";exit(1);}
exit($falha?1:0);
