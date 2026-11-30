<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Financeiro\Servicos;
use PDO;
use DomainException;
final class PacoteContabil {
 public static function gerar(PDO $central,int $u,int $org,int $empresa,string $mes):string {
  if(!class_exists(\ZipArchive::class))throw new DomainException('Extensão ZIP indisponível.');
  [$db,$emp]=CadastrosBasicos::contexto($central,$u,$org,'financeiro.consultar');
  if(!in_array($empresa,array_map('intval',array_column($emp,'id')),true))throw new DomainException('Empresa não autorizada.');
  $path=tempnam(sys_get_temp_dir(),'fulcrum-contabil-');
  if($path===false)throw new DomainException('Não foi possível criar pacote temporário.');
  chmod($path,0600);
  $zip=new \ZipArchive();$aberto=false;
  try{
   if($zip->open($path,\ZipArchive::OVERWRITE)!==true)throw new DomainException('Falha ao criar ZIP.');
   $aberto=true;
   $db->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
   $db->beginTransaction();
   $d=FechamentoContabil::consultar($central,$u,$org,$empresa,$mes);
   $csv=fopen('php://temp','w+');fwrite($csv,"\xEF\xBB\xBF");
   fputcsv($csv,['ID','Competência','Emissão','Fornecedor','Descrição','Documento','Valor','Anexos','Notas fiscais','Baixas sem comprovante'],';','"','');
   $manifesto=[];$bytes=0;$quantidade=0;
   $q=$db->prepare('SELECT id,tipo,nome_original,sha256,tamanho,parcela_id,baixa_id FROM financeiro_documentos WHERE empresa_id=? AND titulo_id=? AND arquivado_em IS NULL ORDER BY id');
   $b=$db->prepare('SELECT conteudo FROM financeiro_documentos WHERE empresa_id=? AND titulo_id=? AND id=? AND arquivado_em IS NULL');
   foreach($d['linhas'] as $l){
    $id=(int)$l['id'];
    fputcsv($csv,[$id,$l['data_competencia'],$l['data_emissao'],FechamentoContabil::csvCampo($l['pessoa']),FechamentoContabil::csvCampo($l['descricao']),FechamentoContabil::csvCampo((string)$l['documento']),str_replace('.',',',$l['valor']),$l['anexos'],$l['fiscais'],$l['baixas_sem_comprovante']],';','"','');
    $q->execute([$empresa,$id]);
    foreach($q->fetchAll(PDO::FETCH_ASSOC) as $a){
     $bytes+=(int)$a['tamanho'];$quantidade++;
     if($bytes>52428800||$quantidade>1000)throw new DomainException('Pacote excede 50 MiB de anexos ou mil arquivos.');
     $b->execute([$empresa,$id,$a['id']]);$conteudo=$b->fetchColumn();
     if(!is_string($conteudo)||strlen($conteudo)!==(int)$a['tamanho']||!hash_equals($a['sha256'],hash('sha256',$conteudo)))throw new DomainException('Falha de integridade no documento '.(int)$a['id'].'.');
     $nome=preg_replace('/[^a-zA-Z0-9._-]/','_',basename($a['nome_original']));
     $arquivo='documentos/titulo-'.$id.'/'.(int)$a['id'].'-'.$nome;
     if(!$zip->addFromString($arquivo,$conteudo))throw new DomainException('Falha ao incluir documento.');
     $manifesto[]=['arquivo'=>$arquivo,'titulo'=>$id,'parcela'=>$a['parcela_id'],'baixa'=>$a['baixa_id'],'tipo'=>$a['tipo'],'nome_original'=>$a['nome_original'],'sha256'=>$a['sha256']];
    }
   }
   rewind($csv);$texto=stream_get_contents($csv);fclose($csv);
   if(!$zip->addFromString('relacao-despesas.csv',$texto)||!$zip->addFromString('manifesto.json',json_encode(['empresa'=>$empresa,'competencia'=>$mes,'regime'=>'competencia','documentos'=>$manifesto],JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR)))throw new DomainException('Falha ao incluir índice.');
   $db->commit();
   $ok=$zip->close();$aberto=false;if(!$ok)throw new DomainException('Falha ao finalizar ZIP.');
   return $path;
  }catch(\Throwable $x){if($db->inTransaction())$db->rollBack();if($aberto)$zip->close();@unlink($path);throw $x;}
 }
}
