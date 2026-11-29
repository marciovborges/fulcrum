<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(2);
require dirname(__DIR__).'/bootstrap/iniciar.php';
use Fulcrum\Nucleo\{Ambiente,BancoDados,IdentidadeBanco,Migracoes};
try{
 $id=filter_var($argv[1]??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
 $modo=$argv[2]??'';
 if(!$id||!in_array($modo,['--verificar','--aplicar'],true))throw new RuntimeException('Argumentos invalidos');
 $p='DB_ORG_'.$id.'_';
 if(Ambiente::obter($p.'NOME')===Ambiente::obter('DB_CENTRAL_NOME'))throw new RuntimeException('Banco invalido');
 $db=BancoDados::conectar(Ambiente::obter($p.'HOST'),(int)Ambiente::obter($p.'PORTA','3306'),Ambiente::obter($p.'NOME'),Ambiente::obter($p.'USUARIO'),Ambiente::obter($p.'SENHA'));
 IdentidadeBanco::validar($db,$id);
 $r=Migracoes::consultar($db,'organizacao');$pendentes=[];$lacuna=false;
 foreach($r['linhas'] as $l){
  $f=$l['arquivo'];$estado=$l['estado'];$n=(int)substr($f,0,3);
  if($estado==='REGISTRADA'&&!$lacuna)continue;
  if($estado!=='NAO_REGISTRADA'||$n<10||$n>15)throw new RuntimeException('Historico de migracoes inconsistente');
  $lacuna=true;$pendentes[]=$f;
 }
 foreach($pendentes as $f)echo "Pendente: ".$f.PHP_EOL;
 if($modo==='--verificar')exit(0);
 // O wrapper operacional deve manter manutenção, trava exclusiva e backup.
 foreach($pendentes as $f){
  $sql=file_get_contents(dirname(__DIR__).'/database/migrations/organizacao/'.$f);
  if($sql===false)throw new RuntimeException('Arquivo indisponivel');
  echo "Aplicando: ".$f.PHP_EOL;
  foreach(explode(';',preg_replace('/^--.*$/m','',$sql)) as $comando)if(trim($comando)!=='')$db->exec($comando);
  Migracoes::registrar($db,'organizacao',$f);
 }
 echo "Migracoes registradas.".PHP_EOL;
}catch(Throwable $e){fwrite(STDERR,"Interrompido: ".get_class($e).". Nao repita DDL parcialmente aplicado; confira o banco e o backup.\n");exit(1);}
