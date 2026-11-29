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
echo "Integracao comercial: OK\n";
