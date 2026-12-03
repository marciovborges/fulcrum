<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'||$argc!==2)exit(2);
try{
 $dir=realpath($argv[1]);
 if(!$dir||is_link($argv[1])||basename(dirname($dir))!=='fulcrum_candidatos_teste'||(fileperms($dir)&0077)!==0)throw new RuntimeException();
 $arquivos=['fulcrum.tar.gz','proventus.tar.gz','fulcrum.lista','proventus.lista','commits.txt'];
 $esperados=array_merge($arquivos,['SHA256SUMS']);sort($esperados);
 $presentes=array_values(array_diff(scandir($dir),['.','..']));sort($presentes);
 if($presentes!==$esperados)throw new RuntimeException();
 foreach($esperados as $f)if(!is_file($dir.'/'.$f)||is_link($dir.'/'.$f))throw new RuntimeException();
 $manifesto='';
 foreach($arquivos as $f)$manifesto.=hash_file('sha256',$dir.'/'.$f).'  '.$f."\n";
 if(file_get_contents($dir.'/SHA256SUMS')!==$manifesto)throw new RuntimeException();
 if(!preg_match('/^fulcrum [a-f0-9]{40}\nproventus [a-f0-9]{40}\n$/D',file_get_contents($dir.'/commits.txt')))throw new RuntimeException();
 foreach(['fulcrum','proventus'] as $nome){
  $lista=file($dir.'/'.$nome.'.lista',FILE_IGNORE_NEW_LINES);
  if(!$lista||!in_array('public/index.php',$lista,true))throw new RuntimeException();
  foreach($lista as $p)if($p===''||$p[0]==='/'||preg_match('~(^|/)(\.\.|\.env|\.git)(/|$)~',$p)||preg_match('/[\x00-\x1f\x7f]/',$p))throw new RuntimeException();
 }
 echo "Manifesto e inventarios dos candidatos: OK\n";
}catch(Throwable $e){fwrite(STDERR,"Pacote de homologacao invalido.\n");exit(1);}
