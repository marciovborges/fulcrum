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
  // Em operações transacionais, serializa a leitura do contrato com a organização.
  if($central->inTransaction())self::bloquear($central,$org);
  if($tipo==='usuario'){
   $q=$central->prepare('SELECT 1 FROM assinaturas WHERE organizacao_id=? LIMIT 1');$q->execute([$org]);
   if(!$q->fetchColumn()&&\Fulcrum\Nucleo\Ambiente::obter('PROVENTUS_HABILITADO','false')!=='true')return;
   \Fulcrum\Nucleo\LimitesUsuarios::reservar($central,$org);return;
  }
  if($tipo!=='empresa')throw new DomainException('Tipo de limite inválido.');
  $q=$central->prepare("SELECT p.limite_empresas FROM assinaturas a JOIN planos p ON p.id=a.plano_id JOIN organizacoes o ON o.id=a.organizacao_id WHERE a.organizacao_id=? AND a.inicio<=CURRENT_DATE AND (a.fim IS NULL OR a.fim>=CURRENT_DATE) AND a.estado='ATIVA' AND p.ativo=1 AND o.ativa=1".($central->inTransaction()?' FOR UPDATE':''));$q->execute([$org]);$planos=$q->fetchAll(PDO::FETCH_ASSOC);
  if(count($planos)!==1){
   $q=$central->prepare('SELECT 1 FROM assinaturas WHERE organizacao_id=? LIMIT 1');$q->execute([$org]);
   if(!$q->fetchColumn()&&\Fulcrum\Nucleo\Ambiente::obter('PROVENTUS_HABILITADO','false')!=='true')return;
   throw new DomainException('Assinatura ativa única necessária.');
  }
  $p=$planos[0];
  $n=(int)$db->query('SELECT COUNT(*) FROM empresas WHERE ativa=1')->fetchColumn();$lim=(int)$p['limite_empresas'];
  if($n>=$lim)throw new DomainException('Limite contratado atingido.');
 }
}
