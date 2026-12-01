<?php
declare(strict_types=1);
namespace Fulcrum\Nucleo;

final class MigracoesHomologacao {
 public static function validarDestino(string $ambiente,string $hostCentral,string $central,string $hostOperacional,string $operacional,int $id):void {
  if($ambiente!=='homologacao'||$id!==1||$hostCentral!=='localhost'||$hostOperacional!=='localhost'
   ||!preg_match('/^([a-zA-Z0-9]+)_fulcrum_core_t$/D',$central,$m)
   ||$operacional!==$m[1].'_fulcrum_cli_t')throw new \DomainException('Destino de homologacao invalido.');
 }
 public static function pendentes(array $resultado):array {
  if(($resultado['controle']??false)!==true)throw new \DomainException('Controle ausente.');
  $linhas=$resultado['linhas']??[];
  if(count($linhas)!==36)throw new \DomainException('Inventario inesperado.');
  $pendentes=[];$lacuna=false;$n=0;
  foreach($linhas as $l){
   $n++;
   $f=$l['arquivo']??'';$estado=$l['estado']??'';
   if(!preg_match('/^[0-9]{3}_[a-z0-9_]+\.sql$/D',$f)||(int)substr($f,0,3)!==$n)throw new \DomainException('Sequencia invalida.');
   if($estado==='REGISTRADA'&&!$lacuna)continue;
   if($estado!=='NAO_REGISTRADA'||$n<17)throw new \DomainException('Historico inconsistente.');
   $lacuna=true;$pendentes[]=$f;
  }
  return $pendentes;
 }
}
