<?php
declare(strict_types=1);
namespace Fulcrum\Nucleo;
use PDO;
final class Migracoes {
 public static function inventario(string $tipo):array {
  if(!in_array($tipo,['central','organizacao'],true))throw new \InvalidArgumentException('Tipo inválido.');
  $dir=dirname(__DIR__,2).'/database/migrations/'.$tipo;
  if(!is_dir($dir))throw new \RuntimeException('Diretório indisponível.');
  $arquivos=glob($dir.'/*.sql');if(!$arquivos)throw new \RuntimeException('Migrações indisponíveis.');
  sort($arquivos,SORT_STRING);$out=[];
  foreach($arquivos as $f){$nome=basename($f);if(!preg_match('/^[0-9]{3}_[a-z0-9_]+\.sql$/D',$nome))throw new \RuntimeException('Nome inválido.');
   $hash=hash_file('sha256',$f);if($hash===false)throw new \RuntimeException('Arquivo indisponível.');$out[$nome]=$hash;}
  return $out;
 }
 public static function consultar(PDO $db,string $tipo):array {
  $local=self::inventario($tipo);
  $q=$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='migracoes_aplicadas'");
  if(!(int)$q->fetchColumn())return ['controle'=>false,'linhas'=>array_map(static fn($f)=>['arquivo'=>$f,'estado'=>'NAO_VERIFICADA'],array_keys($local))];
  $registradas=$db->query('SELECT arquivo,checksum FROM migracoes_aplicadas')->fetchAll(PDO::FETCH_KEY_PAIR);
  $linhas=[];
  foreach($local as $f=>$hash)$linhas[]=['arquivo'=>$f,'estado'=>!isset($registradas[$f])?'NAO_REGISTRADA':(hash_equals($hash,$registradas[$f])?'REGISTRADA':'DIVERGENTE')];
  foreach(array_diff_key($registradas,$local) as $f=>$hash)$linhas[]=['arquivo'=>$f,'estado'=>'ARQUIVO_AUSENTE'];
  return ['controle'=>true,'linhas'=>$linhas];
 }
 public static function registrar(PDO $db,string $tipo,string $arquivo):void {
  $local=self::inventario($tipo);
  if(!isset($local[$arquivo]))throw new \DomainException('Migração desconhecida.');
  $db->prepare('INSERT INTO migracoes_aplicadas(arquivo,checksum) VALUES(?,?)')->execute([$arquivo,$local[$arquivo]]);
 }
}
