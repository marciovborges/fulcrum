<?php
declare(strict_types=1);
namespace Fulcrum\Nucleo;
use PDO;
final class LimiteLogin {
    public static function reservar(PDO $db,string $ip,string $email): bool {
        $janela=intdiv(time(),900);
        $chaves=[hash('sha256','ip:'.$ip)=>30,hash('sha256','email:'.mb_strtolower(trim($email)))=>10];
        ksort($chaves);
        $db->beginTransaction();
        try {
            foreach($chaves as $chave=>$limite){
                $s=$db->prepare('INSERT INTO limites_login(chave,janela,tentativas) VALUES(?,?,1) ON DUPLICATE KEY UPDATE tentativas=LEAST(tentativas+1,1000000)');
                $s->execute([$chave,$janela]);
                $s=$db->prepare('SELECT tentativas FROM limites_login WHERE chave=? AND janela=?');
                $s->execute([$chave,$janela]);
                if((int)$s->fetchColumn()>$limite){$db->rollBack();return false;}
            }
            $db->commit();
            return true;
        }catch(\Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    }
}
