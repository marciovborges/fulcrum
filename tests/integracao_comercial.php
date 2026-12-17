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
  if($tipo==='organizacao'&&str_starts_with(basename($arquivo),'010_')){
   $db->exec('INSERT INTO identidade_organizacao VALUES(1,1)');
   foreach($arquivos as $anteriorArquivo){
    if((int)basename($anteriorArquivo)>=10)break;
    \Fulcrum\Nucleo\Migracoes::registrar($db,'organizacao',basename($anteriorArquivo));
   }

   $db->exec("INSERT INTO empresas(id,nome) VALUES(90,'Empresa anterior')");
   $db->exec("INSERT INTO pessoas(id,empresa_id,nome,tipo,cliente) VALUES(90,90,'Cliente anterior','JURIDICA',1)");
   $db->exec("INSERT INTO categorias_financeiras(id,empresa_id,nome,natureza) VALUES(90,90,'Receita anterior','RECEITA')");
   $db->exec("INSERT INTO contas_financeiras(id,empresa_id,nome,tipo) VALUES(90,90,'Caixa anterior','CAIXA')");
   $db->exec("INSERT INTO titulos_financeiros(id,empresa_id,pessoa_id,categoria_id,natureza,descricao,data_emissao,data_competencia,valor) VALUES(90,90,90,90,'RECEITA','Titulo anterior','2025-12-01','2025-12-01',123.45)");
   $db->exec("INSERT INTO parcelas_financeiras(id,empresa_id,titulo_id,numero,vencimento,valor) VALUES(90,90,90,1,'2025-12-10',123.45)");
   $db->exec("INSERT INTO baixas_financeiras(id,empresa_id,parcela_id,conta_id,data_baixa,principal) VALUES(90,90,90,90,'2025-12-10',23.45)");
  }
  if($tipo==='organizacao'&&(int)basename($arquivo)>=10)break;
  echo 'Migracao: '.basename($arquivo)."\n";
  $sql=file_get_contents($arquivo);
  foreach(explode(';',preg_replace('/^--.*$/m','',$sql)) as $comando)if(trim($comando)!=='')$db->exec($comando);
 }
}
$processo=proc_open(['sh',__DIR__.'/executor_migracao_ci.sh'],[0=>['pipe','r'],1=>STDOUT,2=>STDERR],$pipes);
conferir(is_resource($processo),'Inicio do executor protegido');
fclose($pipes[0]);
conferir(proc_close($processo)===0,'Executor protegido');
foreach(\Fulcrum\Nucleo\Migracoes::consultar($db,'organizacao')['linhas'] as $linha)conferir($linha['estado']==='REGISTRADA','Registro de migracao');
conferir($db->query("SELECT tipo_categoria FROM categorias_financeiras WHERE empresa_id=90 AND id=90")->fetchColumn()==='ANALITICA','Categoria anterior preservada');
conferir($db->query('SELECT categoria_pai_id FROM categorias_financeiras WHERE empresa_id=90 AND id=90')->fetchColumn()===null,'Categoria anterior permanece na raiz');
conferir((int)$db->query('SELECT socio FROM pessoas WHERE empresa_id=90 AND id=90')->fetchColumn()===0,'Migracao preserva classificacao anterior');
$anterior=$db->query("SELECT t.valor,p.valor AS parcela,b.principal,t.observacoes FROM titulos_financeiros t JOIN parcelas_financeiras p ON p.empresa_id=t.empresa_id AND p.titulo_id=t.id JOIN baixas_financeiras b ON b.empresa_id=p.empresa_id AND b.parcela_id=p.id WHERE t.empresa_id=90 AND t.id=90")->fetch(PDO::FETCH_ASSOC);
conferir($anterior!==false&&$anterior['valor']==='123.45'&&$anterior['parcela']==='123.45'&&$anterior['principal']==='23.45'&&$anterior['observacoes']===null,'Preservacao financeira apos migracoes');
$db->exec("INSERT INTO empresas(id,nome) VALUES(1,'A'),(2,'B')");
$db->exec("INSERT INTO pessoas(id,empresa_id,nome,tipo,cliente) VALUES(1,1,'Cliente A','JURIDICA',1),(2,2,'Cliente B','JURIDICA',1)");
$db->exec("INSERT INTO categorias_financeiras(id,empresa_id,nome,natureza) VALUES(1,1,'Mensalidades','RECEITA'),(2,2,'Mensalidades','RECEITA')");
$db->exec("INSERT INTO contratos(id,empresa_id,pessoa_id,categoria_id,numero,descricao,inicio,primeira_competencia,dia_geracao,dia_vencimento,mes_cobranca) VALUES(1,1,1,1,'A1','Teste A','2026-01-01','2026-01-01',1,10,'PROPRIO'),(2,2,2,2,'B1','Teste B','2026-01-01','2026-01-01',1,10,'PROPRIO')");
$db->exec("INSERT INTO contratos_valores VALUES(1,1,'2026-01-01',100.00),(2,2,'2026-01-01',250.00)");

$docs=\Fulcrum\Modulos\Financeiro\Servicos\DocumentosPessoa::class;
conferir($docs::normalizar('12.abc.345/01de-35')==='12ABC34501DE35','Normalizacao CNPJ alfanumerico');
foreach([['52998224725','FISICA'],['11222333000181','JURIDICA'],['12ABC34501DE35','JURIDICA']] as [$doc,$tipo]){
 conferir($docs::valido($doc,$tipo),'Documento valido '.$tipo);
 conferir(!$docs::valido(substr($doc,0,-1).(((int)substr($doc,-1)+1)%10),$tipo),'Digito verificador incorreto');
}
foreach(['00000000000','11111111111','12345678901'] as $doc)conferir(!$docs::valido($doc,'FISICA'),'CPF invalido');
conferir(!$docs::valido('52998224725','JURIDICA'),'Tipo de documento incompatível');
echo "Validacao documental OK\n";

$parcelamento=\Fulcrum\Modulos\Comercial\Servicos\ParcelamentoContratual::class;
conferir($parcelamento::calcular('100.00',3,'DIVIDIR')===['33.34','33.33','33.33'],'Divisao exata em centavos');
conferir($parcelamento::calcular('1500.00',3,'REPETIR')===['1500.00','1500.00','1500.00'],'Repeticao do valor');
$plano=$parcelamento::planejar('100.00',3,'DIVIDIR','2028-01-31','2028-01-01',1);
conferir(array_column($plano,'vencimento')===['2028-01-31','2028-02-29','2028-03-31'],'Calendario mensal bissexto');
$plano=$parcelamento::planejar('100.00',3,'DIVIDIR','2028-01-31','2028-01-01',1,30);
conferir(array_column($plano,'vencimento')===['2028-01-31','2028-03-01','2028-03-31'],'Intervalo fixo de trinta dias');
conferir(array_column($plano,'competencia')===['2028-01-01','2028-02-01','2028-03-01'],'Competencias mensais independentes do vencimento');
$personalizado=$parcelamento::personalizar($plano,[['valor'=>'40.00','observacao'=>'Primeira'],['valor'=>'30.00'],['valor'=>'30.00']]);
conferir(array_column($personalizado,'valor')===['40.00','30.00','30.00'],'Redistribuicao preserva total');
foreach([[['valor'=>'41.00'],['valor'=>'30.00'],['valor'=>'30.00']],[['competencia'=>'2028-02-01'],[],[]],[[]]] as $ajustes){
 $rejeitado=false;try{$parcelamento::personalizar($plano,$ajustes);}catch(DomainException $ex){$rejeitado=true;}
 conferir($rejeitado,'Personalizacao contratual invalida rejeitada');
}

$db->beginTransaction();
try{
 $db->exec("UPDATE pessoas SET apelido='Apelido CI 123',nome_fantasia='Fantasia CI 123' WHERE empresa_id=1 AND id=1");
 $db->exec("UPDATE pessoas SET apelido='Apelido CI 123' WHERE empresa_id=2 AND id=2");
 $svc=\Fulcrum\Modulos\Financeiro\Servicos\CadastrosBasicos::class;
 foreach(['Apelido CI 123','Fantasia CI 123'] as $busca){
  $p=$svc::paginar($db,'pessoas',[['id'=>1,'nome'=>'A']],['busca'=>$busca]);
  conferir($p['total']===1&&(int)$p['registros'][0]['id']===1,'Pesquisa complementar e isolamento');
 }
}finally{$db->rollBack();}
echo "Calculo de parcelas e pesquisa complementar OK\n";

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


conferir(Indicadores::financeiros($db,1,'2026-01-19')['resumo']['Principal vencido']==='R$ 100,00','Baixa futura excluida da referencia');
$q->execute([$parcela,$baixa]);
conferir(Indicadores::financeiros($db,1,$hoje)['resumo']['Principal vencido']==='R$ 100,00','Estorno');

$db->exec('UPDATE baixas_financeiras SET data_baixa=\'2026-01-21\' WHERE estorno_de='.(int)$baixa);
conferir(Indicadores::financeiros($db,1,$hoje)['resumo']['Principal vencido']==='R$ 60,00','Estorno futuro excluido da referencia');
conferir(Indicadores::financeiros($db,[1,2],'2026-01-21')['resumo']['Principal vencido']==='R$ 100,00','Estorno na referencia consolidada');
$db->exec('UPDATE baixas_financeiras SET data_baixa=\'2026-01-20\' WHERE estorno_de='.(int)$baixa);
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
// Baixas concorrentes: duas tentativas de consumir 70 de um saldo de 100.
$worker= <<<'PHP'
 require $argv[1];
 $db=new PDO('mysql:host=127.0.0.1;port=3306;dbname=fulcrum_ci_organizacao;charset=utf8mb4','root','fulcrum_ci_local',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false]);
 $db->beginTransaction();
 try{
  \Fulcrum\Modulos\Financeiro\Servicos\Baixas::registrarNaTransacao($db,1,1,(int)$argv[2],['data_baixa'=>'2026-01-22','conta_id'=>1,'principal'=>'70.00']);
  $db->commit();echo 'ACEITA';
 }catch(DomainException $e){$db->rollBack();if($e->getMessage()!=='Valor de baixa inválido.')throw $e;echo 'RECUSADA';}
 PHP;
$processos=[];$resultados=[];
try{
 $db->beginTransaction();
 $db->query('SELECT id FROM empresas WHERE id=1 FOR UPDATE')->fetchColumn();
 for($i=0;$i<2;$i++){
  $p=proc_open([PHP_BINARY,'-r',$worker,dirname(__DIR__).'/vendor/autoload.php',(string)$parcela],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);
  if(!is_resource($p))throw new RuntimeException('Falha ao iniciar worker de baixa');
  fclose($pipes[0]);$processos[]=[$p,$pipes];
 }
 usleep(300000);$db->commit();
 foreach($processos as [$p,$pipes]){
  $resultados[]=trim(stream_get_contents($pipes[1]));$erro=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);
  conferir(proc_close($p)===0,'Worker baixa: '.$erro);
 }
 sort($resultados);conferir($resultados===['ACEITA','RECUSADA'],'Baixa concorrente respeita saldo');
 $q=$db->prepare('SELECT id FROM baixas_financeiras WHERE empresa_id=1 AND parcela_id=? AND data_baixa=? AND principal=70 AND estorno_de IS NULL');$q->execute([$parcela,'2026-01-22']);$ids=$q->fetchAll(PDO::FETCH_COLUMN);
 conferir(count($ids)===1,'Uma unica baixa concorrente');
 $db->beginTransaction();
 \Fulcrum\Modulos\Financeiro\Servicos\Baixas::registrarNaTransacao($db,1,1,$parcela,['data_baixa'=>'2026-01-22'],(int)$ids[0]);
 $db->commit();
}finally{if($db->inTransaction())$db->rollBack();}
// Contexto real dos serviços, com perfis diferentes por empresa.
$central=new PDO('mysql:host=127.0.0.1;port=3306;dbname=fulcrum_ci_central;charset=utf8mb4','root','fulcrum_ci_local',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$central->exec("INSERT INTO usuarios(id,nome,email,senha_hash) VALUES(1,'Operador','operador@example.invalid','teste')");
$central->exec("INSERT INTO organizacoes(id,nome,identificador) VALUES(1,'Organizacao A','a'),(2,'Organizacao B','b')");
$central->exec("INSERT INTO usuarios_organizacoes(usuario_id,organizacao_id) VALUES(1,1)");

$db->exec("INSERT INTO usuarios_empresas(usuario_id,empresa_id) VALUES(1,1),(1,2)");
$db->exec("INSERT INTO perfis(id,nome) VALUES(1,'Comercial e financeiro'),(2,'Somente comercial')");
$db->exec("INSERT INTO perfis_permissoes VALUES(1,'comercial.consultar'),(1,'comercial.cobrar'),(1,'financeiro.consultar'),(1,'financeiro.editar'),(2,'comercial.consultar')");
$db->exec("INSERT INTO usuarios_empresas_perfis VALUES(1,1,1),(1,2,2)");
foreach(['HOST'=>'127.0.0.1','PORTA'=>'3306','NOME'=>'fulcrum_ci_organizacao','USUARIO'=>'root','SENHA'=>'fulcrum_ci_local'] as $k=>$v)putenv('DB_ORG_1_'.$k.'='.$v);
$provisionamento=\Fulcrum\Modulos\Administracao\Servicos\Provisionamento::class;
$central->exec("INSERT INTO usuarios(id,nome,email,senha_hash,administrador_plataforma) VALUES(97,'Plataforma CI','plataforma97@example.invalid','teste',1)");
try{$provisionamento::verificar($central,1,1);throw new RuntimeException('Provisionamento sem autorizacao');}catch(DomainException $e){}
$diagnostico=$provisionamento::verificar($central,97,1);
conferir($diagnostico['diagnostico']==='ESTRUTURA_BASE_OK'&&$diagnostico['faltantes']===[],'Provisionamento base');
$db->exec('UPDATE identidade_organizacao SET organizacao_id=2');
try{conferir($provisionamento::verificar($central,97,1)['diagnostico']==='IDENTIDADE_INVALIDA','Identidade incompatível');}
finally{$db->exec('UPDATE identidade_organizacao SET organizacao_id=1');}
putenv('DB_ORG_1_NOME=fulcrum_ci_banco_inexistente');
try{conferir($provisionamento::verificar($central,97,1)['diagnostico']==='CONEXAO_INDISPONIVEL','Banco indisponível');}
finally{putenv('DB_ORG_1_NOME=fulcrum_ci_organizacao');}
echo "Integracao provisionamento OK\n";
 // Master inicial provisionado sem perfil operacional.
 $central->exec("INSERT INTO usuarios(id,nome,email,senha_hash) VALUES(96,'Master inicial CI','master96@example.invalid','teste')");
 $central->exec("INSERT INTO usuarios_organizacoes(usuario_id,organizacao_id,administrador) VALUES(96,1,1)");
 $db->exec("INSERT INTO usuarios_empresas(usuario_id,empresa_id) VALUES(96,1)");
 $permissaoMaster=\Fulcrum\Nucleo\Permissoes::class;
 conferir($permissaoMaster::empresa($central,96,1,1,'financeiro.editar'),'Master sem perfil tem acesso vinculado');
 conferir(!$permissaoMaster::empresa($central,96,1,2,'financeiro.editar'),'Master sem vinculo negado');
 conferir(!$permissaoMaster::plataforma($central,96),'Master nao e administrador global');
 $db->exec('UPDATE usuarios_empresas SET ativo=0 WHERE usuario_id=96');
 conferir(!$permissaoMaster::empresa($central,96,1,1,'financeiro.editar'),'Revogacao do vinculo master');
 // Simula o token emitido pelo Proventus na base central compartilhada.
 $recuperacao=\Fulcrum\Nucleo\RecuperacaoSenha::class;
 $token=bin2hex(random_bytes(32));
 $central->prepare('INSERT INTO recuperacoes_senha(usuario_id,token_hash,expira_em,criado_em) VALUES(96,?,UTC_TIMESTAMP()-INTERVAL 1 SECOND,UTC_TIMESTAMP())')->execute([hash('sha256',$token)]);
 try{$recuperacao::redefinir($central,$token,'SenhaNovaCI123!');throw new RuntimeException('Token expirado aceito');}catch(DomainException $e){}
 $central->exec('UPDATE recuperacoes_senha SET expira_em=UTC_TIMESTAMP()+INTERVAL 30 MINUTE WHERE usuario_id=96');
 $versao=(int)$central->query('SELECT versao_sessao FROM usuarios WHERE id=96')->fetchColumn();
 $recuperacao::redefinir($central,$token,'SenhaNovaCI123!');
 $credencial=$central->query('SELECT senha_hash,versao_sessao FROM usuarios WHERE id=96')->fetch(PDO::FETCH_ASSOC);
 conferir(password_verify('SenhaNovaCI123!',$credencial['senha_hash'])&&(int)$credencial['versao_sessao']===$versao+1,'Ativacao e revogacao de sessoes');
 try{$recuperacao::redefinir($central,$token,'OutraSenhaCI123!');throw new RuntimeException('Token reutilizado');}catch(DomainException $e){}
 conferir(!$central->inTransaction(),'Ativacao sem transacao residual');
 // Ciclo de ativação SaaS: convite consumido não substitui organização e assinatura ativas.
 $central->exec("INSERT INTO planos(id,nome,limite_empresas,limite_usuarios,mensalidade) VALUES(96,'Plano primeiro acesso',3,5,0)");
 $central->exec("INSERT INTO assinaturas(organizacao_id,plano_id,inicio,estado) VALUES(1,96,CURRENT_DATE,'ATIVA')");
 $assinaturaInicial=(int)$central->lastInsertId();
 putenv('PROVENTUS_HABILITADO=true');
 try{
  $db->exec('UPDATE usuarios_empresas SET ativo=1 WHERE usuario_id=96');
  $central->exec('UPDATE organizacoes SET ativa=0 WHERE id=1');
  try{$permissaoMaster::empresa($central,96,1,1,'financeiro.editar');throw new RuntimeException('Organizacao em provisionamento bloqueada: acesso indevido');}catch(DomainException $e){conferir($e->getMessage()==='Organização não autorizada.','Organizacao em provisionamento bloqueada');}
  $central->exec('UPDATE organizacoes SET ativa=1 WHERE id=1');
  conferir($permissaoMaster::empresa($central,96,1,1,'financeiro.editar'),'Primeiro acesso apos ativacao SaaS');
  conferir(!$permissaoMaster::empresa($central,96,1,2,'financeiro.editar'),'Primeiro acesso restrito a empresa inicial');
  $central->exec("UPDATE assinaturas SET estado='SUSPENSA' WHERE id=".$assinaturaInicial);
  try{$permissaoMaster::empresa($central,96,1,1,'financeiro.editar');throw new RuntimeException('Suspensao revoga acesso do master: acesso indevido');}catch(DomainException $e){conferir($e->getMessage()==='Organização não autorizada.','Suspensao revoga acesso do master');}
  $central->exec("UPDATE assinaturas SET estado='ATIVA' WHERE id=".$assinaturaInicial);
  conferir($permissaoMaster::empresa($central,96,1,1,'financeiro.editar'),'Reativacao restabelece acesso autorizado');
 }finally{
  putenv('PROVENTUS_HABILITADO=false');
  $central->exec('UPDATE organizacoes SET ativa=1 WHERE id=1');
  $central->exec('DELETE FROM assinaturas WHERE id='.$assinaturaInicial);
  $central->exec('DELETE FROM planos WHERE id=96');
 }
 echo "Ciclo de primeiro acesso SaaS OK\n";
 $db->exec('DELETE FROM usuarios_empresas WHERE usuario_id=96');
 $central->exec('DELETE FROM usuarios_organizacoes WHERE usuario_id=96');
 $central->exec('DELETE FROM usuarios WHERE id=96');

$_SESSION=['empresas_ids'=>[1,2]];
$ctx=\Fulcrum\Modulos\Financeiro\Servicos\CadastrosBasicos::class;
[, $com]=$ctx::contexto($central,1,1,'comercial.consultar');
[, $fin]=$ctx::contexto($central,1,1,'financeiro.consultar');
conferir(array_map('intval',array_column($com,'id'))===[1,2],'Escopo comercial');
conferir(array_map('intval',array_column($fin,'id'))===[1],'Escopo financeiro');
try{Cobrancas::gerar($central,1,1,2,2,$mes);throw new RuntimeException('Emissao sem permissao');}catch(DomainException $e){}
try{\Fulcrum\Nucleo\ContextoEmpresa::banco($central,1,2);throw new RuntimeException('Organizacao indevida');}catch(DomainException $e){}
// Fechamento contábil: competência, natureza, cancelamento e isolamento.
$db->exec("INSERT INTO categorias_financeiras(id,empresa_id,nome,natureza) VALUES(3,1,'Despesas A','DESPESA'),(4,2,'Despesas B','DESPESA')");
$db->exec("INSERT INTO titulos_financeiros(empresa_id,pessoa_id,categoria_id,natureza,descricao,data_emissao,data_competencia,valor,cancelado) VALUES
(1,1,3,'DESPESA','Despesa janeiro','2025-12-20','2026-01-01',123.45,0),
(1,1,3,'DESPESA','Despesa fim janeiro','2026-01-31','2026-01-31',0.55,0),
(1,1,3,'DESPESA','Despesa fevereiro','2026-01-31','2026-02-01',50.00,0),
(1,1,3,'DESPESA','Cancelada','2026-01-01','2026-01-01',80.00,1),
(2,2,4,'DESPESA','Outra empresa','2026-01-01','2026-01-01',900.00,0)");
$fechamento=\Fulcrum\Modulos\Financeiro\Servicos\FechamentoContabil::class;
$f=$fechamento::consultar($central,1,1,1,'2026-01');
conferir(count($f['linhas'])===2,'Fechamento: natureza, competência e cancelamento');
conferir((string)$f['total']==='124.00','Fechamento: soma exata');
conferir($f['sem']===2&&$f['fiscal']===2&&$f['baixas']===0,'Fechamento: pendências documentais');
$titulo=(int)$f['linhas'][0]['id'];
$q=$db->prepare("INSERT INTO parcelas_financeiras(empresa_id,titulo_id,numero,vencimento,valor) VALUES(1,?,1,'2026-01-20',123.45)");
$q->execute([$titulo]);$parcelaDespesa=(int)$db->lastInsertId();
$q=$db->prepare("INSERT INTO baixas_financeiras(empresa_id,parcela_id,conta_id,data_baixa,principal) VALUES(1,?,1,'2026-01-20',40.00)");
$q->execute([$parcelaDespesa]);$baixaDespesa=(int)$db->lastInsertId();
$f=$fechamento::consultar($central,1,1,1,'2026-01');
conferir($f['baixas']===1,'Baixa sem comprovante');
$q=$db->prepare("INSERT INTO financeiro_documentos(empresa_id,titulo_id,parcela_id,baixa_id,tipo,descricao,nome_original,mime,tamanho,sha256,conteudo,usuario_id) VALUES(1,?,?,?,?, 'Teste','teste.txt','text/plain',1,?,'x',1)");
$q->execute([$titulo,null,null,'NOTA_FISCAL',hash('sha256','x')]);
$q->execute([$titulo,$parcelaDespesa,$baixaDespesa,'COMPROVANTE',hash('sha256','x')]);$comprovante=(int)$db->lastInsertId();
$f=$fechamento::consultar($central,1,1,1,'2026-01');
conferir($f['sem']===1&&$f['fiscal']===1&&$f['baixas']===0,'Documentos ativos reconhecidos');
$db->exec('UPDATE financeiro_documentos SET arquivado_em=NOW() WHERE id='.$comprovante);
$f=$fechamento::consultar($central,1,1,1,'2026-01');
conferir($f['baixas']===1,'Comprovante arquivado nao atende pendencia');
$q=$db->prepare("INSERT INTO baixas_financeiras(empresa_id,parcela_id,conta_id,data_baixa,principal,estorno_de) VALUES(1,?,1,'2026-01-21',40.00,?)");
$q->execute([$parcelaDespesa,$baixaDespesa]);
$f=$fechamento::consultar($central,1,1,1,'2026-01');
conferir($f['baixas']===0,'Baixa estornada nao exige comprovante');
// Exportação real: conteúdo, manifesto e exclusão de documentos arquivados.
$pacote=\Fulcrum\Modulos\Financeiro\Servicos\PacoteContabil::class;
$arquivo=$pacote::gerar($central,1,1,1,'2026-01');
$zip=new ZipArchive();
try{
 conferir($zip->open($arquivo)===true,'Abertura ZIP');
 $manifesto=json_decode($zip->getFromName('manifesto.json'),true,512,JSON_THROW_ON_ERROR);
 conferir($manifesto['empresa']===1&&$manifesto['competencia']==='2026-01','Identidade do pacote');
 conferir(count($manifesto['documentos'])===1,'Somente documento ativo');
 $doc=$manifesto['documentos'][0];
 conferir($doc['tipo']==='NOTA_FISCAL'&&$zip->getFromName($doc['arquivo'])==='x','Conteudo fiscal');
 conferir(hash('sha256',$zip->getFromName($doc['arquivo']))===$doc['sha256'],'Integridade do manifesto');
 $csv=$zip->getFromName('relacao-despesas.csv');
 $fluxo=fopen('php://temp','w+');
 $fechamento::escreverCsv($fluxo,$fechamento::consultar($central,1,1,1,'2026-01'));
 rewind($fluxo);$avulso=stream_get_contents($fluxo);fclose($fluxo);
 conferir($csv===$avulso,'CSV avulso e ZIP devem ser identicos');
 conferir(str_starts_with($csv,"\xEF\xBB\xBF"),'CSV com BOM UTF-8');
 conferir(str_contains($csv,'Emissão')&&str_contains($csv,'Documento'),'Colunas contabeis completas');

 conferir(is_string($csv)&&str_contains($csv,'Despesa janeiro')&&!str_contains($csv,'Outra empresa')&&!str_contains($csv,'Cancelada'),'Escopo CSV');
}finally{$zip->close();unlink($arquivo);}
$db->exec("UPDATE financeiro_documentos SET sha256=REPEAT('0',64) WHERE titulo_id=".$titulo." AND tipo='NOTA_FISCAL'");
try{$arquivo=$pacote::gerar($central,1,1,1,'2026-01');unlink($arquivo);throw new RuntimeException('Documento corrompido aceito');}catch(DomainException $e){conferir(str_contains($e->getMessage(),'integridade'),'Erro de integridade esperado');}
$db->exec("UPDATE financeiro_documentos SET sha256=SHA2(conteudo,256) WHERE titulo_id=".$titulo." AND tipo='NOTA_FISCAL'");
$f=$fechamento::consultar($central,1,1,1,'2026-03');
conferir($f['linhas']===[]&&(string)$f['total']==='0.00','Fechamento vazio');
try{$fechamento::consultar($central,1,1,2,'2026-01');throw new RuntimeException('Fechamento sem permissao');}catch(DomainException $e){}
// Estoque: dados sintéticos e permissões distintas.
$db->exec("INSERT INTO perfis_permissoes VALUES(1,'estoque.movimentar'),(1,'estoque.editar'),(1,'estoque.configurar')");
$db->exec("INSERT INTO estoque_unidades(id,sigla,nome) VALUES(1,'UN','Unidade')");
$db->exec("INSERT INTO estoque_produtos(id,unidade_id,nome,tipo) VALUES(1,1,'Produto teste','REVENDA')");
$db->exec("INSERT INTO estoque_produtos_empresas(empresa_id,produto_id) VALUES(1,1),(2,1)");
$db->exec("INSERT INTO estoque_locais(id,empresa_id,nome) VALUES(1,1,'Origem'),(2,1,'Destino'),(3,2,'Outra empresa')");
$mov=\Fulcrum\Modulos\Estoque\Servicos\Movimentos::class;
$saldo=function(int $local)use($db):string{
 $s=$db->prepare('SELECT quantidade FROM estoque_saldos WHERE empresa_id=1 AND produto_id=1 AND local_id=?');$s->execute([$local]);return (string)$s->fetchColumn();
};
$nega=function(callable $acao):void{try{$acao();throw new RuntimeException('Operação de estoque indevida aceita');}catch(DomainException $e){}};
$entrada=$mov::registrar($central,1,1,1,1,1,'ENTRADA','10.1250','Teste');
conferir($saldo(1)==='10.1250','Entrada exata');
$nega(fn()=>$mov::registrar($central,1,1,1,1,1,'SAIDA','11','Teste'));
$nega(fn()=>$mov::registrar($central,1,1,2,1,3,'ENTRADA','1','Teste'));
$nega(fn()=>$mov::transferir($central,1,1,1,1,1,3,'1','Teste'));
conferir($saldo(1)==='10.1250','Rollback e isolamento');
$t=$mov::transferir($central,1,1,1,1,1,2,'3.1250','Teste');
conferir($saldo(1)==='7.0000'&&$saldo(2)==='3.1250','Transferência exata');
$nega(fn()=>$mov::estornar($central,1,1,1,$t['saida'],'Teste'));
$saida=$mov::registrar($central,1,1,1,1,2,'SAIDA','1','Teste');
$nega(fn()=>$mov::estornarTransferencia($central,1,1,1,$t['transferencia'],'Teste'));
conferir($saldo(1)==='7.0000'&&$saldo(2)==='2.1250','Rollback estorno integral');
$mov::estornar($central,1,1,1,$saida,'Teste');
$nega(fn()=>$mov::estornar($central,1,1,1,$saida,'Teste'));
$rev=$mov::estornarTransferencia($central,1,1,1,$t['transferencia'],'Teste');
conferir($saldo(1)==='10.1250'&&$saldo(2)==='0.0000','Estorno integral');
$nega(fn()=>$mov::estornarTransferencia($central,1,1,1,$t['transferencia'],'Teste'));
$nega(fn()=>$mov::estornarTransferencia($central,1,1,1,$rev['transferencia'],'Teste'));
$mov::estornar($central,1,1,1,$entrada,'Teste');
conferir($saldo(1)==='0.0000','Estorno entrada');
\Fulcrum\Modulos\Estoque\Servicos\Configuracoes::salvar($central,1,1,1,true);
$mov::registrar($central,1,1,1,1,1,'SAIDA','2','Teste');
conferir($saldo(1)==='-2.0000','Saldo negativo permitido');
\Fulcrum\Modulos\Estoque\Servicos\Configuracoes::salvar($central,1,1,1,false);
$nega(fn()=>$mov::registrar($central,1,1,1,1,1,'SAIDA','1','Teste'));
$mov::registrar($central,1,1,1,1,1,'ENTRADA','1','Teste');
conferir($saldo(1)==='-1.0000','Recuperação de saldo negativo');
$nega(fn()=>$mov::inventariar($central,1,1,1,1,1,'0','3','Contagem desatualizada'));
conferir($saldo(1)==='-1.0000','Inventário desatualizado não altera saldo');
$idInventario=$mov::inventariar($central,1,1,1,1,1,'-1','3.25','Contagem física');
conferir(is_int($idInventario)&&$saldo(1)==='3.2500','Inventário recupera saldo negativo');
conferir($mov::inventariar($central,1,1,1,1,1,'3.25','3.25','Conferência')===null,'Contagem sem diferença');
$mov::inventariar($central,1,1,1,1,1,'3.25','2','Contagem física');
conferir($saldo(1)==='2.0000','Ajuste negativo por inventário');
$nega(fn()=>$mov::transferir($central,1,1,1,1,1,3,'1','Sem permissão',2));
$db->exec("INSERT INTO perfis_permissoes VALUES(2,'estoque.movimentar')");
$inter=$mov::transferir($central,1,1,1,1,1,3,'1','Transferência entre empresas',2);
conferir($saldo(1)==='1.0000'&&(string)$db->query('SELECT quantidade FROM estoque_saldos WHERE empresa_id=2 AND produto_id=1 AND local_id=3')->fetchColumn()==='1.0000','Transferência entre empresas');
$mov::estornarTransferencia($central,1,1,1,$inter['transferencia'],'Estorno',2);
conferir($saldo(1)==='2.0000'&&(string)$db->query('SELECT quantidade FROM estoque_saldos WHERE empresa_id=2 AND produto_id=1 AND local_id=3')->fetchColumn()==='0.0000','Estorno entre empresas');
$db->exec("INSERT INTO perfis_permissoes VALUES(1,'estoque.consultar')");
$db->exec("UPDATE estoque_produtos_empresas SET estoque_minimo=3 WHERE empresa_id=1 AND produto_id=1");
$consulta=\Fulcrum\Modulos\Estoque\Servicos\Consultas::class;
$pos=$consulta::posicao($central,1,1,1,'reposicao');
conferir(count($pos)===1&&(string)$pos[0]['saldo']==='2.0000','Posição e reposição');
conferir($consulta::posicao($central,1,1,1,'negativo')===[],'Filtro negativo');
conferir(count($consulta::locais($central,1,1,1,1))===2,'Locais da empresa');
conferir(count($consulta::historico($central,1,1,1,1))>0,'Histórico');
$nega(fn()=>$consulta::posicao($central,1,1,2));
$db->exec("UPDATE pessoas SET fornecedor=1,ativa=1 WHERE id=1 AND empresa_id=1");
$forn=\Fulcrum\Modulos\Estoque\Servicos\Fornecedores::class;
$forn::salvar($central,1,1,1,1,1,'REF-01','12.345678',5);
$lista=$forn::listar($central,1,1,1,1);
conferir(count($lista)===1&&$lista[0]['ultimo_custo']==='12.345678','Vínculo fornecedor');
$nega(fn()=>$forn::salvar($central,1,1,1,1,2,'REF','1',1));
$nega(fn()=>$forn::salvar($central,1,1,1,1,1,'REF','-1',1));
$forn::salvar($central,1,1,1,1,1,'REF-01','12.345678',5,false);
conferir((int)$forn::listar($central,1,1,1,1)[0]['ativo']===0,'Inativação fornecedor');
$lote=[['produto'=>1,'local'=>1,'esperado'=>'2','contado'=>'4'],['produto'=>1,'local'=>2,'esperado'=>'1','contado'=>'3']];
$nega(fn()=>$mov::inventariarLote($central,1,1,1,$lote,'Lote desatualizado'));
conferir($saldo(1)==='2.0000'&&$saldo(2)==='0.0000','Rollback integral inventário');
$lote[1]['esperado']='0';
$ids=$mov::inventariarLote($central,1,1,1,$lote,'Contagem em lote');
conferir(count($ids)===2&&$saldo(1)==='4.0000'&&$saldo(2)==='3.0000','Inventário em lote');
$nega(fn()=>$mov::inventariarLote($central,1,1,1,[$lote[0],$lote[0]],'Duplicado'));
$precos=\Fulcrum\Modulos\Estoque\Servicos\TabelasPrecos::class;
$db->exec("UPDATE estoque_produtos_empresas SET preco_varejo=25 WHERE empresa_id=1 AND produto_id=1");
$tab=$precos::salvar($central,1,1,1,0,'Atacado');
conferir($precos::consultar($central,1,1,1,1,$tab)==='25.00','Preço padrão');
$precos::definir($central,1,1,1,$tab,1,'20.35');
conferir($precos::consultar($central,1,1,1,1,$tab)==='20.35','Preço específico');
$nega(fn()=>$precos::definir($central,1,1,1,$tab,1,'-1'));
$nega(fn()=>$precos::consultar($central,1,1,2,1,$tab));
$precos::definir($central,1,1,1,$tab,1,null);
conferir($precos::consultar($central,1,1,1,1,$tab)==='25.00','Retorno ao varejo');
$precos::salvar($central,1,1,1,$tab,'Atacado',false);
$nega(fn()=>$precos::consultar($central,1,1,1,1,$tab));
$serv=\Fulcrum\Modulos\Estoque\Servicos\Servicos::class;
$idServico=$serv::salvar($central,1,1,1,0,'Instalação','Teste','120.50','30.123456','5');
$listaServ=$serv::listar($central,1,1,1,0,true);
conferir(count($listaServ)===1&&$listaServ[0]['preco']==='120.50','Serviço no PDV');
$nega(fn()=>$serv::salvar($central,1,1,1,$idServico,'Teste','','1','0','101'));
$nega(fn()=>$serv::listar($central,1,1,2));
$serv::salvar($central,1,1,1,$idServico,'Instalação','','120.50','30','5',true,false);
conferir($serv::listar($central,1,1,1,0,true)===[],'Serviço indisponível no PDV');
$serv::salvar($central,1,1,1,$idServico,'Instalação','','120.50','30','5',false,true);
conferir($serv::listar($central,1,1,1,0,true)===[],'Serviço inativo');
$grupoServ=$serv::salvarGrupo($central,1,1,1,0,'Manutenção');
$serv::salvar($central,1,1,1,$idServico,'Instalação','','120.50','30','5',true,true,$grupoServ);
conferir((int)$serv::listar($central,1,1,1)[0]['grupo_id']===$grupoServ,'Grupo do serviço');
$nega(fn()=>$serv::salvarGrupo($central,1,1,1,0,'Manutenção'));
$nega(fn()=>$serv::salvar($central,1,1,1,$idServico,'Instalação','','120','30','5',true,true,999999));
$serv::salvarGrupo($central,1,1,1,$grupoServ,'Manutenção',false);
$nega(fn()=>$serv::salvar($central,1,1,1,$idServico,'Instalação','','120','30','5',true,true,$grupoServ));
conferir(count($serv::grupos($central,1,1,1))===1,'Grupo preservado');
// Identificação de serviços e composição contratual com dados sintéticos.
$serv::salvarIdentificacao($central,1,1,1,$idServico,'000123','HORA');
$ident=$serv::listar($central,1,1,1)[0];
conferir($ident['codigo_interno']==='000123'&&$ident['unidade_cobranca']==='HORA','Identificação preservada');
$nega(fn()=>$serv::salvarIdentificacao($central,1,1,2,$idServico,'OUTRO','HORA'));
$serv::salvar($central,1,1,1,$idServico,'Instalação','','120.50','30','5',true,true,null,'','HORA');
conferir($serv::obter($central,1,1,1,$idServico)['codigo_interno']==='000123','Edição preserva código');
$antes=(int)$db->query('SELECT COUNT(*) FROM estoque_servicos WHERE empresa_id=1')->fetchColumn();
$nega(fn()=>$serv::salvar($central,1,1,1,0,'Duplicado','','10','0','0',true,true,null,'000123','HORA'));
conferir((int)$db->query('SELECT COUNT(*) FROM estoque_servicos WHERE empresa_id=1')->fetchColumn()===$antes,'Código duplicado reverte cadastro completo');
$ic=\Fulcrum\Modulos\Comercial\Servicos\ItensContratuais::class;
$db->beginTransaction();
try{
 $composicao=$ic::preparar($db,1,[['servico_id'=>$idServico,'quantidade'=>'2','preco'=>'100','desconto'=>'5']]);
 conferir($composicao['total']==='195.00','Total contratual negociado');
 $nega(fn()=>$ic::preparar($db,1,[['servico_id'=>$idServico,'quantidade'=>'1.00001']]));
 $ic::inserir($db,1,1,$composicao['itens']);
 conferir((int)$db->query('SELECT COUNT(*) FROM contratos_itens WHERE empresa_id=1 AND contrato_id=1')->fetchColumn()===1,'Persistência de item');
 $nega(fn()=>$ic::preparar($db,2,[['servico_id'=>$idServico,'quantidade'=>'1']]));
 $nega(fn()=>$ic::inserir($db,2,1,$composicao['itens']));
}finally{$db->rollBack();}
conferir((int)$db->query('SELECT COUNT(*) FROM contratos_itens')->fetchColumn()===0,'Rollback de itens');
echo "Integração itens contratuais OK\n";
$contratos=\Fulcrum\Modulos\Comercial\Servicos\Contratos::class;
$dadosContrato=['numero'=>'CI-SERVICOS','descricao'=>'Contrato sintético','pessoa_id'=>1,'categoria_id'=>1,'inicio'=>'2099-01-01','primeira_competencia'=>'2099-01-01','dia_geracao'=>1,'dia_vencimento'=>10,'mes_cobranca'=>'PROPRIO','itens'=>[['servico_id'=>$idServico,'quantidade'=>'2','preco'=>'100','desconto'=>'5']],'acrescimo_global'=>'10','desconto_global'=>'5'];
$nega(fn()=>$contratos::salvar($central,1,1,1,$dadosContrato));
$db->exec("INSERT INTO perfis_permissoes VALUES(1,'comercial.editar')");
$idContrato=$contratos::salvar($central,1,1,1,$dadosContrato);
$s=$db->prepare('SELECT acrescimo_original,desconto_original FROM contratos WHERE empresa_id=1 AND id=?');$s->execute([$idContrato]);$ajustes=$s->fetch(PDO::FETCH_ASSOC);
conferir($ajustes['acrescimo_original']==='10.00'&&$ajustes['desconto_original']==='5.00','Ajustes originais persistidos');
$s=$db->prepare('SELECT valor FROM contratos_valores WHERE empresa_id=1 AND contrato_id=?');$s->execute([$idContrato]);conferir($s->fetchColumn()==='200.00','Mensalidade ajustada persistida');
$s=$db->prepare('SELECT COUNT(*) FROM contratos_itens WHERE empresa_id=1 AND contrato_id=?');$s->execute([$idContrato]);conferir((int)$s->fetchColumn()===1,'Item gravado pelo fluxo completo');
$invalido=$dadosContrato;$invalido['numero']='CI-INVALIDO';$invalido['desconto_global']='999';
$nega(fn()=>$contratos::salvar($central,1,1,1,$invalido));
conferir((int)$db->query("SELECT COUNT(*) FROM contratos WHERE numero='CI-INVALIDO'")->fetchColumn()===0,'Contrato inválido não persistido');
$rev=\Fulcrum\Modulos\Comercial\Servicos\RevisaoComposicao::class;
$dadosRevisao=['itens'=>[['servico_id'=>$idServico,'quantidade'=>'3','preco'=>'100','desconto'=>'5']],'motivo'=>'Revisao CI'];
$previa=$rev::prever($central,1,1,1,$idContrato,'2099-01-01',$dadosRevisao);
conferir($previa['anterior']==='200.00'&&$previa['nova']['total']==='295.00'&&$previa['cobrancas']===[],'Previa inicial da composicao');
$nega(fn()=>$rev::salvarInicial($central,1,1,1,$idContrato,$dadosRevisao));
$dadosRevisao['assinatura_revisao']=$rev::assinatura(1,$idContrato,1,'2099-01-01',$previa['anterior'],$previa['nova'],$dadosRevisao['motivo']);
$rev::salvarInicial($central,1,1,1,$idContrato,$dadosRevisao);
$s=$db->prepare('SELECT valor FROM contratos_valores WHERE empresa_id=1 AND contrato_id=?');$s->execute([$idContrato]);conferir($s->fetchColumn()==='295.00','Revisao inicial atualiza mensalidade');
$s=$db->prepare('SELECT anterior,nova FROM contratos_revisoes_composicao WHERE empresa_id=1 AND contrato_id=?');$s->execute([$idContrato]);$historico=$s->fetch(PDO::FETCH_ASSOC);
conferir(json_decode($historico['anterior'],true)['total']==='200.00'&&json_decode($historico['nova'],true)['total']==='295.00','Historico preserva composicoes');
$nega(fn()=>$rev::salvarInicial($central,1,1,1,$idContrato,$dadosRevisao));
conferir($rev::vigente($db,1,$idContrato,'2099-01-01')['total']==='295.00','Composicao vigente');
$dadosFuturos=['itens'=>[['servico_id'=>$idServico,'quantidade'=>'4','preco'=>'100','desconto'=>'5']],'motivo'=>'Revisao futura CI'];
$tituloElegivel=Cobrancas::processar($db,1,1,$idContrato,'2099-02-01','2099-02-01',true);
$tituloProtegido=Cobrancas::processar($db,1,1,$idContrato,'2099-03-01','2099-03-01',true);
conferir(is_int($tituloElegivel)&&is_int($tituloProtegido),'Cobrancas para revisao');
$q=$db->prepare('SELECT id FROM parcelas_financeiras WHERE empresa_id=1 AND titulo_id=?');$q->execute([$tituloProtegido]);$parcelaProtegida=(int)$q->fetchColumn();
$db->prepare('INSERT INTO baixas_financeiras(empresa_id,parcela_id,conta_id,data_baixa,principal) VALUES(1,?,1,?,295.00)')->execute([$parcelaProtegida,date('Y-m-d')]);
$previaFutura=$rev::prever($central,1,1,1,$idContrato,'2099-02-01',$dadosFuturos);
conferir($previaFutura['anterior']==='295.00'&&$previaFutura['nova']['total']==='395.00','Previa futura');
$dadosFuturos['assinatura_revisao']=$rev::assinatura(1,$idContrato,1,'2099-02-01',$previaFutura['anterior'],$previaFutura['nova'],$dadosFuturos['motivo'],$previaFutura['cobrancas']);
$rev::salvarFutura($central,1,1,1,$idContrato,'2099-02-01',$dadosFuturos);
$q=$db->prepare('SELECT t.valor,p.valor AS parcela FROM titulos_financeiros t JOIN parcelas_financeiras p ON p.empresa_id=t.empresa_id AND p.titulo_id=t.id WHERE t.empresa_id=1 AND t.id=?');
foreach([$tituloElegivel=>'395.00',$tituloProtegido=>'295.00'] as $tid=>$esperado){
 $q->execute([$tid]);$linha=$q->fetch(PDO::FETCH_ASSOC);
 conferir($linha['valor']===$esperado&&$linha['parcela']===$esperado,'Sincronizacao e protecao da cobranca '.$tid);
}

conferir($rev::vigente($db,1,$idContrato,'2099-01-01')['total']==='295.00','Competencia anterior preservada');
conferir($rev::vigente($db,1,$idContrato,'2099-02-01')['total']==='395.00','Competencia futura vigente');
$nega(fn()=>$rev::salvarFutura($central,1,1,1,$idContrato,'2099-02-01',$dadosFuturos));
$nega(fn()=>Cobrancas::lote($central,1,1,1,[]));
$nega(fn()=>Cobrancas::lote($central,1,1,1,['invalido']));
$nega(fn()=>Cobrancas::lote($central,1,1,1,[999999999]));
$dadosLote=$dadosContrato;
unset($dadosLote['itens'],$dadosLote['acrescimo_global'],$dadosLote['desconto_global']);
$dadosLote['valor']='100.00';
$dadosLote['inicio']=$dadosLote['primeira_competencia']=date('Y-m-01');
$dadosLote['numero']='CI-LOTE-A';
$idLoteA=$contratos::salvar($central,1,1,1,$dadosLote);
$dadosLote['numero']='CI-LOTE-B';
$idLoteB=$contratos::salvar($central,1,1,1,$dadosLote);
$lote=Cobrancas::lote($central,1,1,1,[$idLoteA,$idLoteA]);
conferir($lote['emitidos']===1&&$lote['falhas']===[],'Lote seletivo sem duplicidade');
$qLote=$db->prepare('SELECT titulo_id FROM contratos_cobrancas WHERE empresa_id=1 AND contrato_id=?');
$qLote->execute([$idLoteB]);conferir($qLote->fetchColumn()===false,'Contrato nao selecionado preservado');
$lote=Cobrancas::lote($central,1,1,1,[$idLoteA]);
conferir($lote['emitidos']===0&&$lote['ignorados']===1,'Repeticao do lote sem duplicidade');
$qLote->execute([$idLoteA]);$tituloLote=(int)$qLote->fetchColumn();
$db->prepare('DELETE FROM contratos_cobrancas WHERE empresa_id=1 AND contrato_id=?')->execute([$idLoteA]);
$db->prepare('DELETE FROM parcelas_financeiras WHERE empresa_id=1 AND titulo_id=?')->execute([$tituloLote]);
$db->prepare('DELETE FROM titulos_financeiros WHERE empresa_id=1 AND id=?')->execute([$tituloLote]);
foreach([$idLoteA,$idLoteB] as $cid)foreach(['contratos_itens','contratos_valores','contratos'] as $tab){
 $db->prepare('DELETE FROM '.$tab.' WHERE empresa_id=1 AND '.($tab==='contratos'?'id':'contrato_id').'=?')->execute([$cid]);
}

echo "Integracao revisao futura e rejeicao de lotes invalidos OK\n";
$consultaFinanceira=\Fulcrum\Modulos\Financeiro\Servicos\ConsultasFinanceiras::class;
$antes=$consultaFinanceira::indicadores($central,1,1,'RECEITA','todos',1,'2099-02-01','2099-02-28');
$q=$db->prepare('SELECT vencimento FROM parcelas_financeiras WHERE empresa_id=1 AND titulo_id=?');$q->execute([$tituloElegivel]);$vencOriginal=$q->fetchColumn();
$q=$db->prepare('UPDATE parcelas_financeiras SET vencimento=? WHERE empresa_id=1 AND titulo_id=?');
$q->execute(['2020-01-01',$tituloElegivel]);
try{
 $apos=$consultaFinanceira::indicadores($central,1,1,'RECEITA','todos',1,'2099-02-01','2099-02-28');
 conferir((float)$apos['vencido_anterior']-(float)$antes['vencido_anterior']===395.0&&(float)$apos['total']===0.0,'Vencido anterior fora do periodo');
}finally{$q->execute([$vencOriginal,$tituloElegivel]);}
$indic=$consultaFinanceira::indicadores($central,1,1,'RECEITA','todos',1,'2099-02-01','2099-02-28');
conferir((float)$indic['total']===395.0&&(float)$indic['aberto']===395.0&&(float)$indic['liquidado']===0.0,'Indicadores fevereiro');
$indic=$consultaFinanceira::indicadores($central,1,1,'RECEITA','todos',1,'2099-03-01','2099-03-31');
conferir((float)$indic['total']===295.0&&(float)$indic['liquidado']===295.0&&(float)$indic['aberto']===0.0,'Indicadores marco liquidado');
$lista=$consultaFinanceira::parcelas($central,1,1,'RECEITA',1,'todos',1,'2099-02-01','2099-02-28');
conferir(count($lista)===1&&(int)$lista[0]['titulo_id']===$tituloElegivel,'Filtro mensal de parcelas');
$qIdent=$db->prepare('SELECT pe.nome,pe.nome_fantasia,pe.apelido FROM pessoas pe JOIN titulos_financeiros t ON t.empresa_id=pe.empresa_id AND t.pessoa_id=pe.id WHERE t.empresa_id=1 AND t.id=?');
$qIdent->execute([$tituloElegivel]);$ident=$qIdent->fetch(PDO::FETCH_ASSOC);
conferir(array_key_exists('nome_fantasia',$lista[0])&&array_key_exists('apelido',$lista[0])&&$lista[0]['pessoa']===$ident['nome']&&$lista[0]['nome_fantasia']===$ident['nome_fantasia']&&$lista[0]['apelido']===$ident['apelido'],'Consulta financeira inclui identificação completa da pessoa');
$linhaIdent=array_replace($lista[0],['pessoa'=>'Rede & Cia LTDA','nome_fantasia'=>'Mercado','apelido'=>'LOJA 01']);
foreach(['RECEITA','DESPESA'] as $naturezaIdent){
 $htmlIdent=\Fulcrum\Modulos\Financeiro\Visoes\Financeiro::renderizar($db,[['id'=>1,'nome'=>'Empresa teste']],[],[$linhaIdent],$naturezaIdent);
 conferir(str_contains($htmlIdent,'Rede &amp; Cia LTDA<br><small><em>(Mercado — LOJA 01)</em></small>'),'Identificação compacta em '.$naturezaIdent);
}

$indic=$consultaFinanceira::indicadores($central,1,1,'RECEITA','todos',1);
conferir((float)$indic['vencido_anterior']===0.0,'Todo periodo sem duplicidade de vencidos');
echo "Integracao indicadores e filtro mensal OK\n";

$db->prepare('DELETE FROM baixas_financeiras WHERE empresa_id=1 AND parcela_id=?')->execute([$parcelaProtegida]);
$db->prepare('DELETE FROM contratos_cobrancas WHERE empresa_id=1 AND contrato_id=?')->execute([$idContrato]);
foreach([$tituloElegivel,$tituloProtegido] as $tid){
 $db->prepare('DELETE FROM parcelas_financeiras WHERE empresa_id=1 AND titulo_id=?')->execute([$tid]);
 $db->prepare('DELETE FROM titulos_financeiros WHERE empresa_id=1 AND id=?')->execute([$tid]);
}
$db->prepare('DELETE FROM contratos_revisoes_composicao WHERE empresa_id=1 AND contrato_id=?')->execute([$idContrato]);
echo "Integracao revisao inicial da composicao OK\n";
foreach(['contratos_itens','contratos_valores','contratos'] as $t){$s=$db->prepare('DELETE FROM '.$t.' WHERE empresa_id=1 AND '.($t==='contratos'?'id':'contrato_id').'=?');$s->execute([$idContrato]);}
$percentual=$dadosContrato;
$percentual['numero']='CI-PERCENTUAL';
$percentual['acrescimo_global']='0';$percentual['desconto_global']='0';
$percentual['acrescimo_percentual']='10';$percentual['desconto_percentual']='5';
$idPercentual=$contratos::salvar($central,1,1,1,$percentual);
$s=$db->prepare('SELECT acrescimo_original,desconto_original,acrescimo_percentual_original,desconto_percentual_original FROM contratos WHERE empresa_id=1 AND id=?');$s->execute([$idPercentual]);$ajustes=$s->fetch(PDO::FETCH_ASSOC);
conferir($ajustes['acrescimo_original']==='19.50'&&$ajustes['desconto_original']==='9.75'&&$ajustes['acrescimo_percentual_original']==='10.00'&&$ajustes['desconto_percentual_original']==='5.00','Percentuais e valores originais persistidos');
$s=$db->prepare('SELECT valor FROM contratos_valores WHERE empresa_id=1 AND contrato_id=?');$s->execute([$idPercentual]);conferir($s->fetchColumn()==='204.75','Mensalidade percentual persistida');
foreach([['acrescimo_global'=>'1'],['desconto_percentual'=>'101'],['itens'=>[]]] as $alteracao){
 $invalido=array_replace($percentual,$alteracao,['numero'=>'CI-PERCENTUAL-INVALIDO']);
 $nega(fn()=>$contratos::salvar($central,1,1,1,$invalido));
}
conferir((int)$db->query("SELECT COUNT(*) FROM contratos WHERE numero='CI-PERCENTUAL-INVALIDO'")->fetchColumn()===0,'Percentual inválido não persistido');
foreach(['contratos_itens','contratos_valores','contratos'] as $t){$s=$db->prepare('DELETE FROM '.$t.' WHERE empresa_id=1 AND '.($t==='contratos'?'id':'contrato_id').'=?');$s->execute([$idPercentual]);}
foreach(['000123','Instalação'] as $termo){
 $resultado=$serv::pesquisarParaContrato($central,1,1,1,$termo);
 conferir(count($resultado)===1&&(int)$resultado[0]['id']===$idServico,'Pesquisa contratual: '.$termo);
}
// Conexão com collation distinta da pesquisa normalizada, inclusive termo vazio.
$collationAnterior=(string)$db->query('SELECT @@collation_connection')->fetchColumn();
$db->exec("ALTER TABLE estoque_servicos MODIFY nome VARCHAR(180) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL");
try{
 foreach(['','000123','Instalação','instalacao'] as $termo){
  $resultado=$serv::pesquisarParaContrato($central,1,1,1,$termo);
  conferir(in_array($idServico,array_map('intval',array_column($resultado,'id')),true),'Catalogo contratual com collation distinta: '.$termo);
 }
 conferir($serv::pesquisarParaContrato($central,1,1,1,'sem-correspondencia-xyz')===[],'Pesquisa contratual sem correspondencia');
}finally{
 $db->exec("ALTER TABLE estoque_servicos MODIFY nome VARCHAR(180) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL");
}

// Exercita a mesma expressão de pesquisa literal utilizada nas rotas paginadas.
$pesquisa=$db->prepare("SELECT CONVERT(_utf8mb4'Instalação 000123 %_!' COLLATE utf8mb4_bin USING utf8mb4) COLLATE utf8mb4_unicode_ci LIKE CONCAT(CHAR(37),REPLACE(REPLACE(REPLACE(CONVERT(? USING utf8mb4),CHAR(33),CHAR(33,33)),CHAR(37),CHAR(33,37)),CHAR(95),CHAR(33,95)),CHAR(37)) COLLATE utf8mb4_unicode_ci ESCAPE CHAR(33)");
foreach(['instalacao'=>1,'000123'=>1,'%'=>1,'_'=>1,'!'=>1,'x%'=>0,'x_'=>0,'sem-correspondencia'=>0] as $termo=>$esperado){
 $pesquisa->execute([(string)$termo]);
 conferir((int)$pesquisa->fetchColumn()===$esperado,'Pesquisa literal normalizada: '.$termo);
}
$nega(fn()=>$serv::pesquisarParaContrato($central,1,1,2,'000123'));
$db->exec("INSERT INTO vendas_formas_pagamento(empresa_id,nome,modalidade) VALUES(1,'Renovação CI','BOLETO')");
$formaRenovacao=(int)$db->lastInsertId();
$antecipado=$dadosContrato;
unset($antecipado['itens'],$antecipado['acrescimo_global'],$antecipado['desconto_global']);
$antecipado=array_replace($antecipado,[
 'numero'=>'CI-RENOVACAO','termino'=>'2099-01-31','valor'=>'80.00','modalidade_cobranca'=>'ANTECIPADA',
 'plano_parcelas'=>['quantidade'=>1,'modo'=>'DIVIDIR','primeiro_vencimento'=>'2099-01-31','forma_pagamento_id'=>$formaRenovacao],
]);
// Cobrança recorrente isolada, sem interferir nos indicadores anteriores.
$recorrente=$antecipado;
unset($recorrente['plano_parcelas']);
$recorrente['numero']='CI-MANUTENCAO-REC';
$recorrente['modalidade_cobranca']='RECORRENTE';
$idRec=$contratos::salvar($central,1,1,1,$recorrente);
$tituloRec=Cobrancas::processar($db,1,1,$idRec,'2099-01-01','2099-01-31',true);
conferir(is_int($tituloRec)&&$tituloRec>0,'Emissão recorrente para manutenção');
Cobrancas::manter($central,1,1,1,$idRec,'2099-01-01','Alteração CI','85.00','2099-02-05');
$qRec=$db->prepare('SELECT t.valor,p.valor AS parcela,p.vencimento,t.cancelado FROM titulos_financeiros t JOIN parcelas_financeiras p ON p.empresa_id=t.empresa_id AND p.titulo_id=t.id WHERE t.empresa_id=1 AND t.id=?');
$qRec->execute([$tituloRec]);$linhaRec=$qRec->fetch(PDO::FETCH_ASSOC);
conferir($linhaRec['valor']==='85.00'&&$linhaRec['parcela']==='85.00'&&$linhaRec['vencimento']==='2099-02-05','Manutenção recorrente sincronizada');
Cobrancas::manter($central,1,1,1,$idRec,'2099-01-01','Cancelamento CI',null,null,true);
$qRec->execute([$tituloRec]);conferir((int)$qRec->fetch(PDO::FETCH_ASSOC)['cancelado']===1,'Cancelamento recorrente');
conferir(Cobrancas::processar($db,1,1,$idRec,'2099-01-01','2099-01-31',true)===null,'Competência cancelada não é reemitida');
foreach(['contratos_cobrancas','contratos_valores','contratos'] as $tabRec){
 $db->prepare('DELETE FROM '.$tabRec.' WHERE empresa_id=1 AND '.($tabRec==='contratos'?'id':'contrato_id').'=?')->execute([$idRec]);
}
$db->prepare('DELETE FROM parcelas_financeiras WHERE empresa_id=1 AND titulo_id=?')->execute([$tituloRec]);
$db->prepare('DELETE FROM titulos_financeiros WHERE empresa_id=1 AND id=?')->execute([$tituloRec]);
// Conversão de contrato existente com competência já faturada.
$conv=array_replace($recorrente,['numero'=>'CI-CONVERSAO','termino'=>'2099-03-31']);
$idConv=$contratos::salvar($central,1,1,1,$conv);
$tConv=Cobrancas::processar($db,1,1,$idConv,'2099-01-01','2099-01-31',true);
conferir(is_int($tConv),'Cobrança original da conversão');
$pc=\Fulcrum\Modulos\Comercial\Servicos\ParcelamentoContratual::class;
$baseConv=$pc::baseExistente($db,1,$idConv);
conferir($baseConv['competencia']==='2099-02-01'&&$baseConv['historico']===1,'Competências restantes');
$planoConv=['quantidade'=>2,'modo'=>'REPETIR','primeiro_vencimento'=>'2099-02-28','forma_pagamento_id'=>$formaRenovacao];
$nega(fn()=>$pc::gerarExistente($central,1,1,1,$idConv,array_replace($planoConv,['quantidade'=>1])));
$nega(fn()=>$pc::gerarExistente($central,1,1,1,$idConv,array_replace($planoConv,['forma_pagamento_id'=>999999])));
conferir($pc::baseExistente($db,1,$idConv)===$baseConv,'Falha preserva modalidade e histórico');
$assinaturaConv=$pc::assinaturaPrevia($baseConv,$planoConv);
$nega(fn()=>$pc::gerarExistente($central,1,1,1,$idConv,$planoConv,null,str_repeat('0',64)));
$nega(fn()=>$pc::gerarExistente($central,1,1,1,$idConv,array_replace($planoConv,['primeiro_vencimento'=>'2099-02-27']),null,$assinaturaConv));
conferir($pc::baseExistente($db,1,$idConv)===$baseConv,'Prévia divergente preserva contrato');
$ajustesConv=[['valor'=>'79.00','vencimento'=>'2099-02-28','forma_pagamento_id'=>(string)$formaRenovacao,'observacao'=>'CI parcela individual'],['valor'=>'81.00','vencimento'=>'2099-03-31','centro_custo_id'=>'0']];
$pc::gerarExistente($central,1,1,1,$idConv,$planoConv,$ajustesConv,$assinaturaConv);
$nega(fn()=>$pc::gerarExistente($central,1,1,1,$idConv,$planoConv));
$qConv=$db->prepare('SELECT p.titulo_id,t.data_competencia,p.valor FROM contratos_parcelas cp JOIN parcelas_financeiras p ON p.empresa_id=cp.empresa_id AND p.id=cp.parcela_id JOIN titulos_financeiros t ON t.empresa_id=p.empresa_id AND t.id=p.titulo_id WHERE cp.empresa_id=1 AND cp.contrato_id=? ORDER BY cp.numero');
$qConv->execute([$idConv]);$novasConv=$qConv->fetchAll(PDO::FETCH_ASSOC);
conferir(array_column($novasConv,'data_competencia')===['2099-02-01','2099-03-01']&&array_column($novasConv,'valor')===['79.00','81.00'],'Conversão gera somente parcelas restantes');
conferir(Cobrancas::processar($db,1,1,$idConv,'2099-02-01','2099-02-28',true)===null,'Conversão bloqueia emissão recorrente');
Cobrancas::manter($central,1,1,1,$idConv,'2099-01-01','Manutenção após conversão','81.00','2099-02-05');
$qRec->execute([$tConv]);conferir($qRec->fetch(PDO::FETCH_ASSOC)['valor']==='81.00','Histórico continua disponível');
foreach(['contratos_parcelas','contratos_cobrancas','contratos_valores','contratos'] as $tabConv)$db->prepare('DELETE FROM '.$tabConv.' WHERE empresa_id=1 AND '.($tabConv==='contratos'?'id':'contrato_id').'=?')->execute([$idConv]);
foreach(array_merge([$tConv],array_column($novasConv,'titulo_id')) as $t){
 $db->prepare('DELETE FROM parcelas_financeiras WHERE empresa_id=1 AND titulo_id=?')->execute([$t]);
 $db->prepare('DELETE FROM titulos_financeiros WHERE empresa_id=1 AND id=?')->execute([$t]);
}
// Correção de vigência e primeira competência antes da emissão.
$vig=array_replace($recorrente,['numero'=>'CI-VIGENCIA','termino'=>'']);
$idVig=$contratos::salvar($central,1,1,1,$vig);
unset($vig['modalidade_cobranca']);
$vig['primeira_competencia']='2099-02-01';
$contratos::salvar($central,1,1,1,$vig,$idVig);
conferir($pc::baseExistente($db,1,$idVig)['competencia']==='2099-02-01','Primeira competência e valor inicial sincronizados');
$vig['termino']='2099-06-30';
$vig['motivo_vigencia']=str_repeat('a',251);
$nega(fn()=>$contratos::salvar($central,1,1,1,$vig,$idVig));
unset($vig['motivo_vigencia']);
$contratos::salvar($central,1,1,1,$vig,$idVig);
conferir($pc::baseExistente($db,1,$idVig)['termino']==='2099-06-30','Vigência determinada após correção');
$vig['termino']='';
$contratos::salvar($central,1,1,1,$vig,$idVig);
conferir($pc::baseExistente($db,1,$idVig)['termino']===null,'Retorno à vigência indeterminada');
foreach(['contratos_valores','contratos'] as $tabVig)$db->prepare('DELETE FROM '.$tabVig.' WHERE empresa_id=1 AND '.($tabVig==='contratos'?'id':'contrato_id').'=?')->execute([$idVig]);
// Lotes sucessivos em contrato de vigência indeterminada.
$ind=array_replace($recorrente,['numero'=>'CI-INDETERMINADO','termino'=>'']);
$idInd=$contratos::salvar($central,1,1,1,$ind);
$planoInd=array_replace($planoConv,['primeiro_vencimento'=>'2099-02-10']);
$baseInd=$pc::baseExistente($db,1,$idInd);
$assinaturaInd=$pc::assinaturaPrevia($baseInd,$planoInd);
$pc::gerarExistente($central,1,1,1,$idInd,$planoInd,null,$assinaturaInd);
$nega(fn()=>$pc::gerarExistente($central,1,1,1,$idInd,$planoInd,null,$assinaturaInd));
conferir(Cobrancas::processar($db,1,1,$idInd,'2099-01-01','2099-01-31',true)===null,'Lote impede cobrança individual duplicada');
$baseInd2=$pc::baseExistente($db,1,$idInd);
conferir($baseInd2['termino']===null&&$baseInd2['competencia']==='2099-03-01'&&$baseInd2['historico']===2,'Lote preserva vigência e avança competência');
$planoInd2=array_replace($planoInd,['primeiro_vencimento'=>'2099-04-10']);
$pc::gerarExistente($central,1,1,1,$idInd,$planoInd2,null,$pc::assinaturaPrevia($baseInd2,$planoInd2));
$qConv->execute([$idInd]);$titulosInd=$qConv->fetchAll(PDO::FETCH_ASSOC);
conferir(array_column($titulosInd,'data_competencia')===['2099-01-01','2099-02-01','2099-03-01','2099-04-01'],'Lotes sucessivos sem sobreposição');
$nega(fn()=>$contratos::reajustar($central,1,1,1,$idInd,'2099-03-01','90.00'));
foreach(['contratos_parcelas','contratos_valores','contratos'] as $tabInd)$db->prepare('DELETE FROM '.$tabInd.' WHERE empresa_id=1 AND '.($tabInd==='contratos'?'id':'contrato_id').'=?')->execute([$idInd]);
foreach(array_column($titulosInd,'titulo_id') as $t){
 $db->prepare('DELETE FROM parcelas_financeiras WHERE empresa_id=1 AND titulo_id=?')->execute([$t]);
 $db->prepare('DELETE FROM titulos_financeiros WHERE empresa_id=1 AND id=?')->execute([$t]);
}
$idRenovacao=$contratos::salvar($central,1,1,1,$antecipado);
$renovar=['termino_anterior'=>'2099-01-31','valor'=>'100.01','quantidade'=>2,'modo'=>'DIVIDIR',
 'primeiro_vencimento'=>'2099-02-28','forma_pagamento_id'=>$formaRenovacao];
$s=$db->prepare('SELECT cp.numero,p.titulo_id,p.valor,t.data_competencia FROM contratos_parcelas cp JOIN parcelas_financeiras p ON p.id=cp.parcela_id JOIN titulos_financeiros t ON t.id=p.titulo_id WHERE cp.empresa_id=1 AND cp.contrato_id=? ORDER BY cp.numero');
$s->execute([$idRenovacao]);$originais=$s->fetchAll(PDO::FETCH_ASSOC);
$nega(fn()=>$contratos::renovar($central,1,1,1,$idRenovacao,'2099-02-28','Fora da vigência',null,$renovar));
$s->execute([$idRenovacao]);conferir($s->fetchAll(PDO::FETCH_ASSOC)===$originais,'Falha na renovação preserva as parcelas');
$vigencia=$db->prepare('SELECT termino FROM contratos WHERE empresa_id=1 AND id=?');
$vigencia->execute([$idRenovacao]);conferir($vigencia->fetchColumn()==='2099-01-31','Falha na renovação reverte a vigência');
$contratos::renovar($central,1,1,1,$idRenovacao,'2099-03-31','Novo plano',null,$renovar);
$nega(fn()=>$contratos::renovar($central,1,1,1,$idRenovacao,'2099-05-31','Plano desatualizado',null,$renovar));
$s->execute([$idRenovacao]);$resultado=$s->fetchAll(PDO::FETCH_ASSOC);
conferir(array_slice($resultado,0,1)===$originais,'Renovação preserva o lançamento original');
conferir(array_column($resultado,'valor')===['80.00','50.01','50.00'],'Renovação cria títulos com divisão exata');
conferir(array_column($resultado,'data_competencia')===['2099-01-01','2099-02-01','2099-03-01'],'Renovação continua nas competências seguintes');
$vigencia->execute([$idRenovacao]);conferir($vigencia->fetchColumn()==='2099-03-31','Renovação registra a nova vigência');
$reajuste=\Fulcrum\Modulos\Comercial\Servicos\ReajusteAntecipado::class;
$idsReajuste=$db->prepare('SELECT parcela_id FROM contratos_parcelas WHERE empresa_id=1 AND contrato_id=? ORDER BY numero');
$idsReajuste->execute([$idRenovacao]);[$parcelaHoje,$parcelaParcial]=$idsReajuste->fetchAll(PDO::FETCH_COLUMN);
$db->prepare('UPDATE parcelas_financeiras SET vencimento=? WHERE empresa_id=1 AND id=?')->execute([date('Y-m-d'),$parcelaHoje]);
$db->prepare('INSERT INTO baixas_financeiras(empresa_id,parcela_id,conta_id,data_baixa,principal) VALUES(1,?,1,?,10.00)')->execute([$parcelaParcial,date('Y-m-d')]);
$baixaReajuste=(int)$db->lastInsertId();
$previa=$reajuste::executar($central,1,1,1,$idRenovacao,'2099-01-01','5','Reajuste CI');
conferir(array_map('intval',array_column($previa['linhas'],'numero'))===[3]&&$previa['impacto']==='2.50','Reajuste exclui vencimento hoje e baixa parcial');
$s->execute([$idRenovacao]);conferir(array_column($s->fetchAll(PDO::FETCH_ASSOC),'valor')===['80.00','50.01','50.00'],'Prévia sem alteração');
$reajuste::executar($central,1,1,1,$idRenovacao,'2099-01-01','5','Reajuste CI',$previa['chave']);
$nega(fn()=>$reajuste::executar($central,1,1,1,$idRenovacao,'2099-01-01','5','Reajuste CI',$previa['chave']));
$s->execute([$idRenovacao]);conferir(array_column($s->fetchAll(PDO::FETCH_ASSOC),'valor')===['80.00','50.01','52.50'],'Aplicação única preserva parcelas excluídas');
$manutencao=\Fulcrum\Modulos\Comercial\Servicos\ManutencaoParcela::class;
$edicaoFinanceira=\Fulcrum\Modulos\Financeiro\Servicos\Edicao::class;
$movFinanceira=\Fulcrum\Modulos\Financeiro\Servicos\Movimentacoes::class;
conferir($edicaoFinanceira::origemContratual($db,1,(int)$resultado[2]['titulo_id'])===$idRenovacao,'Origem contratual antecipada');
$db->beginTransaction();
try{
 $nega(fn()=>$edicaoFinanceira::protegerOrigemContratual($db,1,(int)$resultado[2]['titulo_id']));
}finally{$db->rollBack();}
$nega(fn()=>$manutencao::alterar($central,1,1,1,$idRenovacao,2,'2099-03-15',$formaRenovacao,'Parcela parcialmente recebida','60.00'));
$nega(fn()=>$manutencao::cancelar($central,1,1,1,$idRenovacao,2,'Parcela parcialmente recebida'));
$manutencao::alterar($central,1,1,1,$idRenovacao,3,'2099-04-15',$formaRenovacao,'Alteração CI','55.00');
$s->execute([$idRenovacao]);conferir(array_column($s->fetchAll(PDO::FETCH_ASSOC),'valor')===['80.00','50.01','55.00'],'Manutenção preserva demais parcelas');
$q=$db->prepare('SELECT t.valor,p.vencimento,t.cancelado FROM titulos_financeiros t JOIN parcelas_financeiras p ON p.empresa_id=t.empresa_id AND p.titulo_id=t.id WHERE t.empresa_id=1 AND t.id=?');
$q->execute([$resultado[2]['titulo_id']]);$alterada=$q->fetch(PDO::FETCH_ASSOC);
conferir($alterada['valor']==='55.00'&&$alterada['vencimento']==='2099-04-15','Alteração refletida no financeiro');
// Recebimentos sucessivos em título contratual protegido, com estornos.
$idsReajuste->execute([$idRenovacao]);$parcelasCI=$idsReajuste->fetchAll(PDO::FETCH_COLUMN);
$db->beginTransaction();
try{
 $baixar=\Fulcrum\Modulos\Financeiro\Servicos\Baixas::class;
 $parcelaCI=(int)$parcelasCI[2];
 $dadosBaixa=['data_baixa'=>date('Y-m-d'),'conta_id'=>1,'principal'=>'20.00'];
 $primeiraBaixaCI=$baixar::registrarNaTransacao($db,1,1,$parcelaCI,$dadosBaixa);
 $dadosBaixa['principal']='15.00';
 $baixar::registrarNaTransacao($db,1,1,$parcelaCI,$dadosBaixa);
 $saldoCI=$db->prepare('SELECT p.valor-COALESCE((SELECT SUM(CASE WHEN b.estorno_de IS NULL THEN b.principal ELSE -b.principal END) FROM baixas_financeiras b WHERE b.empresa_id=p.empresa_id AND b.parcela_id=p.id),0) FROM parcelas_financeiras p WHERE p.empresa_id=1 AND p.id=?');
 $saldoCI->execute([$parcelaCI]);conferir($saldoCI->fetchColumn()==='20.00','Duas baixas parciais em parcela contratual');
 $dadosBaixa['principal']='20.01';
 $nega(fn()=>$baixar::registrarNaTransacao($db,1,1,$parcelaCI,$dadosBaixa));
 $dadosBaixa['principal']='20.00';
 $baixar::registrarNaTransacao($db,1,1,$parcelaCI,$dadosBaixa);
 $saldoCI->execute([$parcelaCI]);conferir((float)$saldoCI->fetchColumn()===0.0,'Liquidação por baixas sucessivas');
 $baixar::registrarNaTransacao($db,1,1,$parcelaCI,['data_baixa'=>date('Y-m-d')],$primeiraBaixaCI);
 $saldoCI->execute([$parcelaCI]);conferir((float)$saldoCI->fetchColumn()===20.0,'Estorno recompõe saldo contratual');
 $nega(fn()=>$baixar::registrarNaTransacao($db,1,1,$parcelaCI,['data_baixa'=>date('Y-m-d')],$primeiraBaixaCI));
 $dadosBaixa['principal']='20.00';
 $baixar::registrarNaTransacao($db,1,1,$parcelaCI,$dadosBaixa);
 $saldoCI->execute([$parcelaCI]);conferir((float)$saldoCI->fetchColumn()===0.0,'Nova baixa após estorno');
 conferir($edicaoFinanceira::origemContratual($db,1,(int)$resultado[2]['titulo_id'])===$idRenovacao,'Recebimentos e estornos preservam origem contratual');
}finally{$db->rollBack();}
$manutencao::cancelar($central,1,1,1,$idRenovacao,3,'Cancelamento CI');
$q->execute([$resultado[2]['titulo_id']]);conferir((int)$q->fetch(PDO::FETCH_ASSOC)['cancelado']===1,'Cancelamento mantém título vinculado');
conferir($edicaoFinanceira::origemContratual($db,1,(int)$resultado[2]['titulo_id'])===$idRenovacao,'Vínculo preservado após cancelamento');
echo "Manutenção e proteção contratual OK\n";
$db->prepare('DELETE FROM baixas_financeiras WHERE empresa_id=1 AND id=?')->execute([$baixaReajuste]);
foreach(['contratos_parcelas','contratos_renovacoes','contratos_valores','contratos'] as $t){
 $q=$db->prepare('DELETE FROM '.$t.' WHERE empresa_id=1 AND '.($t==='contratos'?'id':'contrato_id').'=?');
 $q->execute([$idRenovacao]);
}
foreach($resultado as $parcelaRenovacao){
 $db->prepare('DELETE FROM parcelas_financeiras WHERE empresa_id=1 AND titulo_id=?')->execute([$parcelaRenovacao['titulo_id']]);
 $db->prepare('DELETE FROM titulos_financeiros WHERE empresa_id=1 AND id=?')->execute([$parcelaRenovacao['titulo_id']]);
}
$db->prepare('DELETE FROM vendas_formas_pagamento WHERE empresa_id=1 AND id=?')->execute([$formaRenovacao]);
echo "Renovação com plano antecipado OK\n";
$db->exec("DELETE FROM perfis_permissoes WHERE perfil_id=1 AND permissao='comercial.editar'");
echo "Fluxo contratual com ajustes OK\n";

// Pesquisa de produtos: referência, barras, caracteres literais e isolamento.
$db->exec("UPDATE estoque_produtos SET codigo_referencia='REF-100',codigo_barras='7891234567890' WHERE id=1");
$prod=\Fulcrum\Modulos\Estoque\Servicos\Produtos::class;
foreach(['Produto teste','REF-100','7891234567890','1'] as $termo){
 $resultado=$prod::listar($central,1,1,1,0,$termo);
 conferir(count($resultado)===1&&(int)$resultado[0]['id']===1,'Pesquisa de produto: '.$termo);
}
conferir($prod::listar($central,1,1,1,0,'%')===[],'Percentual literal na pesquisa');
conferir($prod::listar($central,1,1,1,0,'_')===[],'Sublinhado literal na pesquisa');
conferir($prod::listar($central,1,1,1,1,'REF-100')===[],'Cursor na pesquisa');
$nega(fn()=>$prod::listar($central,1,1,2,0,'REF-100'));
$nega(fn()=>$prod::listar($central,1,1,1,0,str_repeat('a',181)));
$chave=str_repeat('a',64);
$mov::registrar($central,1,1,1,1,1,'ENTRADA','1','Idempotencia',$chave);
$nega(fn()=>$mov::registrar($central,1,1,1,1,1,'ENTRADA','1','Reenvio',$chave));
conferir($saldo(1)==='5.0000','Reenvio persistente nao altera saldo');
$chave2=str_repeat('b',64);
$nega(fn()=>$mov::registrar($central,1,1,1,1,1,'SAIDA','999','Falha',$chave2));
$mov::registrar($central,1,1,1,1,1,'SAIDA','1','Nova tentativa',$chave2);
conferir($saldo(1)==='4.0000','Rollback libera chave');
// Volume sintético: mede consultas sem impor limite de tempo dependente do runner.
$db->beginTransaction();
try{
 $ins=$db->prepare("INSERT INTO estoque_produtos(unidade_id,nome,tipo,codigo_referencia) VALUES(1,?,'REVENDA',?)");
 $vinc=$db->prepare('INSERT INTO estoque_produtos_empresas(empresa_id,produto_id) VALUES(1,?)');
 $saldoVolume=$db->prepare('INSERT INTO estoque_saldos(empresa_id,produto_id,local_id,quantidade) VALUES(1,?,1,10)');
 for($n=0;$n<5000;$n++){
  $ins->execute(['Produto volume '.$n,'VOL-'.$n]);$pid=(int)$db->lastInsertId();$vinc->execute([$pid]);$saldoVolume->execute([$pid]);
 }
 // Os serviços podem abrir outra conexão; dados de volume devem estar confirmados.
 $db->commit();
 $inicio=hrtime(true);
 $pagina=$consulta::posicao($central,1,1,1);
 conferir(count($pagina)===200,'Limite de pagina em volume');
 $ms=(hrtime(true)-$inicio)/1e6;
 $inicio=hrtime(true);
 $resultado=$prod::listar($central,1,1,1,0,'VOL-4999');
 conferir(count($resultado)===1,'Pesquisa em volume');
 printf("Estoque volume: 5000 produtos; posicao %.2f ms; pesquisa %.2f ms\n",$ms,(hrtime(true)-$inicio)/1e6);
}catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
echo "Integração estoque OK\n";
$db->exec("INSERT INTO perfis_permissoes VALUES(1,'vendas.editar')");
$ras=\Fulcrum\Modulos\Vendas\Servicos\Rascunhos::class;
$v=$ras::criar($central,1,1,1,null,'PDV',str_repeat('c',64));
$i=$ras::incluir($central,1,1,1,$v,'PRODUTO',1,'2');
$j=$ras::incluir($central,1,1,1,$v,'SERVICO',$idServico,'1');
conferir($ras::consultar($central,1,1,1,$v)['total']==='170.50','Venda mista');
$nega(fn()=>$ras::alterar($central,1,1,1,$v,$i,'2','1'));
$db->exec("INSERT INTO perfis_permissoes VALUES(1,'vendas.descontar')");
$ras::alterar($central,1,1,1,$v,$i,'3','5');
conferir($ras::consultar($central,1,1,1,$v)['total']==='190.50','Alteração e desconto');
$nega(fn()=>$ras::consultar($central,1,1,2,$v));
$ras::excluir($central,1,1,1,$v,$j);
conferir($ras::consultar($central,1,1,1,$v)['total']==='70.00','Exclusão');
$ras::cancelar($central,1,1,1,$v);
$nega(fn()=>$ras::incluir($central,1,1,1,$v,'PRODUTO',1,'1'));
conferir($saldo(1)==='4.0000','Rascunho não movimenta estoque');
$cat=\Fulcrum\Modulos\Vendas\Servicos\Catalogo::class;
conferir($cat::porCodigo($central,1,1,1,'7891234567890')===1,'Leitura exata de codigo');
$nega(fn()=>$cat::porCodigo($central,1,1,1,'789123'));
$nega(fn()=>$cat::porCodigo($central,1,1,1,''));
$nega(fn()=>$cat::porCodigo($central,1,1,1,'7891234567899'));
conferir(count($cat::pesquisar($central,1,1,1,'PRODUTO','7891234567890'))===1,'Catalogo por barras');
conferir(count($cat::pesquisar($central,1,1,1,'SERVICO','Instalação'))===1,'Catalogo servico');
conferir($cat::pesquisar($central,1,1,1,'PRODUTO','%')===[],'Catalogo pesquisa literal');
$nega(fn()=>$cat::pesquisar($central,1,1,2,'PRODUTO'));
conferir($ras::criar($central,1,1,1,null,'PDV',str_repeat('c',64))===$v,'Criacao idempotente');
$nega(fn()=>$ras::criar($central,1,1,1,null,'ERP',str_repeat('c',64)));
conferir(count($ras::listar($central,1,1,1,'CANCELADA'))===1,'Historico cancelado');
conferir($ras::listar($central,1,1,1,'RASCUNHO')===[],'Sem rascunhos');
$final=\Fulcrum\Modulos\Vendas\Servicos\Finalizacao::class;
$vf=$ras::criar($central,1,1,1,1,'ERP',str_repeat('d',64));
$ras::incluir($central,1,1,1,$vf,'PRODUTO',1,'1');
$ras::incluir($central,1,1,1,$vf,'SERVICO',$idServico,'1');
$antes=$saldo(1);
$nega(fn()=>$final::aPrazo($central,1,1,1,$vf,1,999999,'2099-01-01','2099-01-10'));
conferir($saldo(1)===$antes,'Rollback de estoque na falha financeira');
conferir((int)$db->query('SELECT COUNT(*) FROM vendas_finalizacoes')->fetchColumn()===0,'Sem vinculo apos falha');
$tituloVenda=$final::aPrazo($central,1,1,1,$vf,1,1,'2099-01-01','2099-01-10');
conferir($saldo(1)==='3.0000','Baixa de estoque na venda');
conferir($final::aPrazo($central,1,1,1,$vf,1,1,'2099-01-01','2099-01-10')===$tituloVenda,'Finalizacao idempotente');
conferir($saldo(1)==='3.0000','Repeticao sem nova baixa');
$s=$db->prepare("SELECT m.tipo,m.quantidade,m.produto_id,m.local_id FROM vendas_movimentos vm JOIN estoque_movimentos m ON m.id=vm.movimento_id AND m.empresa_id=vm.empresa_id WHERE vm.empresa_id=1 AND vm.venda_id=?");$s->execute([$vf]);$movs=$s->fetchAll(PDO::FETCH_ASSOC);
conferir(count($movs)===1&&$movs[0]['tipo']==='SAIDA'&&$movs[0]['quantidade']==='1.0000'&&(int)$movs[0]['produto_id']===1&&(int)$movs[0]['local_id']===1,'Rastreabilidade da baixa original sem duplicacao');
$nega(fn()=>$final::aPrazo($central,1,1,1,$vf,1,1,'2099-01-01','2099-01-11'));
$nega(fn()=>$final::aPrazo($central,1,1,2,$vf,1,1,'2099-01-01','2099-01-10'));
$s=$db->prepare('SELECT v.situacao,f.total,t.valor FROM vendas v JOIN vendas_finalizacoes f ON f.empresa_id=v.empresa_id AND f.venda_id=v.id JOIN titulos_financeiros t ON t.id=f.titulo_id AND t.empresa_id=f.empresa_id WHERE v.empresa_id=1 AND v.id=?');$s->execute([$vf]);$registro=$s->fetch(PDO::FETCH_ASSOC);
conferir($registro&&$registro['situacao']==='FINALIZADA'&&$registro['total']==='145.50'&&$registro['valor']==='145.50','Venda e titulo vinculados');
$nega(fn()=>$ras::cancelar($central,1,1,1,$vf));
$edicaoVenda=\Fulcrum\Modulos\Financeiro\Servicos\Edicao::class;
$nega(fn()=>$edicaoVenda::salvar($central,1,1,1,['acao'=>'editar_titulo','titulo_id'=>$tituloVenda,'descricao'=>'Alteracao avulsa','documento'=>'TESTE','data_emissao'=>'2099-01-01','data_competencia'=>'2099-01-01']));
$s=$db->prepare('SELECT movimento_id FROM vendas_movimentos WHERE empresa_id=1 AND venda_id=?');$s->execute([$vf]);$movVenda=(int)$s->fetchColumn();
$nega(fn()=>\Fulcrum\Modulos\Estoque\Servicos\Movimentos::estornar($central,1,1,1,$movVenda,'Estorno avulso'));
conferir($saldo(1)==='3.0000','Protecao de movimento comercial preserva estoque');

$cancel=\Fulcrum\Modulos\Vendas\Servicos\Cancelamento::class;
$nega(fn()=>$cancel::executar($central,1,1,2,$vf,'Teste'));
$nega(fn()=>$cancel::executar($central,1,1,1,$vf,''));
conferir($saldo(1)==='3.0000','Cancelamentos invalidos preservam estoque');
$cancel::executar($central,1,1,1,$vf,'Cancelamento de teste');
conferir($saldo(1)==='4.0000','Cancelamento recompõe estoque');
$s=$db->prepare('SELECT v.situacao,t.cancelado FROM vendas v JOIN vendas_finalizacoes f ON f.empresa_id=v.empresa_id AND f.venda_id=v.id JOIN titulos_financeiros t ON t.id=f.titulo_id AND t.empresa_id=f.empresa_id WHERE v.empresa_id=1 AND v.id=?');$s->execute([$vf]);$cancelada=$s->fetch(PDO::FETCH_ASSOC);
conferir($cancelada&&$cancelada['situacao']==='CANCELADA'&&(int)$cancelada['cancelado']===1,'Cancelamento financeiro e comercial integrado');
$nega(fn()=>$cancel::executar($central,1,1,1,$vf,'Repeticao'));
conferir($saldo(1)==='4.0000','Cancelamento repetido sem nova entrada');

$formas=\Fulcrum\Modulos\Vendas\Servicos\FormasPagamento::class;
$nega(fn()=>$formas::salvar($central,1,1,1,0,'Dinheiro CI','DINHEIRO',1,true));
$db->exec("INSERT INTO perfis_permissoes VALUES(1,'cadastros.editar')");

// Exercita o serviço real de pessoas com a permissão cadastral vigente.
$pessoaSvc=\Fulcrum\Modulos\Financeiro\Servicos\CadastrosBasicos::class;
$dadosPessoa=['tipo_cadastro'=>'pessoas','empresa_id'=>'1','nome'=>'Pessoa teste servico CI','tipo'=>'FISICA','documento'=>'529.982.247-25','cliente'=>'1','socio'=>'1','apelido'=>'Apelido servico CI','cep'=>'48000-000','uf'=>'ba'];
$pessoaSvc::salvar($central,1,1,$dadosPessoa);
$idPessoaTeste=(int)$db->query("SELECT id FROM pessoas WHERE empresa_id=1 AND nome='Pessoa teste servico CI'")->fetchColumn();
conferir($idPessoaTeste>0,'Inclusao pelo servico de pessoas');
try{
 $pessoaSvc::salvar($central,1,1,array_replace($dadosPessoa,['nome'=>'Duplicada servico CI']));
 throw new RuntimeException('Duplicidade aceita pelo servico');
}catch(DomainException $e){conferir(str_contains($e->getMessage(),'CPF/CNPJ já cadastrado'),'Mensagem de duplicidade documental');}
$pessoaSvc::salvar($central,1,1,['tipo_cadastro'=>'pessoas','empresa_id'=>'1','id'=>(string)$idPessoaTeste,'nome'=>'Pessoa teste editada CI']);
$s=$db->prepare('SELECT nome,documento,apelido,cep,uf,cliente,socio FROM pessoas WHERE empresa_id=1 AND id=?');$s->execute([$idPessoaTeste]);$pessoaTeste=$s->fetch(PDO::FETCH_ASSOC);
conferir($pessoaTeste['nome']==='Pessoa teste editada CI'&&$pessoaTeste['documento']==='52998224725'&&$pessoaTeste['apelido']==='Apelido servico CI'&&$pessoaTeste['cep']==='48000000'&&$pessoaTeste['uf']==='BA'&&(int)$pessoaTeste['cliente']===1&&(int)$pessoaTeste['socio']===1,'Edicao parcial preserva dados cadastrais');
$nega(fn()=>$pessoaSvc::salvar($central,1,1,array_replace($dadosPessoa,['empresa_id'=>'2'])));
$nega(fn()=>$pessoaSvc::salvar($central,1,1,array_replace($dadosPessoa,['documento'=>'11111111111'])));
conferir(!$db->inTransaction(),'Sem transacao residual no cadastro de pessoas');
$db->prepare('DELETE FROM pessoas WHERE empresa_id=1 AND id=?')->execute([$idPessoaTeste]);
echo "Integracao do servico de pessoas OK\n";

// Qualquer pessoa ativa da empresa participa de títulos manuais, sem afrouxar origens comerciais.
$pf=\Fulcrum\Modulos\Financeiro\Servicos\PessoasFinanceiras::class;
$tf=\Fulcrum\Modulos\Financeiro\Servicos\Titulos::class;
$ef=\Fulcrum\Modulos\Financeiro\Servicos\Edicao::class;
$basePessoa=['tipo_cadastro'=>'pessoas','empresa_id'=>'1','tipo'=>'FISICA'];
$idsFinanceiros=[];
foreach(['cliente','fornecedor','funcionario','socio','nenhum','inativo'] as $papel){
 $dados=array_replace($basePessoa,['nome'=>'Financeiro CI '.$papel]);
 if(!in_array($papel,['nenhum','inativo'],true))$dados[$papel]='1';
 $pessoaSvc::salvar($central,1,1,$dados);
 $q=$db->prepare('SELECT id FROM pessoas WHERE empresa_id=1 AND nome=?');$q->execute([$dados['nome']]);
 $idsFinanceiros[$papel]=(int)$q->fetchColumn();
}
$nega(fn()=>$pessoaSvc::salvar($central,1,1,array_replace($basePessoa,['nome'=>'Socio inválido','socio'=>'2'])));
$pessoaSvc::salvar($central,1,1,['tipo_cadastro'=>'pessoas','empresa_id'=>'1','id'=>(string)$idsFinanceiros['inativo'],'operacao'=>'estado','ativo'=>'0']);
$disponiveis=array_map('intval',array_column($pf::listar($db,1),'id'));
foreach($idsFinanceiros as $papel=>$pid)conferir(in_array($pid,$disponiveis,true)===($papel!=='inativo'),'Elegibilidade de '.$papel);
conferir(!in_array(2,$disponiveis,true),'Seletor nao consulta outra empresa');
$parcelasManuais=[['valor'=>'100.00','vencimento'=>'2099-12-10']];
$titulosManuais=[];
foreach(['DESPESA'=>3,'RECEITA'=>1] as $natureza=>$categoria){
 $baseTitulo=['natureza'=>$natureza,'descricao'=>'Titulo manual CI','categoria_id'=>$categoria,'valor'=>'100.00','data_emissao'=>'2099-12-01','data_competencia'=>'2099-12-01'];
 foreach($idsFinanceiros as $papel=>$pid){
  $dados=$baseTitulo+['pessoa_id'=>$pid];
  if($papel==='inativo'){$nega(fn()=>$tf::criar($central,1,1,1,$dados,$parcelasManuais));continue;}
  $tid=$tf::criar($central,1,1,1,$dados,$parcelasManuais);$titulosManuais[]=$tid;
  $q=$db->prepare('SELECT pessoa_id FROM titulos_financeiros WHERE empresa_id=1 AND id=?');$q->execute([$tid]);
  conferir((int)$q->fetchColumn()===$pid,'Titulo manual '.$natureza.' '.$papel);
  $edicao=array_replace($dados,['acao'=>'editar_titulo','titulo_id'=>$tid,'pessoa_id'=>$idsFinanceiros['socio']]);
  $ef::salvar($central,1,1,1,$edicao);
  $q->execute([$tid]);conferir((int)$q->fetchColumn()===$idsFinanceiros['socio'],'Edicao manual para socio');
  $nega(fn()=>$ef::salvar($central,1,1,1,array_replace($edicao,['pessoa_id'=>2])));
  $nega(fn()=>$ef::salvar($central,1,1,1,array_replace($edicao,['pessoa_id'=>$idsFinanceiros['inativo']])));
 }
 $nega(fn()=>$tf::criar($central,1,1,1,$baseTitulo+['pessoa_id'=>2],$parcelasManuais));
 $nega(fn()=>$tf::criar($central,1,1,2,$baseTitulo+['pessoa_id'=>2],$parcelasManuais));
}
$db->beginTransaction();
try{
 $nega(fn()=>$tf::inserirNaTransacao($db,1,1,$baseTitulo+['pessoa_id'=>$idsFinanceiros['socio']],$parcelasManuais,exigirCliente:true));
}finally{$db->rollBack();}
foreach($titulosManuais as $tid){
 $db->prepare('DELETE FROM parcelas_financeiras WHERE empresa_id=1 AND titulo_id=?')->execute([$tid]);
 $db->prepare('DELETE FROM titulos_financeiros WHERE empresa_id=1 AND id=?')->execute([$tid]);
}
foreach($idsFinanceiros as $pid)$db->prepare('DELETE FROM pessoas WHERE empresa_id=1 AND id=?')->execute([$pid]);
echo "Integracao de beneficiarios e pagadores sem restricao de papel OK\n";

// Hierarquia: persistência, restricoes, uso transacional e relatorio sem duplicidade.
$cf=\Fulcrum\Modulos\Financeiro\Servicos\CategoriasFinanceiras::class;
$relCf=\Fulcrum\Modulos\Financeiro\Servicos\Relatorios::class;
$baseCf=['tipo_cadastro'=>'categorias_financeiras','empresa_id'=>'1','natureza'=>'DESPESA'];
$criarCf=static function(string $nome,string $tipo,?int $pai=null,string $natureza='DESPESA')use($pessoaSvc,$central,$baseCf,$db):int{
 $pessoaSvc::salvar($central,1,1,array_replace($baseCf,['nome'=>$nome,'tipo_categoria'=>$tipo,'categoria_pai_id'=>(string)($pai??''),'natureza'=>$natureza]));
 $q=$db->prepare('SELECT id FROM categorias_financeiras WHERE empresa_id=1 AND nome=?');$q->execute([$nome]);return (int)$q->fetchColumn();
};
$grupoCf=$criarCf('Grupo CI hierarquia','SINTETICA');
$subCf=$criarCf('Subgrupo CI hierarquia','SINTETICA',$grupoCf);
$folhaCf=$criarCf('Folha CI hierarquia','ANALITICA',$subCf);
$folha2Cf=$criarCf('Segunda CI hierarquia','ANALITICA',$grupoCf);
$receitaCf=$criarCf('Grupo receita CI hierarquia','SINTETICA',null,'RECEITA');
$editarCf=static fn(int $id,array $d)=>$pessoaSvc::salvar($central,1,1,array_replace($baseCf,['id'=>(string)$id],$d));
$estadoCf=static fn(int $id,string $ativo)=>$editarCf($id,['operacao'=>'estado','ativo'=>$ativo]);
$nega(fn()=>$editarCf($grupoCf,['nome'=>'Grupo CI hierarquia','tipo_categoria'=>'SINTETICA','categoria_pai_id'=>(string)$subCf]));
$nega(fn()=>$editarCf($subCf,['nome'=>'Subgrupo CI hierarquia','tipo_categoria'=>'ANALITICA']));
$nega(fn()=>$criarCf('Pai analitico CI','ANALITICA',$folhaCf));
$nega(fn()=>$criarCf('Pai de outra natureza CI','ANALITICA',$receitaCf));
$nega(fn()=>$criarCf('Pai de outra empresa CI','ANALITICA',2));
$nega(fn()=>$estadoCf($grupoCf,'0'));
$opCf=array_column($cf::opcoes($db,1,'DESPESA'),'nome','id');
conferir(!isset($opCf[$grupoCf])&&!isset($opCf[$subCf])&&$opCf[$folhaCf]==='Grupo CI hierarquia / Subgrupo CI hierarquia / Folha CI hierarquia','Seletores analiticos com caminho');
$pagCf=$cf::paginar($db,[['id'=>1]],['busca'=>'Subgrupo CI hierarquia','natureza'=>'DESPESA','tipo_categoria'=>'ANALITICA']);
conferir($pagCf['total']===1&&(int)$pagCf['registros'][0]['id']===$folhaCf,'Filtro por caminho e natureza');
$dadosCf=['natureza'=>'DESPESA','descricao'=>'Hierarquia CI','pessoa_id'=>1,'valor'=>'12.34','data_emissao'=>'2098-11-01','data_competencia'=>'2098-11-01'];
$parcCf=[['valor'=>'12.34','vencimento'=>'2098-11-10']];
$nega(fn()=>$tf::criar($central,1,1,1,$dadosCf+['categoria_id'=>$grupoCf],$parcCf));
$tidCf=$tf::criar($central,1,1,1,$dadosCf+['categoria_id'=>$folhaCf],$parcCf);
$nega(fn()=>$ef::salvar($central,1,1,1,array_replace($dadosCf,['acao'=>'editar_titulo','titulo_id'=>$tidCf,'categoria_id'=>$grupoCf])));
$nega(fn()=>$editarCf($folhaCf,['nome'=>'Folha CI hierarquia','tipo_categoria'=>'SINTETICA']));
$nega(fn()=>$editarCf($folhaCf,['nome'=>'Folha CI hierarquia','tipo_categoria'=>'ANALITICA','natureza'=>'RECEITA']));
$tid2Cf=$tf::criar($central,1,1,1,array_replace($dadosCf,['categoria_id'=>$folha2Cf,'valor'=>'5.66']),[['valor'=>'5.66','vencimento'=>'2098-11-10']]);
$rCf=$relCf::competencia($central,1,1,'2098-11-01','2098-11-30',1,$grupoCf);
conferir(count($rCf['linhas'])===2,'Filtro de grupo inclui descendentes');
$hCf=\Fulcrum\Modulos\Financeiro\Visoes\Relatorios::renderizar($rCf,'2098-11-01','2098-11-30');
conferir(str_contains($hCf,'<h3>Despesas</h3><strong>R$ 18,00</strong>')&&str_contains($hCf,'Subtotais por categoria sintética'),'Subtotais sem dupla contagem');
$rCf=$relCf::competencia($central,1,1,'2098-11-01','2098-11-30',1,$subCf);
conferir(count($rCf['linhas'])===1&&$rCf['linhas'][0]['valor']==='12.34','Filtro de subgrupo');
$nega(fn()=>$relCf::competencia($central,1,1,'2098-11-01','2098-11-30',1,2));
$estadoCf($folhaCf,'0');$estadoCf($subCf,'0');
$nega(fn()=>$estadoCf($folhaCf,'1'));
$estadoCf($subCf,'1');$estadoCf($folhaCf,'1');
foreach([$tidCf,$tid2Cf] as $tid){$db->prepare('DELETE FROM parcelas_financeiras WHERE empresa_id=1 AND titulo_id=?')->execute([$tid]);$db->prepare('DELETE FROM titulos_financeiros WHERE empresa_id=1 AND id=?')->execute([$tid]);}
foreach([$folhaCf,$folha2Cf,$subCf,$grupoCf,$receitaCf] as $cid)$db->prepare('DELETE FROM categorias_financeiras WHERE empresa_id=1 AND id=?')->execute([$cid]);
echo "Integracao hierarquia de categorias OK\n";



$forma=$formas::salvar($central,1,1,1,0,'Dinheiro CI','DINHEIRO',1,true);
conferir($forma>0,'Cadastro de forma de pagamento');
$nega(fn()=>$formas::salvar($central,1,1,1,0,'Dinheiro CI','DINHEIRO',1,true));
$nega(fn()=>$formas::salvar($central,1,1,1,0,'PIX sem conta','PIX',null,true));
$nega(fn()=>$formas::salvar($central,1,1,1,0,'Conta alheia','PIX',90,true));
$nega(fn()=>$formas::salvar($central,1,1,2,$forma,'Alteracao cruzada','DINHEIRO',1,true));
conferir(count($formas::listar($central,1,1,1))===1,'Forma ativa disponivel');
$formas::salvar($central,1,1,1,$forma,'Dinheiro CI','DINHEIRO',1,false);
conferir(count($formas::listar($central,1,1,1))===0&&count($formas::listar($central,1,1,1,false))===1,'Inativacao preserva cadastro');
$formas::salvar($central,1,1,1,$forma,'Dinheiro CI','DINHEIRO',1,true);
$formaPrazo=$formas::salvar($central,1,1,1,0,'Prazo CI','A_PRAZO',null,true);
$vm=$ras::criar($central,1,1,1,1,'ERP',str_repeat('e',64));
$ras::incluir($central,1,1,1,$vm,'PRODUTO',1,'1');
$ras::incluir($central,1,1,1,$vm,'SERVICO',$idServico,'1');
$pg=[['forma_id'=>$forma,'valor'=>'45.50','vencimento'=>'2099-01-01','valor_entregue'=>'50.00'],['forma_id'=>$formaPrazo,'valor'=>'100.00','vencimento'=>'2099-02-01']];
$err=$pg;$err[1]['valor']='99.99';
$nega(fn()=>$final::comPagamentos($central,1,1,1,$vm,1,1,'2099-01-01',$err));
conferir($saldo(1)==='4.0000','Pagamento divergente reverte estoque');
$s=$db->prepare('SELECT COUNT(*) FROM vendas_finalizacoes WHERE empresa_id=1 AND venda_id=?');$s->execute([$vm]);conferir((int)$s->fetchColumn()===0,'Sem finalizacao apos falha');
$insuf=$pg;$insuf[0]['valor_entregue']='45.49';
$nega(fn()=>$final::comPagamentos($central,1,1,1,$vm,1,1,'2099-01-01',$insuf));
$indevido=$pg;$indevido[1]['valor_entregue']='100.00';
$nega(fn()=>$final::comPagamentos($central,1,1,1,$vm,1,1,'2099-01-01',$indevido));
conferir($saldo(1)==='4.0000','Troco invalido preserva estoque');
$tm=$final::comPagamentos($central,1,1,1,$vm,1,1,'2099-01-01',$pg);
conferir($saldo(1)==='3.0000','Venda combinada movimenta estoque');
conferir($final::comPagamentos($central,1,1,1,$vm,1,1,'2099-01-01',$pg)===$tm,'Pagamento combinado idempotente');
$nega(fn()=>$final::comPagamentos($central,1,1,1,$vm,1,1,'2099-01-01',$err));
$nega(fn()=>$final::aPrazo($central,1,1,1,$vm,1,1,'2099-01-01','2099-02-01'));
$s=$db->prepare('SELECT p.valor,p.valor_entregue,p.troco,p.modalidade,p.baixa_id,f.titulo_id,b.principal FROM vendas_pagamentos p JOIN parcelas_financeiras f ON f.empresa_id=p.empresa_id AND f.id=p.parcela_id LEFT JOIN baixas_financeiras b ON b.empresa_id=p.empresa_id AND b.id=p.baixa_id WHERE p.empresa_id=1 AND p.venda_id=? ORDER BY p.id');$s->execute([$vm]);$ps=$s->fetchAll(PDO::FETCH_ASSOC);
conferir(count($ps)===2&&$ps[0]['principal']==='45.50'&&$ps[0]['valor_entregue']==='50.00'&&$ps[0]['troco']==='4.50'&&$ps[1]['baixa_id']===null&&$ps[1]['valor']==='100.00'&&(int)$ps[0]['titulo_id']===$tm&&(int)$ps[1]['titulo_id']===$tm,'Recebimento imediato e parcela futura vinculados');
$s=$db->prepare('SELECT parcela_id FROM vendas_pagamentos WHERE empresa_id=1 AND baixa_id=?');$s->execute([$ps[0]['baixa_id']]);$parcelaVenda=(int)$s->fetchColumn();
$nega(fn()=>\Fulcrum\Modulos\Financeiro\Servicos\Baixas::registrar($central,1,1,1,$parcelaVenda,['data_baixa'=>'2099-01-02'],(int)$ps[0]['baixa_id']));
$div=$pg;$div[0]['valor_entregue']='51.00';
$nega(fn()=>$final::comPagamentos($central,1,1,1,$vm,1,1,'2099-01-01',$div));
$nega(fn()=>$cancel::executar($central,1,1,1,$vm,'Venda paga'));
conferir($saldo(1)==='3.0000','Cancelamento de venda paga bloqueado sem alterar estoque');
$nega(fn()=>$cancel::executar($central,1,1,1,$vm,'Data anterior','2098-12-31'));
conferir($saldo(1)==='3.0000','Estorno invalido preserva estoque');
$cancel::executar($central,1,1,1,$vm,'Devolucao confirmada','2099-01-02');
conferir($saldo(1)==='4.0000','Cancelamento pago recompõe estoque');
$s=$db->prepare('SELECT principal,estorno_de FROM baixas_financeiras WHERE empresa_id=1 AND estorno_de=?');$s->execute([$ps[0]['baixa_id']]);$reversao=$s->fetch(PDO::FETCH_ASSOC);
conferir($reversao&&$reversao['principal']==='45.50','Estorno devolve valor liquido sem duplicar troco');
$nega(fn()=>$cancel::executar($central,1,1,1,$vm,'Repeticao','2099-01-02'));
conferir($saldo(1)==='4.0000','Cancelamento pago repetido sem duplicacao');
$db->exec("DELETE FROM perfis_permissoes WHERE perfil_id=1 AND permissao='cadastros.editar'");
$anon=$ras::criar($central,1,1,1,null,'PDV',str_repeat('f',64));
$ras::incluir($central,1,1,1,$anon,'PRODUTO',1,'1');
$pa=[['forma_id'=>$forma,'valor'=>'25.00','vencimento'=>'2099-01-01']];
$nega(fn()=>$final::comPagamentos($central,1,1,1,$anon,1,1,'2099-01-01',$pa));
$cfg=\Fulcrum\Modulos\Vendas\Servicos\Configuracoes::class;
$nega(fn()=>$cfg::consumidor($central,1,1,1,1));
$db->exec("INSERT INTO perfis_permissoes(perfil_id,permissao) VALUES(1,'cadastros.editar')");
$nega(fn()=>$cfg::consumidor($central,1,1,1,2));
$cfg::consumidor($central,1,1,1,1);
$nega(fn()=>$final::aPrazo($central,1,1,1,$anon,1,1,'2099-01-01','2099-02-01'));
$pp=[['forma_id'=>$formaPrazo,'valor'=>'25.00','vencimento'=>'2099-02-01']];
$nega(fn()=>$final::comPagamentos($central,1,1,1,$anon,1,1,'2099-01-01',$pp));
conferir($saldo(1)==='4.0000','Venda anonima invalida preserva estoque');
$ta=$final::comPagamentos($central,1,1,1,$anon,1,1,'2099-01-01',$pa);
conferir($ras::consultar($central,1,1,1,$anon)['venda']['pessoa_id']===null,'Venda permanece sem identificacao');
$s=$db->prepare('SELECT pessoa_id FROM titulos_financeiros WHERE empresa_id=1 AND id=?');$s->execute([$ta]);conferir((int)$s->fetchColumn()===1,'Referencia financeira configurada');
$cancel::executar($central,1,1,1,$anon,'Devolucao','2099-01-02');
conferir($saldo(1)==='4.0000','Cancelamento anonimo recompõe estoque');
$db->exec("DELETE FROM perfis_permissoes WHERE perfil_id=1 AND permissao='cadastros.editar'");
$cx=\Fulcrum\Modulos\Vendas\Servicos\Caixas::class;
$nega(fn()=>$cx::abrir($central,1,1,1,2,'100.00'));
$caixa=$cx::abrir($central,1,1,1,1,'100.00');
$nega(fn()=>$cx::abrir($central,1,1,1,1,'100.00'));
$movCaixa=$cx::movimentar($central,1,1,1,$caixa,'SUPRIMENTO','50.00','Fundo adicional',str_repeat('a',64));
conferir($cx::movimentar($central,1,1,1,$caixa,'SUPRIMENTO','50.00','Fundo adicional',str_repeat('a',64))===$movCaixa,'Suprimento idempotente');
$nega(fn()=>$cx::movimentar($central,1,1,1,$caixa,'SUPRIMENTO','51.00','Fundo adicional',str_repeat('a',64)));
$nega(fn()=>$cx::movimentar($central,1,1,1,$caixa,'SANGRIA','0','Retirada',str_repeat('b',64)));
$cx::movimentar($central,1,1,1,$caixa,'SANGRIA','20.00','Retirada',str_repeat('b',64));
$s=$db->prepare('SELECT COUNT(*) FROM vendas_caixas_movimentos WHERE empresa_id=1 AND caixa_id=?');$s->execute([$caixa]);conferir((int)$s->fetchColumn()===2,'Movimentos operacionais sem duplicacao');
$nega(fn()=>$cx::movimentar($central,1,1,1,$caixa,'SANGRIA','130.01','Excesso',hash('sha256','excesso')));
$vc=$ras::criar($central,1,1,1,1,'PDV',hash('sha256','caixa-ci'));
$ras::incluir($central,1,1,1,$vc,'PRODUTO',1,'1');
$pc=[['forma_id'=>$forma,'valor'=>'25.00','vencimento'=>'2099-01-01','valor_entregue'=>'30.00']];
$tc=$final::comPagamentos($central,1,1,1,$vc,1,1,'2099-01-01',$pc);
conferir($final::comPagamentos($central,1,1,1,$vc,1,1,'2099-01-01',$pc)===$tc,'Sessao inferida idempotente');
conferir($cx::conferir($central,1,1,1,$caixa)['esperado']===15500,'Saldo inclui recebimento liquido sem troco');
$cancel::executar($central,1,1,1,$vc,'Devolucao','2099-01-02');
conferir($cx::conferir($central,1,1,1,$caixa)['esperado']===13000,'Cancelamento reduz saldo esperado');
$vc2=$ras::criar($central,1,1,1,1,'PDV',hash('sha256','caixa-ci-2'));
$ras::incluir($central,1,1,1,$vc2,'SERVICO',$idServico,'1');
$final::comPagamentos($central,1,1,1,$vc2,1,1,date('Y-m-d'),[['forma_id'=>$forma,'valor'=>'120.50','vencimento'=>date('Y-m-d')]]);
$fech=$cx::fechar($central,1,1,1,$caixa,'250.00');
conferir($fech['esperado']===25050&&$fech['divergencia']===-50,'Fechamento registra divergencia');
$nega(fn()=>$cx::fechar($central,1,1,1,$caixa,'250.00'));
$nega(fn()=>$cancel::executar($central,1,1,1,$vc2,'Devolucao','2099-01-02'));
$nega(fn()=>$cx::movimentar($central,1,1,1,$caixa,'SUPRIMENTO','10','Encerrado',hash('sha256','encerrado')));
$novoCaixa=$cx::abrir($central,1,1,1,1,'0');
conferir($novoCaixa!==$caixa,'Nova sessao apos encerramento');
$db->exec("INSERT INTO contas_financeiras(empresa_id,nome,tipo) VALUES(1,'Contrapartida CI','BANCO')");
$contra=(int)$db->lastInsertId();
$ch=hash('sha256','suprimento-integrado');
$mi=$cx::movimentar($central,1,1,1,$novoCaixa,'SUPRIMENTO','40.00','Teste integrado',$ch,$contra);
conferir($cx::movimentar($central,1,1,1,$novoCaixa,'SUPRIMENTO','40.00','Teste integrado',$ch,$contra)===$mi,'Transferencia idempotente');
$s=$db->prepare('SELECT t.* FROM vendas_caixas_movimentos m JOIN transferencias_financeiras t ON t.empresa_id=m.empresa_id AND t.id=m.transferencia_id WHERE m.empresa_id=1 AND m.id=?');$s->execute([$mi]);$tr=$s->fetch(PDO::FETCH_ASSOC);
conferir($tr&&(int)$tr['conta_origem_id']===$contra&&(int)$tr['conta_destino_id']===1&&$tr['valor']==='40.00','Suprimento financeiro vinculado');
$disp=\Fulcrum\Modulos\Financeiro\Servicos\Disponibilidades::class;
$nega(fn()=>$disp::transferir($central,1,1,1,1,$contra,date('Y-m-d'),'40.00',(int)$tr['id']));
$nega(fn()=>$cx::movimentar($central,1,1,1,$novoCaixa,'SANGRIA','10.00','Mesma conta',hash('sha256','mesma-conta'),1));
conferir($cx::conferir($central,1,1,1,$novoCaixa)['esperado']===4000,'Falha preserva saldo');
$cx::movimentar($central,1,1,1,$novoCaixa,'SANGRIA','10.00','Teste integrado',hash('sha256','sangria-integrada'),$contra);
conferir($cx::conferir($central,1,1,1,$novoCaixa)['esperado']===3000,'Sangria integrada');
$nega(fn()=>$cancel::executar($central,1,1,1,$vc2,'Saldo insuficiente',date('Y-m-d')));
$cx::movimentar($central,1,1,1,$novoCaixa,'SUPRIMENTO','100.00','Fundo devolucao',hash('sha256','fundo-devolucao'),$contra);
$cancel::executar($central,1,1,1,$vc2,'Devolucao posterior',date('Y-m-d'));
conferir($cx::conferir($central,1,1,1,$novoCaixa)['esperado']===950,'Devolucao reduz apenas caixa atual');
$s=$db->prepare('SELECT saldo_esperado,saldo_informado,demonstrativo_fechamento FROM vendas_caixas WHERE empresa_id=1 AND id=?');$s->execute([$caixa]);$hist=$s->fetch(PDO::FETCH_ASSOC);
conferir($hist['saldo_esperado']==='250.50'&&$hist['saldo_informado']==='250.00','Fechamento original preservado');
conferir(json_decode($hist['demonstrativo_fechamento'],true,512,JSON_THROW_ON_ERROR)===$fech,'Demonstrativo historico preservado');
$nega(fn()=>$cancel::executar($central,1,1,1,$vc2,'Duplicada',date('Y-m-d')));
$db->exec("INSERT INTO perfis_permissoes(perfil_id,permissao) VALUES(1,'cadastros.editar')");
$pix=$formas::salvar($central,1,1,1,0,'PIX caixa CI','PIX',$contra,true);
$db->exec("DELETE FROM perfis_permissoes WHERE perfil_id=1 AND permissao='cadastros.editar'");
$vmix=$ras::criar($central,1,1,1,1,'PDV',hash('sha256','caixa-misto-ci'));
$ras::incluir($central,1,1,1,$vmix,'SERVICO',$idServico,'1');
$hoje=date('Y-m-d');
$final::comPagamentos($central,1,1,1,$vmix,1,1,$hoje,[['forma_id'=>$pix,'valor'=>'100.00','vencimento'=>$hoje],['forma_id'=>$forma,'valor'=>'20.50','vencimento'=>$hoje]]);
$res=$cx::conferir($central,1,1,1,$novoCaixa);
conferir($res['modalidades']['PIX']===10000&&$res['modalidades']['DINHEIRO']===2050&&$res['esperado']===3000,'PIX nao integra dinheiro fisico');
$cancel::executar($central,1,1,1,$vmix,'Cancelamento misto',$hoje);
conferir($cx::conferir($central,1,1,1,$novoCaixa)['esperado']===950,'Cancelamento misto recompõe saldo');
$db->exec("INSERT INTO contas_financeiras(empresa_id,nome,tipo) VALUES(1,'Segundo caixa CI','CAIXA')");
$segundaConta=(int)$db->lastInsertId();
$segundaSessao=$cx::abrir($central,1,1,1,$segundaConta,'0');
$ve=$ras::criar($central,1,1,1,1,'PDV',hash('sha256','sessao-explicita-ci'));
$ras::incluir($central,1,1,1,$ve,'SERVICO',$idServico,'1');
$pe=[['forma_id'=>$pix,'valor'=>'120.50','vencimento'=>$hoje]];
$nega(fn()=>$final::comPagamentos($central,1,1,1,$ve,1,1,$hoje,$pe,$caixa));
$te=$final::comPagamentos($central,1,1,1,$ve,1,1,$hoje,$pe,$segundaSessao);
conferir($cx::conferir($central,1,1,1,$segundaSessao)['modalidades']['PIX']===12050,'PIX na sessao escolhida');
conferir($cx::conferir($central,1,1,1,$segundaSessao)['esperado']===0,'PIX nao altera dinheiro');
conferir($final::comPagamentos($central,1,1,1,$ve,1,1,$hoje,$pe,$segundaSessao)===$te,'Sessao explicita idempotente');
$nega(fn()=>$final::comPagamentos($central,1,1,1,$ve,1,1,$hoje,$pe,$novoCaixa));
$cancel::executar($central,1,1,1,$ve,'Cancelar PIX',$hoje);
$cx::fechar($central,1,1,1,$segundaSessao,'0');
 // Devolução fracionada: o saldo deve cobrir a soma, não apenas cada parcela.
 $vf=$ras::criar($central,1,1,1,1,'PDV',hash('sha256','devolucao-fracionada-ci'));
 $ras::incluir($central,1,1,1,$vf,'SERVICO',$idServico,'1');
 $pf=[['forma_id'=>$forma,'valor'=>'60.00','vencimento'=>$hoje],['forma_id'=>$forma,'valor'=>'60.50','vencimento'=>$hoje]];
 $tf=$final::comPagamentos($central,1,1,1,$vf,1,1,$hoje,$pf,$novoCaixa);
 $cx::fechar($central,1,1,1,$novoCaixa,'130.00');
 $cxFracionado=$cx::abrir($central,1,1,1,1,'100.00');
 $nega(fn()=>$cancel::executar($central,1,1,1,$vf,'Saldo acumulado insuficiente',$hoje));
 conferir($cx::conferir($central,1,1,1,$cxFracionado)['esperado']===10000,'Falha de devolucao fracionada preserva caixa');
 conferir($ras::consultar($central,1,1,1,$vf)['venda']['situacao']==='FINALIZADA','Falha preserva venda');
 $q=$db->prepare('SELECT cancelado FROM titulos_financeiros WHERE empresa_id=1 AND id=?');$q->execute([$tf]);
 conferir((int)$q->fetchColumn()===0,'Falha preserva titulo financeiro');
 $q=$db->prepare('SELECT COUNT(*) FROM baixas_financeiras b JOIN parcelas_financeiras p ON p.empresa_id=b.empresa_id AND p.id=b.parcela_id WHERE p.empresa_id=1 AND p.titulo_id=? AND b.estorno_de IS NOT NULL');$q->execute([$tf]);
 conferir((int)$q->fetchColumn()===0,'Falha nao produz estornos financeiros parciais');

 $cx::movimentar($central,1,1,1,$cxFracionado,'SUPRIMENTO','20.50','Completar devolucao',hash('sha256','completar-fracionada'),$contra);
 $cancel::executar($central,1,1,1,$vf,'Devolucao fracionada',$hoje);
 conferir($cx::conferir($central,1,1,1,$cxFracionado)['esperado']===0,'Devolucao fracionada integral');
 $q=$db->prepare('SELECT cancelado FROM titulos_financeiros WHERE empresa_id=1 AND id=?');$q->execute([$tf]);
 conferir((int)$q->fetchColumn()===1,'Devolucao cancela titulo financeiro');
 $q=$db->prepare('SELECT COUNT(*) FROM baixas_financeiras b JOIN parcelas_financeiras p ON p.empresa_id=b.empresa_id AND p.id=b.parcela_id WHERE p.empresa_id=1 AND p.titulo_id=? AND b.estorno_de IS NOT NULL');$q->execute([$tf]);
 conferir((int)$q->fetchColumn()===2,'Devolucao estorna ambos os recebimentos');
 $cx::fechar($central,1,1,1,$cxFracionado,'0');

$vi=$ras::criar($central,1,1,1,null,'PDV',hash('sha256','identificar-cliente-ci'));
$ras::incluir($central,1,1,1,$vi,'SERVICO',$idServico,'1');
$ras::identificarCliente($central,1,1,1,$vi,1);
conferir((int)$ras::consultar($central,1,1,1,$vi)['venda']['pessoa_id']===1,'Consumidor identificado');
$nega(fn()=>$ras::identificarCliente($central,1,1,1,$vi,999999));
$ras::identificarCliente($central,1,1,1,$vi,null);
$di=$ras::consultar($central,1,1,1,$vi);
conferir($di['venda']['pessoa_id']===null&&$di['total']==='120.50','Remocao preserva carrinho');
$ras::cancelar($central,1,1,1,$vi);
$nega(fn()=>$ras::identificarCliente($central,1,1,1,$vi,1));
$nega(fn()=>$cfg::pdv($central,1,1,1,1,1));
$db->exec("INSERT INTO perfis_permissoes(perfil_id,permissao) VALUES(1,'cadastros.editar')");
$cfg::pdv($central,1,1,1,1,1);
$nega(fn()=>$cfg::pdv($central,1,1,1,3,1));
$cfg::pdv($central,1,1,1,2,1);
$param=$db->query('SELECT local_id,categoria_id FROM vendas_pdv_parametros WHERE empresa_id=1')->fetch(PDO::FETCH_ASSOC);
conferir((int)$param['local_id']===2&&(int)$param['categoria_id']===1,'Parametros PDV atualizados');
$db->exec("DELETE FROM perfis_permissoes WHERE perfil_id=1 AND permissao='cadastros.editar'");
echo "Integração vendas OK\n";
// Perfis e exceções individuais em empresa autorizada.
$central->exec("INSERT INTO usuarios(id,nome,email,senha_hash) VALUES(98,'Master perfis','master98@example.invalid','teste')");
$central->exec("INSERT INTO usuarios_organizacoes(usuario_id,organizacao_id,administrador) VALUES(98,1,1)");
$perfisOp=\Fulcrum\Modulos\Administracao\Servicos\PerfisOperacionais::class;
$individual=\Fulcrum\Modulos\Administracao\Servicos\PermissoesIndividuais::class;
$perm=\Fulcrum\Nucleo\Permissoes::class;
$perfilTeste=$perfisOp::salvar($central,98,1,0,'Perfil teste CI',['financeiro.consultar']);
conferir($perfisOp::consultar($central,98,1,$perfilTeste)['permissoes']===['financeiro.consultar'],'Modelo de perfil');
$nega(fn()=>$perfisOp::salvar($central,1,1,0,'Indevido',[]));
$nega(fn()=>$perfisOp::salvar($central,98,1,$perfilTeste,'Invalido',['plataforma.admin']));
putenv('PERMISSOES_INDIVIDUAIS_HABILITADAS=true');
try{
 conferir($perm::empresa($central,1,1,1,'financeiro.consultar'),'Permissao herdada');
 $individual::salvar($central,98,1,1,1,['financeiro.consultar'=>'NEGAR','financeiro.editar'=>'PERMITIR','comercial.cobrar'=>'NEGAR']);
 conferir(!$perm::empresa($central,1,1,1,'comercial.cobrar'),'Negacao individual de cobranca');
 conferir(!$perm::empresa($central,1,1,1,'financeiro.consultar'),'Negacao prevalece');
 conferir($perm::empresa($central,1,1,1,'financeiro.editar'),'Permissao individual');
 conferir(!$perm::empresa($central,1,1,2,'financeiro.editar'),'Excecao isolada por empresa');
 $nega(fn()=>$individual::salvar($central,1,1,1,1,['financeiro.consultar'=>'PERMITIR']));
 $individual::salvar($central,98,1,1,1,['financeiro.consultar'=>'HERDAR','financeiro.editar'=>'HERDAR','comercial.cobrar'=>'HERDAR']);
 conferir($perm::empresa($central,1,1,1,'comercial.cobrar'),'Restauracao de cobranca herdada');
 conferir($perm::empresa($central,1,1,1,'financeiro.consultar'),'Restauracao da heranca');
}finally{putenv('PERMISSOES_INDIVIDUAIS_HABILITADAS=false');}
$aud=\Fulcrum\Modulos\Administracao\Servicos\AuditoriaAdministrativa::class;
$nega(fn()=>$aud::consultar($central,1,1));
$nega(fn()=>$aud::consultar($central,98,2));
$nega(fn()=>$aud::consultar($central,98,1,'invalida'));
$nega(fn()=>$aud::consultar($central,98,1,'',0,'2026-02-30'));
$eventos=$aud::consultar($central,98,1,'permissoes.individual',98);
conferir(count($eventos)>=6,'Auditoria das excecoes');
$transicao=json_decode($eventos[0]['detalhes'],true,512,JSON_THROW_ON_ERROR);
conferir($transicao['usuario']===1&&$transicao['empresa']===1&&$transicao['antes']==='NEGAR'&&$transicao['depois']==='HERDAR','Transicao registrada');
$anteriores=$aud::consultar($central,98,1,'permissoes.individual',98,'','',(int)$eventos[0]['id']);
conferir(count($anteriores)===count($eventos)-1,'Cursor de auditoria');
conferir($aud::consultar($central,98,1,'permissoes.individual',999999)===[],'Filtro de autor');
conferir($aud::consultar($central,98,1,'permissoes.individual',98,'','',0,1,1)===$eventos,'Filtros combinados de empresa e alvo');
conferir($aud::consultar($central,98,1,'permissoes.individual',98,'','',0,2,1)===[],'Filtro de outra empresa');
conferir($aud::consultar($central,98,1,'permissoes.individual',98,'','',0,1,999999)===[],'Filtro de outro alvo');
$nega(fn()=>$aud::consultar($central,98,1,'',0,'','',0,-1));
$nega(fn()=>$aud::consultar($central,98,1,'',0,'','',0,0,-1));

$gestao=\Fulcrum\Modulos\Administracao\Servicos\UsuariosMaster::class;
putenv('PERMISSOES_INDIVIDUAIS_HABILITADAS=true');
try{
 $individual::salvar($central,98,1,1,1,['vendas.descontar'=>'PERMITIR']);
 $gestao::desvincularEmpresa($central,98,1,1,1);
 conferir(!$perm::empresa($central,1,1,1,'vendas.descontar'),'Revogacao do acesso');
 $gestao::vincularEmpresa($central,98,1,1,1,[$perfilTeste]);
 conferir(!$perm::empresa($central,1,1,1,'vendas.descontar'),'Excecao antiga nao restaurada');
 $gestao::vincularEmpresa($central,98,1,1,1,[1]);
}finally{putenv('PERMISSOES_INDIVIDUAIS_HABILITADAS=false');}
echo "Integracao perfis e permissoes OK\n";
$_SESSION['empresas_ids']=[2];
[, $fin]=$ctx::contexto($central,1,1,'financeiro.consultar');
conferir($fin===[],'Selecao restringe permissao');
$_SESSION['empresas_ids']=[1,2];
$db->exec('UPDATE usuarios_empresas SET ativo=0 WHERE usuario_id=1 AND empresa_id=1');
[, $fin]=$ctx::contexto($central,1,1,'financeiro.consultar');
conferir($fin===[],'Revogacao imediata de vinculo');
$ce=\Fulcrum\Nucleo\ContextoEmpresa::class;
conferir($ce::atuais($db,1)===[2]&&$_SESSION['empresas_ids']===[2],'Revogacao limpa selecao persistida');
$db->exec('UPDATE usuarios_empresas SET ativo=1 WHERE usuario_id=1 AND empresa_id=1');
conferir($ce::atuais($db,1)===[2],'Restabelecimento nao restaura selecao antiga');
$_SESSION['empresas_ids']='invalido';
conferir($ce::atuais($db,1)===[],'Selecao invalida descartada');
$_SESSION['empresas_ids']=[2];
$db->exec('UPDATE usuarios_empresas SET ativo=0 WHERE usuario_id=1 AND empresa_id=1');
$central->exec('UPDATE usuarios SET ativo=0 WHERE id=1');
try{$ctx::contexto($central,1,1,'comercial.consultar');throw new RuntimeException('Usuario inativo aceito');}catch(DomainException $e){}
echo "Integracao comercial: OK\n";

 // Gestão de usuários: organização isolada, plano limitado e proteção do Master.
 $central->exec("INSERT INTO planos(id,nome,limite_empresas,limite_usuarios,mensalidade) VALUES(99,'Plano teste usuarios',1,2,0)");
 $central->exec("INSERT INTO assinaturas(organizacao_id,plano_id,inicio,estado) VALUES(2,99,CURRENT_DATE,'ATIVA')");
 $central->exec("INSERT INTO usuarios(id,nome,email,senha_hash) VALUES(99,'Master teste','master99@example.invalid','teste')");
 $central->exec("INSERT INTO usuarios_organizacoes(usuario_id,organizacao_id,administrador) VALUES(99,2,1)");
 $orgs=\Fulcrum\Nucleo\GerenciadorOrganizacoes::class;
 $politica=\Fulcrum\Nucleo\Permissoes::class;
 putenv('PROVENTUS_HABILITADO=true');
 try{
  conferir($politica::organizacao($central,99,2)&&count($orgs::listar($central,99))===1,'Assinatura vigente');
  conferir(!$politica::organizacao($central,98,1)&&$orgs::listar($central,98)===[],'SaaS exige assinatura');
  $central->exec("UPDATE assinaturas SET estado='SUSPENSA' WHERE organizacao_id=2");
  conferir(!$politica::organizacao($central,99,2)&&$orgs::listar($central,99)===[],'Suspensao bloqueia acesso');
  $central->exec("UPDATE assinaturas SET estado='ATIVA',inicio=CURRENT_DATE-INTERVAL 2 DAY,fim=CURRENT_DATE-INTERVAL 1 DAY WHERE organizacao_id=2");
  conferir(!$politica::organizacao($central,99,2),'Assinatura expirada');
  $central->exec("UPDATE assinaturas SET inicio=CURRENT_DATE,fim=NULL WHERE organizacao_id=2");
  $central->exec("UPDATE planos SET ativo=0 WHERE id=99");
  conferir(!$politica::organizacao($central,99,2),'Plano inativo');
  $central->exec("UPDATE planos SET ativo=1 WHERE id=99");
  conferir($politica::organizacao($central,99,2),'Acesso restabelecido');
  $limitesEmpresa=\Fulcrum\Modulos\Administracao\Servicos\Limites::class;
  $central->exec("INSERT INTO assinaturas(organizacao_id,plano_id,inicio,estado) VALUES(2,99,CURRENT_DATE,'ATIVA')");
  $duplicada=(int)$central->lastInsertId();
  try{
   conferir(!$politica::organizacao($central,99,2)&&$orgs::listar($central,99)===[],'Assinatura duplicada bloqueada');
   $nega(fn()=>\Fulcrum\Nucleo\LimitesUsuarios::consultar($central,2));
   $nega(fn()=>$limitesEmpresa::verificar($central,$db,2,'empresa'));
  }finally{$central->prepare('DELETE FROM assinaturas WHERE id=?')->execute([$duplicada]);}
  $nega(fn()=>$limitesEmpresa::verificar($central,$db,1,'empresa'));
  // Banco de organização A: A, B e a empresa legada preservada pelas migrações.
  conferir((int)$db->query('SELECT COUNT(*) FROM empresas WHERE ativa=1')->fetchColumn()===3,'Tres empresas ativas incluindo a legada');
  $central->exec("INSERT INTO assinaturas(organizacao_id,plano_id,inicio,estado) VALUES(1,99,CURRENT_DATE,'ATIVA')");
  $temporaria=(int)$central->lastInsertId();
  try{
   $nega(fn()=>$limitesEmpresa::verificar($central,$db,1,'empresa'));
   $central->exec('UPDATE planos SET limite_empresas=3 WHERE id=99');
   $nega(fn()=>$limitesEmpresa::verificar($central,$db,1,'empresa'));
   $central->exec('UPDATE planos SET limite_empresas=4 WHERE id=99');
   $limitesEmpresa::verificar($central,$db,1,'empresa');
  }finally{
   $central->exec('UPDATE planos SET limite_empresas=1 WHERE id=99');
   $central->prepare('DELETE FROM assinaturas WHERE id=?')->execute([$temporaria]);
  }
 }finally{putenv('PROVENTUS_HABILITADO=false');}
 conferir($politica::organizacao($central,98,1),'Compatibilidade autonoma');
 $master=\Fulcrum\Modulos\Administracao\Servicos\UsuariosMaster::class;
 $lim=\Fulcrum\Nucleo\LimitesUsuarios::class;
 conferir($lim::consultar($central,2)['disponiveis']===1,'Master ocupa vaga');
 $operador=$master::criar($central,99,2,'Operacional','operacional99@example.invalid','SenhaTeste123!');
 conferir($lim::consultar($central,2)['disponiveis']===0,'Limite preenchido');
 $nega(fn()=>$master::criar($central,99,2,'Excedente','excedente99@example.invalid','SenhaTeste123!'));
 $nega(fn()=>$master::alterarEstado($central,99,2,99,false));
 $nega(fn()=>$master::editar($central,99,2,1,'Outro','outro@example.invalid'));
 $master::editar($central,99,2,$operador,'Operacional editado','operacional99@example.invalid');
 // Identidade compartilhada não pode ser alterada por um master local.
 $central->prepare('INSERT INTO usuarios_organizacoes(usuario_id,organizacao_id,administrador) VALUES(?,1,0)')->execute([$operador]);
 try{
  $nega(fn()=>$master::editar($central,99,2,$operador,'Alteracao indevida','indevido@example.invalid'));
  $q=$central->prepare('SELECT nome,email FROM usuarios WHERE id=?');$q->execute([$operador]);
  $identidade=$q->fetch(PDO::FETCH_ASSOC);
  conferir($identidade['nome']==='Operacional editado'&&$identidade['email']==='operacional99@example.invalid','Identidade compartilhada preservada');
  $master::alterarEstado($central,99,2,$operador,false);
  $q=$central->prepare('SELECT ativo FROM usuarios_organizacoes WHERE usuario_id=? AND organizacao_id=1');$q->execute([$operador]);
  conferir((int)$q->fetchColumn()===1,'Inativacao restrita a organizacao');
  $master::alterarEstado($central,99,2,$operador,true);
 }finally{$central->prepare('DELETE FROM usuarios_organizacoes WHERE usuario_id=? AND organizacao_id=1')->execute([$operador]);}
 $nega(fn()=>$master::editar($central,99,2,99,'Master indevido','indevido@example.invalid'));
 $nega(fn()=>$master::listar($central,$operador,2));
 $nega(fn()=>$master::paginar($central,$operador,2));
 $nega(fn()=>$master::paginar($central,99,2,'','invalido'));
 $p=$master::paginar($central,99,2,'operacional99@example.invalid','1',99);
 conferir($p['total']===1&&$p['pagina']===1&&(int)$p['registros'][0]['id']===$operador,'Pesquisa global de usuario e ajuste de pagina');
 conferir($master::paginar($central,99,2,'operacional99@example.invalid','0')['total']===0,'Filtro de usuario inativo');
 conferir($master::paginar($central,99,2,'sem-correspondencia-xyz')['registros']===[],'Pesquisa vazia');
 $db->beginTransaction();
 try{
  $ins=$db->prepare("INSERT INTO centros_custo(empresa_id,nome) VALUES(?,?)");
  for($i=1;$i<=255;$i++)$ins->execute([1,sprintf('Paginacao CI %03d',$i)]);
  $ins->execute([2,'Paginacao CI externa']);
  $svc=\Fulcrum\Modulos\Financeiro\Servicos\CadastrosBasicos::class;
  $empresas=[['id'=>1,'nome'=>'A']];
  $p=$svc::paginar($db,'centros_custo',$empresas,['busca'=>'Paginacao CI','pagina'=>1]);
  conferir($p['total']===255&&count($p['registros'])===50,'Paginacao sem teto e isolamento');
  $p=$svc::paginar($db,'centros_custo',$empresas,['busca'=>'Paginacao CI','pagina'=>2]);
  conferir($p['total']===255&&count($p['registros'])===50&&$p['registros'][0]['nome']==='Paginacao CI 051','Segunda pagina estavel');
  $p=$svc::paginar($db,'centros_custo',$empresas,['busca'=>'Paginacao CI','pagina'=>6]);
  conferir($p['total']===255&&count($p['registros'])===5&&$p['registros'][0]['nome']==='Paginacao CI 251','Registros alem do antigo teto de 200');
  $p=$svc::paginar($db,'centros_custo',$empresas,['busca'=>'Paginacao CI 255']);
  conferir($p['total']===1&&$p['registros'][0]['nome']==='Paginacao CI 255','Busca alem do antigo teto');
  $nega(fn()=>$svc::paginar($db,'centros_custo',$empresas,['empresa'=>'2']));
 }finally{$db->rollBack();}
 echo "Integracao de consultas paginadas OK\n";

 // Documentos sintéticos: unicidade por empresa, inativos e pesquisa literal.
 $db->beginTransaction();
 try{
  $ins=$db->prepare("INSERT INTO pessoas(empresa_id,nome,tipo,documento,ativa) VALUES(?,?,'FISICA',?,?)");
  $ins->execute([1,'Pessoa CI %_!', '52998224725',0]);
  $ins->execute([2,'Pessoa CI externa','52998224725',1]);
  try{
   $ins->execute([1,'Duplicada CI','52998224725',1]);
   throw new RuntimeException('Documento duplicado aceito');
  }catch(PDOException $e){conferir((int)($e->errorInfo[1]??0)===1062,'Restricao documental por empresa');}
  $ins->execute([1,'Sem documento CI A',null,1]);
  $ins->execute([1,'Sem documento CI B',null,1]);
  $p=$svc::paginar($db,'pessoas',[['id'=>1]],['busca'=>'529.982.247-25']);
  conferir($p['total']===1&&(int)$p['registros'][0]['ativa']===0,'Pesquisa documental isolada inclui inativos');
  $p=$svc::paginar($db,'pessoas',[['id'=>1],['id'=>2]],['busca'=>'52998224725']);
  conferir($p['total']===2,'Documento permitido em empresas distintas');
  $p=$svc::paginar($db,'pessoas',[['id'=>1]],['busca'=>'%_!']);
  conferir($p['total']===1&&$p['registros'][0]['nome']==='Pessoa CI %_!','Pesquisa literal de caracteres especiais');
 }finally{$db->rollBack();}
 echo "Integracao documental multiempresa OK\n";


 conferir(!$central->inTransaction(),'Sem transacao residual apos negativas');

 $master::alterarEstado($central,99,2,$operador,false);
 conferir($lim::consultar($central,2)['disponiveis']===1,'Inativacao libera vaga');
 $master::alterarEstado($central,99,2,$operador,true);
 conferir($lim::consultar($central,2)['disponiveis']===0,'Reativacao ocupa vaga');
 echo "Integracao usuarios Master OK\n";

 // Duas conexões independentes disputam a última vaga.
 $master::alterarEstado($central,99,2,$operador,false);
 $central->beginTransaction();
 $central->query('SELECT id FROM organizacoes WHERE id=2 FOR UPDATE')->fetchColumn();
 $processos=[];
 try{
  foreach(['1','2'] as $n){
   $p=proc_open([PHP_BINARY,__DIR__.'/concorrencia_usuarios_worker.php',$n],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);
   conferir(is_resource($p),'Inicio worker usuarios');
   fclose($pipes[0]);$processos[]=[$p,$pipes];
  }
  usleep(500000);$central->commit();$resultados=[];
  foreach($processos as [$p,$pipes]){
   $saida=stream_get_contents($pipes[1]);$erro=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);
   conferir(proc_close($p)===0,'Worker usuarios: '.$erro);$resultados[]=trim($saida);
  }
  sort($resultados);
  conferir($resultados===['CADASTRADO','LIMITE'],'Disputa pela ultima vaga');
  conferir($lim::consultar($central,2)['utilizados']===2,'Limite preservado sob concorrencia');
  $nega(fn()=>$master::alterarEstado($central,99,2,$operador,true));
 }finally{if($central->inTransaction())$central->rollBack();}
 echo "Concorrencia usuarios OK\n";

 // Ensaio de cópia lógica isolada: estrutura e dados das tabelas financeiras.
 $db->exec('CREATE DATABASE fulcrum_ci_restauracao CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
 try{
  foreach(['identidade_organizacao','empresas','titulos_financeiros','parcelas_financeiras','baixas_financeiras'] as $t){
   $db->exec("CREATE TABLE fulcrum_ci_restauracao.`$t` LIKE fulcrum_ci_organizacao.`$t`");
   $db->exec("INSERT INTO fulcrum_ci_restauracao.`$t` SELECT * FROM fulcrum_ci_organizacao.`$t`");
   $orig=$db->query("SELECT * FROM fulcrum_ci_organizacao.`$t` ORDER BY 1")->fetchAll(PDO::FETCH_ASSOC);
   $copia=$db->query("SELECT * FROM fulcrum_ci_restauracao.`$t` ORDER BY 1")->fetchAll(PDO::FETCH_ASSOC);
   conferir($orig===$copia,'Copia isolada preserva '.$t);
  }
  $restaurado=new PDO('mysql:host=127.0.0.1;port=3306;dbname=fulcrum_ci_restauracao;charset=utf8mb4','root','fulcrum_ci_local',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
  \Fulcrum\Nucleo\IdentidadeBanco::validar($restaurado,1);
  $nega(fn()=>\Fulcrum\Nucleo\IdentidadeBanco::validar($restaurado,2));
  echo "Copia logica isolada OK\n";
 }finally{$db->exec('DROP DATABASE fulcrum_ci_restauracao');}
