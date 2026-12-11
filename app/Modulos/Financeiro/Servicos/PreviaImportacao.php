<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Financeiro\Servicos;
use DomainException;
final class PreviaImportacao {
 /** Leitura limitada, sem persistencia ou inferencia de mapeamento. */
 public static function analisar(string $csv,string $separador=';',int $limite=20):array {
  if(!in_array($separador,[';',',',"\t"],true)||$limite<1||$limite>100)throw new DomainException('Configuracao de previa invalida.');
  if(strlen($csv)>5*1024*1024||!mb_check_encoding($csv,'UTF-8')||str_contains($csv,"\0"))throw new DomainException('Arquivo invalido: utilize CSV UTF-8 de ate 5 MiB.');
  if(str_starts_with($csv,"\xEF\xBB\xBF"))$csv=substr($csv,3);
  $f=fopen('php://memory','w+');
  try {
   fwrite($f,$csv);rewind($f);
   $cab=fgetcsv($f,0,$separador,'"','');
   if(!$cab||count($cab)>100)throw new DomainException('Cabecalho invalido.');
   $cab=array_map(static fn($v)=>trim((string)$v),$cab);
   $chaves=array_map(static fn($v)=>mb_strtolower($v,'UTF-8'),$cab);
   if(in_array('',$cab,true)||count(array_unique($chaves))!==count($cab))throw new DomainException('Cabecalhos vazios ou duplicados.');
   $linhas=[];$total=0;$invalidas=0;
   while(($r=fgetcsv($f,0,$separador,'"',''))!==false){
    if($r===[null])continue;
    ++$total;
    if(count($r)!==count($cab)){++$invalidas;continue;}
    if(count($linhas)<$limite)$linhas[]=$r;
   }
   return ['cabecalhos'=>$cab,'linhas'=>$linhas,'total'=>$total,'invalidas'=>$invalidas];
  }finally{fclose($f);}
 }
}
