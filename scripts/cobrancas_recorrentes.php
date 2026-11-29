<?php
declare(strict_types=1);
use Fulcrum\Nucleo\{BancoDados,ContextoEmpresa,Ambiente};
use Fulcrum\Modulos\Comercial\Servicos\Cobrancas;
if(PHP_SAPI!=='cli')exit(1);
require dirname(__DIR__).'/bootstrap/iniciar.php';
if($argc!==5||!in_array($argv[4],['--verificar','--executar'],true)){
 fwrite(STDERR,"Uso: php scripts/cobrancas_recorrentes.php ORGANIZACAO EMPRESA USUARIO --verificar|--executar\n");exit(2);
}
foreach(array_slice($argv,1,3) as $v)if(!preg_match('/^[1-9][0-9]*$/D',$v)||(string)(int)$v!==$v)exit(2);
[$org,$empresa,$u]=array_map('intval',array_slice($argv,1,3));
$lock=null;
try{
 $central=BancoDados::central();
 $db=ContextoEmpresa::banco($central,$u,$org);
 ContextoEmpresa::selecionar($db,$u,[$empresa]);
 \Fulcrum\Modulos\Comercial\Servicos\Contratos::contexto($central,$u,$org,$empresa,'comercial.cobrar');
 \Fulcrum\Modulos\Comercial\Servicos\Contratos::contexto($central,$u,$org,$empresa,'financeiro.editar');
 if($argv[4]==='--verificar'){echo "Contexto e permissoes validados; nenhuma cobranca emitida.\n";exit(0);}
 if(Ambiente::obter('COBRANCAS_AUTOMATICAS_HABILITADAS','false')!=='true')throw new DomainException('Executor desabilitado.');
 $lock=fopen(dirname(__DIR__).'/.requisicoes.lock','c');
 if(!$lock||!flock($lock,LOCK_SH|LOCK_NB))throw new RuntimeException('Aplicacao em manutencao.');
 if(is_file(dirname(__DIR__).'/.manutencao'))throw new RuntimeException('Aplicacao em manutencao.');
 $nome='fulcrum:cobrancas:'.$org.':'.$empresa;
 $s=$db->prepare('SELECT GET_LOCK(?,0)');$s->execute([$nome]);
 if((int)$s->fetchColumn()!==1)throw new RuntimeException('Processamento simultaneo.');
 try{
 $r=Cobrancas::lote($central,$u,$org,$empresa);
 echo json_encode(['data'=>date(DATE_ATOM),'organizacao'=>$org,'empresa'=>$empresa,'usuario'=>$u]+$r,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),PHP_EOL;
 $codigo=$r['falhas']?1:0;
 }finally{$s=$db->prepare('SELECT RELEASE_LOCK(?)');$s->execute([$nome]);}
 exit($codigo);
}catch(Throwable $e){fwrite(STDERR,"Falha no executor de cobrancas; verifique contexto, permissoes, manutencao e configuracao.\n");exit(1);}
