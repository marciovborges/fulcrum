<?php
declare(strict_types=1);
if(getenv('FULCRUM_CI')!=='1'||getenv('GITHUB_ACTIONS')!=='true')throw new RuntimeException('Exclusivo do ambiente CI isolado.');
require dirname(__DIR__).'/vendor/autoload.php';
use Fulcrum\Modulos\Comercial\Servicos\Cobrancas;
use Fulcrum\Modulos\Comercial\Servicos\Indicadores;
$db=new PDO('mysql:host=127.0.0.1;port=3306;charset=utf8mb4','root','fulcrum_ci_local',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false]);
function conferir(bool $ok,string $msg):void{if(!$ok)throw new RuntimeException($msg);}
foreach(['central','organizacao'] as $tipo){
 $nome='fulcrum_ci_'.$tipo;
 $db->exec('CREATE DATABASE '.$nome.' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
 $db->exec('USE '.$nome);
 $arquivos=glob(dirname(__DIR__).'/database/migrations/'.$tipo.'/*.sql');sort($arquivos);
 foreach($arquivos as $arquivo){
  echo 'Migracao: '.basename($arquivo)."\n";
  $sql=file_get_contents($arquivo);
  foreach(explode(';',preg_replace('/^--.*$/m','',$sql)) as $comando)if(trim($comando)!=='')$db->exec($comando);
 }
}
$db->exec("INSERT INTO empresas(id,nome) VALUES(1,'A'),(2,'B')");
$db->exec("INSERT INTO pessoas(id,empresa_id,nome,tipo,cliente) VALUES(1,1,'Cliente A','JURIDICA',1),(2,2,'Cliente B','JURIDICA',1)");
$db->exec("INSERT INTO categorias_financeiras(id,empresa_id,nome,natureza) VALUES(1,1,'Mensalidades','RECEITA'),(2,2,'Mensalidades','RECEITA')");
$db->exec("INSERT INTO contratos(id,empresa_id,pessoa_id,categoria_id,numero,descricao,inicio,primeira_competencia,dia_geracao,dia_vencimento,mes_cobranca) VALUES(1,1,1,1,'A1','Teste A','2026-01-01','2026-01-01',1,10,'PROPRIO'),(2,2,2,2,'B1','Teste B','2026-01-01','2026-01-01',1,10,'PROPRIO')");
$db->exec("INSERT INTO contratos_valores VALUES(1,1,'2026-01-01',100.00),(2,2,'2026-01-01',250.00)");
$hoje='2026-01-20';$mes='2026-01-01';
conferir(Cobrancas::pendencias($db,1,$hoje)['contagens']['ELEGIVEL']===1,'Diagnostico inicial');
$id=Cobrancas::processar($db,1,1,1,$mes,$hoje,true);
conferir(is_int($id)&&$id>0,'Emissao inicial');
conferir(Cobrancas::processar($db,1,1,1,$mes,$hoje,true)===null,'Duplicidade');
conferir(Cobrancas::pendencias($db,1,$hoje)['contagens']['EMITIDA']===1,'Diagnostico apos emissao');
try{Cobrancas::processar($db,1,2,1,$mes,$hoje,true);throw new RuntimeException('Acesso cruzado permitido');}catch(DomainException $e){}
conferir(!$db->inTransaction(),'Rollback');
conferir(Indicadores::consultar($db,1,$hoje)['MRR nominal']==='R$ 100,00','MRR individual');
conferir(Indicadores::consultar($db,[1,2],$hoje)['MRR nominal']==='R$ 350,00','MRR consolidado');
conferir(Indicadores::financeiros($db,[1,2],$hoje)['resumo']['Principal vencido']==='R$ 100,00','Saldo vencido');
conferir(Indicadores::financeiros($db,2,$hoje)['resumo']['Saldo contratual em aberto']==='R$ 0,00','Isolamento financeiro');
$db->exec("INSERT INTO contas_financeiras(id,empresa_id,nome,tipo) VALUES(1,1,'Caixa teste','CAIXA')");
$q=$db->prepare('SELECT id FROM parcelas_financeiras WHERE empresa_id=1 AND titulo_id=?');$q->execute([$id]);$parcela=(int)$q->fetchColumn();
$q=$db->prepare("INSERT INTO baixas_financeiras(empresa_id,parcela_id,conta_id,data_baixa,principal,estorno_de) VALUES(1,?,1,'2026-01-20',40.00,?)");
$q->execute([$parcela,null]);$baixa=(int)$db->lastInsertId();
conferir(Indicadores::financeiros($db,1,$hoje)['resumo']['Principal vencido']==='R$ 60,00','Baixa parcial');
$q->execute([$parcela,$baixa]);
conferir(Indicadores::financeiros($db,1,$hoje)['resumo']['Principal vencido']==='R$ 100,00','Estorno');
$db->exec("UPDATE contratos SET situacao='SUSPENSO' WHERE id=2");
conferir(Cobrancas::processar($db,1,2,2,$mes,$hoje,true)===null,'Suspenso nao emite');
$db->exec("UPDATE contratos SET situacao='ATIVO' WHERE id=2");
$db->exec("INSERT INTO contratos_situacoes(empresa_id,contrato_id,anterior,nova,motivo,usuario_id,criado_em) VALUES(2,2,'ATIVO','SUSPENSO','Teste',1,'2026-01-05 12:00:00'),(2,2,'SUSPENSO','ATIVO','Teste',1,'2026-01-15 12:00:00')");
conferir(Cobrancas::pendencias($db,2,$hoje)['contagens']['REVISAO']===1,'Suspensao exige revisao');
conferir(Cobrancas::processar($db,1,2,2,$mes,$hoje,true)===null,'Lote bloqueia suspensao anterior');
conferir((int)$db->query('SELECT COUNT(*) FROM contratos_cobrancas')->fetchColumn()===1,'Sem gravacoes indevidas');
// Mantém o contrato bloqueado até iniciar dois processos independentes.
$db->beginTransaction();
$db->query('SELECT id FROM contratos WHERE empresa_id=1 AND id=1 FOR UPDATE')->fetchColumn();
$processos=[];
try{
 for($n=0;$n<2;$n++){
  $p=proc_open([PHP_BINARY,__DIR__.'/concorrencia_cobrancas_worker.php'],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);
  if(!is_resource($p))throw new RuntimeException('Falha ao iniciar worker');
  fclose($pipes[0]);$processos[]=[$p,$pipes];
 }
 usleep(500000);
 $db->commit();
 $resultados=[];
 foreach($processos as [$p,$pipes]){
  $saida=stream_get_contents($pipes[1]);$erro=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);
  conferir(proc_close($p)===0,'Worker falhou: '.$erro);$resultados[]=trim($saida);
 }
 sort($resultados);
 conferir($resultados===['EMITIDA','IGNORADA'],'Resultado concorrente inesperado');
 conferir((int)$db->query("SELECT COUNT(*) FROM contratos_cobrancas WHERE empresa_id=1 AND contrato_id=1 AND competencia='2026-02-01'")->fetchColumn()===1,'Duplicidade concorrente');
}finally{if($db->inTransaction())$db->rollBack();}
echo "Integracao comercial: OK\n";
