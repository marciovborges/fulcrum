<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
require dirname(__DIR__).'/bootstrap/iniciar.php';
use Fulcrum\Nucleo\{BancoDados,Ambiente,IdentidadeBanco,Migracoes};
$falha=false;
$teste=static function(string $nome,callable $f)use(&$falha):void{
 try{if(!$f())throw new RuntimeException();echo "$nome: OK\n";}
 catch(Throwable $e){$falha=true;echo "$nome: FALHA\n";}
};
$teste('PHP >= 8.2',static fn()=>PHP_VERSION_ID>=80200);
foreach(['pdo_mysql','mbstring','sodium','fileinfo','zip'] as $ext)$teste($ext,static fn()=>extension_loaded($ext));
$teste('Banco central',static fn()=>(int)BancoDados::central()->query('SELECT 1')->fetchColumn()===1);
$teste('Migrações centrais registradas',static function(){ $m=Migracoes::consultar(BancoDados::central(),'central');return $m['controle']&&!array_filter($m['linhas'],static fn($l)=>$l['estado']!=='REGISTRADA');});
if(isset($argv[1])){
 $teste('Banco operacional e identidade',static function()use($argv){
  $id=filter_var($argv[1],FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);if(!$id)return false;
  $p='DB_ORG_'.$id.'_';
  $nome=Ambiente::obter($p.'NOME');if($nome===''||$nome===Ambiente::obter('DB_CENTRAL_NOME'))return false;
  $q=BancoDados::central()->prepare('SELECT id FROM organizacoes WHERE id=?');$q->execute([$id]);if(!$q->fetchColumn())return false;
  $db=BancoDados::conectar(Ambiente::obter($p.'HOST'),(int)Ambiente::obter($p.'PORTA','3306'),Ambiente::obter($p.'NOME'),Ambiente::obter($p.'USUARIO'),Ambiente::obter($p.'SENHA'));
  IdentidadeBanco::validar($db,$id);$m=Migracoes::consultar($db,'organizacao');return $m['controle']&&!array_filter($m['linhas'],static fn($l)=>$l['estado']!=='REGISTRADA');
 });
}
exit($falha?1:0);
