<?php
declare(strict_types=1);
namespace Fulcrum\Nucleo;
use PDO;
use DomainException;
final class IdentidadeBanco {
 public static function validar(PDO $db,int $organizacao):void {
  try{$linhas=$db->query('SELECT organizacao_id FROM identidade_organizacao LIMIT 2')->fetchAll(PDO::FETCH_COLUMN);}
  catch(\Throwable $e){throw new DomainException('Identidade do banco operacional indisponível.');}
  if(count($linhas)!==1||(string)$linhas[0] !== (string)$organizacao)throw new DomainException('Identidade do banco operacional incompatível.');
 }
}
