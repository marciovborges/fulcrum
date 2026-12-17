<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
require dirname(__DIR__).'/bootstrap/iniciar.php';
use Fulcrum\Nucleo\{BancoDados,Ambiente,IdentidadeBanco,Migracoes};
try{
 $tipo=$argv[1]??'';$acao=$argv[2]??'';
 if(!in_array($tipo,['central','organizacao'],true)||!in_array($acao,['listar','registrar'],true))throw new RuntimeException('Uso: php scripts/migracoes.php central|organizacao listar|registrar [id organizacao] [arquivo] --confirmo-aplicacao');
 $pos=3;
 if($tipo==='central')$db=BancoDados::central();
 else{
  $id=filter_var($argv[$pos++]??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);if(!$id)throw new RuntimeException('Organização inválida.');
  $p='DB_ORG_'.$id.'_';
  if(Ambiente::obter($p.'NOME')===Ambiente::obter('DB_CENTRAL_NOME'))throw new RuntimeException('Banco operacional inválido.');
  $db=BancoDados::conectar(Ambiente::obter($p.'HOST'),(int)Ambiente::obter($p.'PORTA','3306'),Ambiente::obter($p.'NOME'),Ambiente::obter($p.'USUARIO'),Ambiente::obter($p.'SENHA'));
  IdentidadeBanco::validar($db,$id);
 }
 if($acao==='registrar'){
  if(($argv[$pos+1]??'')!=='--confirmo-aplicacao')throw new RuntimeException('Confirmação explícita necessária.');
  Migracoes::registrar($db,$tipo,$argv[$pos]??'');
 }
 $resultado=Migracoes::consultar($db,$tipo);
 foreach($resultado['linhas'] as $l)echo $l['arquivo']."\t".$l['estado'].PHP_EOL;
}catch(Throwable $e){fwrite(STDERR,"Operação não concluída. Confira configuração, identidade e argumentos.\n");exit(1);}
