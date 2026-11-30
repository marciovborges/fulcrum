<?php
declare(strict_types=1);
namespace Fulcrum\Nucleo;
use PDO;
use DomainException;
final class LimitesUsuarios {
 public static function consultar(PDO $db,int $org):array {
  $s=$db->prepare("SELECT p.limite_usuarios,p.nome FROM assinaturas a JOIN planos p ON p.id=a.plano_id JOIN organizacoes o ON o.id=a.organizacao_id WHERE a.organizacao_id=? AND a.estado='ATIVA' AND a.inicio<=CURRENT_DATE AND (a.fim IS NULL OR a.fim>=CURRENT_DATE) AND p.ativo=1 AND o.ativa=1");
  $s->execute([$org]);$planos=$s->fetchAll(PDO::FETCH_ASSOC);
  if(count($planos)!==1)throw new DomainException('Assinatura ativa única necessária.');
  $s=$db->prepare('SELECT COUNT(*) FROM usuarios_organizacoes v JOIN usuarios u ON u.id=v.usuario_id WHERE v.organizacao_id=? AND v.ativo=1 AND u.ativo=1');
  $s->execute([$org]);$usados=(int)$s->fetchColumn();$limite=(int)$planos[0]['limite_usuarios'];
  return ['plano'=>$planos[0]['nome'],'limite'=>$limite,'utilizados'=>$usados,'disponiveis'=>max(0,$limite-$usados)];
 }
 // Chamador deve manter a mesma transação até concluir o vínculo.
 public static function reservar(PDO $db,int $org):array {
  if(!$db->inTransaction())throw new DomainException('Transação necessária.');
  $s=$db->prepare('SELECT id FROM organizacoes WHERE id=? AND ativa=1 FOR UPDATE');$s->execute([$org]);
  if(!$s->fetchColumn())throw new DomainException('Organização indisponível.');
  $dados=self::consultar($db,$org);
  if($dados['disponiveis']<1)throw new DomainException('Limite de usuários atingido.');
  return $dados;
 }
}
