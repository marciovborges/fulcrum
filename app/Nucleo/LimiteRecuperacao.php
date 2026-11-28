<?php
declare(strict_types=1);
namespace Fulcrum\Nucleo;
use PDO;
final class LimiteRecuperacao {
 public static function reservar(PDO $db,string $ip):bool {
  $chave=hash('sha256',$ip);$janela=intdiv(time(),900);
  $db->beginTransaction();
  try{
   $db->prepare('INSERT INTO limites_recuperacao(chave,janela,tentativas) VALUES(?,?,1) ON DUPLICATE KEY UPDATE tentativas=tentativas+1')->execute([$chave,$janela]);
   $q=$db->prepare('SELECT tentativas FROM limites_recuperacao WHERE chave=? AND janela=?');$q->execute([$chave,$janela]);$ok=(int)$q->fetchColumn()<=10;
   if($ok)$db->commit();else $db->rollBack();return $ok;
  }catch(\Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
 }
}
