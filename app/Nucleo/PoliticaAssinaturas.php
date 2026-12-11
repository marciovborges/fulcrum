<?php
declare(strict_types=1);
namespace Fulcrum\Nucleo;
final class PoliticaAssinaturas {
 public static function condicao():string {
  $ativa="(SELECT COUNT(*) FROM assinaturas av JOIN planos p ON p.id=av.plano_id WHERE av.organizacao_id=o.id AND av.estado='ATIVA' AND av.inicio<=CURRENT_DATE AND (av.fim IS NULL OR av.fim>=CURRENT_DATE) AND p.ativo=1)=1";
  if(Ambiente::obter('PROVENTUS_HABILITADO','false')==='true')return '('.$ativa.')';
  return "(NOT EXISTS (SELECT 1 FROM assinaturas ax WHERE ax.organizacao_id=o.id) OR ".$ativa.")";
 }
}
