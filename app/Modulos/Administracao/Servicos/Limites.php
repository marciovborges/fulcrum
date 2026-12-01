<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Administracao\Servicos;
use PDO;
use DomainException;
final class Limites {
 public static function bloquear(PDO $central,int $org):void {
  $q=$central->prepare('SELECT id FROM organizacoes WHERE id=? AND ativa=1 FOR UPDATE');$q->execute([$org]);if(!$q->fetchColumn())throw new DomainException('Organização indisponível.');
 }
 public static function verificar(PDO $central,PDO $db,int $org,string $tipo):void {
  if($tipo==='usuario'){
   $q=$central->prepare('SELECT 1 FROM assinaturas WHERE organizacao_id=? LIMIT 1');$q->execute([$org]);
   if(!$q->fetchColumn())return;
   \Fulcrum\Nucleo\LimitesUsuarios::reservar($central,$org);return;
  }
  if($tipo!=='empresa')throw new DomainException('Tipo de limite inválido.');
  $hoje=date('Y-m-d');
  $q=$central->prepare("SELECT p.limite_empresas,p.limite_usuarios,a.estado FROM assinaturas a JOIN planos p ON p.id=a.plano_id WHERE a.organizacao_id=? AND a.inicio<=? AND (a.fim IS NULL OR a.fim>=?) AND a.estado IN ('ATIVA','SUSPENSA') ORDER BY a.id DESC LIMIT 1");$q->execute([$org,$hoje,$hoje]);$p=$q->fetch(PDO::FETCH_ASSOC);
  if(!$p){$q=$central->prepare('SELECT 1 FROM assinaturas WHERE organizacao_id=? LIMIT 1');$q->execute([$org]);if($q->fetchColumn())throw new DomainException('Sem assinatura vigente.');return;}
  if($p['estado']!=='ATIVA')throw new DomainException('Assinatura suspensa.');
  $n=(int)$db->query('SELECT COUNT(*) FROM empresas WHERE ativa=1')->fetchColumn();$lim=(int)$p['limite_empresas'];
  if($n>=$lim)throw new DomainException('Limite contratado atingido.');
 }
}
