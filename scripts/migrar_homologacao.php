<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'||$argc!==2||!in_array($argv[1],['--verificar','--aplicar'],true))exit(2);
use Fulcrum\Nucleo\{Ambiente,BancoDados,IdentidadeBanco,Migracoes,MigracoesHomologacao};
$aplicar=$argv[1]==='--aplicar';
$etapa='inicializacao da aplicacao';
try{
 require dirname(__DIR__).'/bootstrap/iniciar.php';
 $etapa='configuracao do destino de teste';
 $a=static fn(string $k,string $d='')=>Ambiente::obter($k,$d);
 MigracoesHomologacao::validarDestino($a('APP_AMBIENTE'),$a('DB_CENTRAL_HOST'),$a('DB_CENTRAL_NOME'),$a('DB_ORG_1_HOST'),$a('DB_ORG_1_NOME'),1);
 $etapa='conexao com o banco central';
 $central=BancoDados::central();
 $etapa='conexao com o banco operacional';
 $db=BancoDados::conectar($a('DB_ORG_1_HOST'),(int)$a('DB_ORG_1_PORTA','3306'),$a('DB_ORG_1_NOME'),$a('DB_ORG_1_USUARIO'),$a('DB_ORG_1_SENHA'));
 $etapa='conferencia dos bancos selecionados';
 foreach([[$central,'DB_CENTRAL_NOME'],[$db,'DB_ORG_1_NOME']] as [$con,$k]){
  if($con->query('SELECT DATABASE()')->fetchColumn()!==$a($k))throw new RuntimeException('Destino efetivo invalido.');
 }
 $etapa='privilegios restritos aos bancos de teste';
 foreach([$central,$db] as $con){
  MigracoesHomologacao::validarPermissoes($con->query('SHOW GRANTS')->fetchAll(PDO::FETCH_COLUMN),[$a('DB_CENTRAL_NOME'),$a('DB_ORG_1_NOME')]);
 }
 $etapa='vinculo e identidade da organizacao';
 if((int)$central->query('SELECT COUNT(*) FROM organizacoes')->fetchColumn()!==1||(int)$central->query('SELECT COUNT(*) FROM organizacoes WHERE id=1')->fetchColumn()!==1)throw new RuntimeException('Organizacao ausente.');
 IdentidadeBanco::validar($db,1);
 $etapa='historico de migracoes central';
 $r=Migracoes::consultar($central,'central');
 if(!$r['controle']||count($r['linhas'])!==9)throw new RuntimeException('Historico central invalido.');
 foreach($r['linhas'] as $l)if($l['estado']!=='REGISTRADA')throw new RuntimeException('Historico central invalido.');
 $etapa='historico de migracoes operacional';
 $pendentes=MigracoesHomologacao::pendentes(Migracoes::consultar($db,'organizacao'));
 echo "Destino e identidade: OK\n";
 foreach($pendentes as $f)echo "Pendente: ".$f.PHP_EOL;
 echo "Total pendente: ".count($pendentes).PHP_EOL;
 if(!$aplicar)exit(0);
 $etapa='diretorio privado de homologacao';
 $app=realpath(dirname(__DIR__));
 if(basename($app)!=='fulcrum_app_teste')throw new RuntimeException();
 $base=dirname($app);
 $etapa='travas exclusivas de homologacao';
 $fds=[];
 foreach([7=>$base.'/.homologacao.lock',8=>$app.'/.requisicoes.lock',9=>$base.'/proventus_app_teste/.requisicoes.lock'] as $n=>$arquivo){
  if(is_link($arquivo)||!is_file($arquivo))throw new RuntimeException();
  $fd=fopen('php://fd/'.$n,'r');
  $s=stat($arquivo);$h=$fd?fstat($fd):false;
  if(!$s||!$h||$s['ino']!==$h['ino']||$s['dev']!==$h['dev']||!flock($fd,LOCK_EX|LOCK_NB))throw new RuntimeException();
  $fds[]=$fd;
 }
 $etapa='sinalizadores de manutencao';
 foreach([$app,$base.'/proventus_app_teste'] as $dir)if(!is_file($dir.'/.manutencao')||is_link($dir.'/.manutencao'))throw new RuntimeException();
 $etapa='integridade e identidade do backup';
 $backup=realpath((string)getenv('FULCRUM_BACKUP_HOMOLOGACAO'));
 if(!$backup||dirname($backup)!==$base.'/fulcrum_backups_teste'||!is_file($backup.'/SHA256SUMS'))throw new RuntimeException();
 $manifesto='';
 foreach(['central.sql.gz','org_1.sql.gz','inventario.txt','data-utc.txt'] as $f){
  if(!is_file($backup.'/'.$f)||is_link($backup.'/'.$f))throw new RuntimeException();
  $manifesto.=hash_file('sha256',$backup.'/'.$f).'  '.$f."\n";
 }
 if(file_get_contents($backup.'/SHA256SUMS')!==$manifesto)throw new RuntimeException();
 if(file_get_contents($backup.'/inventario.txt')!=='central '.$a('DB_CENTRAL_NOME')."\n".'org_1 '.$a('DB_ORG_1_NOME')."\n")throw new RuntimeException();
 $etapa='marcador de migracao';
 $marca=$app.'/.migracao_homologacao_iniciada';
 $m=fopen($marca,'x');if(!$m)throw new RuntimeException();
 fclose($m);
 foreach($pendentes as $f){
  $etapa='aplicacao da migracao '.$f;
  $sql=file_get_contents($app.'/database/migrations/organizacao/'.$f);
  if($sql===false)throw new RuntimeException();
  echo "Aplicando: ".$f.PHP_EOL;
  foreach(explode(';',preg_replace('/^--.*$/m','',$sql)) as $comando)if(trim($comando)!=='')$db->exec($comando);
  Migracoes::registrar($db,'organizacao',$f);
 }
 $etapa='conferencia final das migracoes';
 if(MigracoesHomologacao::pendentes(Migracoes::consultar($db,'organizacao'))!==[])throw new RuntimeException();
 $etapa='encerramento do marcador de migracao';
 if(!unlink($marca))throw new RuntimeException();
 echo "Migracoes registradas. Manutencao mantida.\n";
}catch(Throwable $e){
 fwrite(STDERR,"Homologacao interrompida na etapa: ".$etapa.".\n");
 if($aplicar)fwrite(STDERR,"Nao repita DDL sem revisar o estado e o backup.\n");
 exit(1);
}
