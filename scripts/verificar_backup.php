<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
try{
 $arquivo=$argv[1]??'';$acao=$argv[2]??'verificar';
 if(!in_array($acao,['registrar','verificar'],true)||!is_file($arquivo)||is_link($arquivo)||!is_readable($arquivo)||filesize($arquivo)===0)throw new RuntimeException('Arquivo inválido.');
 $hash=hash_file('sha256',$arquivo);if($hash===false)throw new RuntimeException('Falha de leitura.');
 $manifesto=$arquivo.'.sha256';
 if($acao==='registrar'){
  umask(0077);$f=fopen($manifesto,'x');if(!$f)throw new RuntimeException('Manifesto já existe ou indisponível.');
  try{if(fwrite($f,$hash.PHP_EOL)!==strlen($hash.PHP_EOL)||!fflush($f))throw new RuntimeException('Falha de escrita.');}catch(Throwable $e){fclose($f);unlink($manifesto);throw $e;}
  fclose($f);
 }else{
  if(!is_file($manifesto)||is_link($manifesto)||filesize($manifesto)>128)throw new RuntimeException('Manifesto inválido.');
  $esperado=trim((string)file_get_contents($manifesto));
  if(!preg_match('/^[a-f0-9]{64}$/D',$esperado)||!hash_equals($esperado,$hash))throw new RuntimeException('Integridade divergente.');
 }
 echo "OK: checksum SHA-256\n";
}catch(Throwable $e){fwrite(STDERR,"Falha na operação de integridade do backup.\n");exit(1);}
