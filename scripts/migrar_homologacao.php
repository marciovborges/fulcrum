<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'||$argc!==2||$argv[1]!=='--verificar')exit(2);
require dirname(__DIR__).'/bootstrap/iniciar.php';
use Fulcrum\Nucleo\{Ambiente,BancoDados,IdentidadeBanco,Migracoes,MigracoesHomologacao};
try{
 $a=static fn(string $k,string $d='')=>Ambiente::obter($k,$d);
 MigracoesHomologacao::validarDestino($a('APP_AMBIENTE'),$a('DB_CENTRAL_HOST'),$a('DB_CENTRAL_NOME'),$a('DB_ORG_1_HOST'),$a('DB_ORG_1_NOME'),1);
 $central=BancoDados::central();
 $db=BancoDados::conectar($a('DB_ORG_1_HOST'),(int)$a('DB_ORG_1_PORTA','3306'),$a('DB_ORG_1_NOME'),$a('DB_ORG_1_USUARIO'),$a('DB_ORG_1_SENHA'));
 foreach([[$central,'DB_CENTRAL_NOME'],[$db,'DB_ORG_1_NOME']] as [$con,$k]){
  if($con->query('SELECT DATABASE()')->fetchColumn()!==$a($k))throw new RuntimeException('Destino efetivo invalido.');
 }
 foreach([$central,$db] as $con){
  MigracoesHomologacao::validarPermissoes($con->query('SHOW GRANTS')->fetchAll(PDO::FETCH_COLUMN),[$a('DB_CENTRAL_NOME'),$a('DB_ORG_1_NOME')]);
 }
 if((int)$central->query('SELECT COUNT(*) FROM organizacoes')->fetchColumn()!==1||(int)$central->query('SELECT COUNT(*) FROM organizacoes WHERE id=1')->fetchColumn()!==1)throw new RuntimeException('Organizacao ausente.');
 IdentidadeBanco::validar($db,1);
 $r=Migracoes::consultar($central,'central');
 if(!$r['controle']||count($r['linhas'])!==9)throw new RuntimeException('Historico central invalido.');
 foreach($r['linhas'] as $l)if($l['estado']!=='REGISTRADA')throw new RuntimeException('Historico central invalido.');
 $pendentes=MigracoesHomologacao::pendentes(Migracoes::consultar($db,'organizacao'));
 echo "Destino e identidade: OK\n";
 foreach($pendentes as $f)echo "Pendente: ".$f.PHP_EOL;
 echo "Total pendente: ".count($pendentes).PHP_EOL;
}catch(Throwable $e){fwrite(STDERR,"Verificacao de homologacao interrompida. Nenhuma DDL executada.\n");exit(1);}
