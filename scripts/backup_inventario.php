<?php
declare(strict_types=1);
use Fulcrum\Nucleo\{Ambiente,BancoDados,IdentidadeBanco};
if(PHP_SAPI!=='cli'||$argc!==3)exit(1);
require $argv[1].'/bootstrap/iniciar.php';
try {
 umask(0077);
 $dir=$argv[2];
 if(!is_dir($dir)||is_link($dir)||(fileperms($dir)&0077)!==0)throw new RuntimeException();
 $ids=BancoDados::central()->query('SELECT id FROM organizacoes ORDER BY id')->fetchAll(PDO::FETCH_COLUMN);
 $prefixos=['central'=>'DB_CENTRAL_'];
 foreach($ids as $id)$prefixos['org_'.$id]='DB_ORG_'.$id.'_';
 $vistos=[];
 foreach($prefixos as $rotulo=>$p){
  $h=Ambiente::obter($p.'HOST');$n=Ambiente::obter($p.'NOME');$u=Ambiente::obter($p.'USUARIO');$s=Ambiente::obter($p.'SENHA');$porta=(int)Ambiente::obter($p.'PORTA','3306');
  if(!preg_match('/^[A-Za-z0-9_]+$/D',$n)||$h===''||$u===''||$s===''||$porta<1||$porta>65535)throw new RuntimeException();
  $k=strtolower($h).':'.$porta.'/'.$n;if(isset($vistos[$k]))throw new RuntimeException();$vistos[$k]=true;
  if($rotulo!=='central')IdentidadeBanco::validar(BancoDados::conectar($h,$porta,$n,$u,$s),(int)substr($rotulo,4));
  $q=static function(string $v):string {if(preg_match('/[\x00-\x1f\x7f]/',$v))throw new RuntimeException();return '"'.str_replace(['\\','"'],['\\\\','\\"'],$v).'"';};
  $cfg="[client]\nhost=".$q($h)."\nport=".$porta."\nuser=".$q($u)."\npassword=".$q($s)."\n";
  $arquivo=$dir.'/'.$rotulo.'.cnf';
  $f=fopen($arquivo,'x');if(!$f)throw new RuntimeException();
  try{if(fwrite($f,$cfg)!==strlen($cfg)||!fflush($f))throw new RuntimeException();}catch(Throwable $e){fclose($f);unlink($arquivo);throw $e;}
  fclose($f);
  echo $rotulo," ",$n,"\n";
 }
}catch(Throwable $e){fwrite(STDERR,"Falha ao preparar inventario de bancos. Verifique configuracao e identidade.\n");exit(1);}
