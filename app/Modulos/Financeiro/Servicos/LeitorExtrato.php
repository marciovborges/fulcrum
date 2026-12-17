<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Financeiro\Servicos;
use DomainException;
final class LeitorExtrato {
 private static function linha(string $data,string $valor,string $descricao,string $id):array {
  $dt=\DateTimeImmutable::createFromFormat('!Y-m-d',$data);
  if(!$dt||$dt->format('Y-m-d')!==$data)throw new DomainException('Data inválida no extrato.');
  $valor=trim($valor);$neg=str_starts_with($valor,'-');
  $v=Titulos::centavos($neg?substr($valor,1):$valor);
  if($v===0)throw new DomainException('Movimentação sem valor.');
  $descricao=trim($descricao);$id=trim($id);
  if($id===''||!mb_check_encoding($descricao,'UTF-8')||mb_strlen($descricao)>500)throw new DomainException('Identificador ou descrição inválida.');
  return ['data'=>$data,'valor'=>($neg?'-':'').Titulos::decimal($v),'descricao'=>$descricao,'identificador'=>hash('sha256',$id)];
 }
 public static function csv(string $conteudo,string $sep=';'):array {
  if(strlen($conteudo)>5000000||!in_array($sep,[';',',',"\t"],true))throw new DomainException('Arquivo ou separador inválido.');
  $f=fopen('php://temp','w+');fwrite($f,preg_replace('/^\xEF\xBB\xBF/','',$conteudo));rewind($f);
  try{
   $h=fgetcsv($f,0,$sep,'"','');
   if($h!==['data','valor','descricao','id'])throw new DomainException('Cabeçalho esperado: data, valor, descricao, id.');
   $ls=[];while(($l=fgetcsv($f,0,$sep,'"',''))!==false){if($l===[null])continue;if(count($l)!==4||count($ls)>=10000)throw new DomainException('Linha inválida ou limite excedido.');$ls[]=self::linha(...$l);}
   if(!$ls)throw new DomainException('Extrato vazio.');return $ls;
  }finally{fclose($f);}
 }
 public static function ofx(string $conteudo):array {
  if(strlen($conteudo)>5000000||!mb_check_encoding($conteudo,'UTF-8'))throw new DomainException('OFX deve estar em UTF-8 e ter até 5 MB.');
  if(preg_match_all('/<BANKACCTFROM>/i',$conteudo)!==1)throw new DomainException('OFX deve conter uma única conta bancária.');
  preg_match_all('/<STMTTRN>(.*?)<\/STMTTRN>/is',$conteudo,$m);
  if(!$m[1]||count($m[1])>10000)throw new DomainException('Extrato vazio ou limite excedido.');
  $ls=[];foreach($m[1] as $b){
   $tag=static function(string $t)use($b):string{preg_match('/<'.$t.'>\s*([^<\r\n]+)/i',$b,$a);return trim($a[1]??'');};
   $d=$tag('DTPOSTED');if(!preg_match('/^\d{8}/',$d))throw new DomainException('Data OFX inválida.');
   $ls[]=self::linha(substr($d,0,4).'-'.substr($d,4,2).'-'.substr($d,6,2),$tag('TRNAMT'),$tag('MEMO')?:$tag('NAME'),$tag('FITID'));
  }return $ls;
 }
}
