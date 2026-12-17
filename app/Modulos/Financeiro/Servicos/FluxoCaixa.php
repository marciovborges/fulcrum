<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Financeiro\Servicos;
use PDO;
use DomainException;
final class FluxoCaixa {
 public static function consultar(PDO $c,int $u,int $o,string $inicio,string $fim):array {
  foreach([$inicio,$fim] as $d){$dt=\DateTimeImmutable::createFromFormat('!Y-m-d',$d);if(!$dt||$dt->format('Y-m-d')!==$d||$d<'1000-01-01')throw new DomainException('Data inválida.');}
  if($inicio>$fim)throw new DomainException('Período inválido.');
  [$db,$emp]=CadastrosBasicos::contexto($c,$u,$o,'financeiro.consultar');
  if(!$emp)throw new DomainException('Sem empresa autorizada.');
  $ids=array_map('intval',array_column($emp,'id'));$m=implode(',',array_fill(0,count($ids),'?'));
  $sql="SELECT b.data_baixa AS dia,t.natureza,SUM((CASE WHEN b.estorno_de IS NULL THEN 1 ELSE -1 END)*(b.principal+b.juros+b.multa-b.desconto)) AS valor FROM baixas_financeiras b JOIN parcelas_financeiras p ON p.empresa_id=b.empresa_id AND p.id=b.parcela_id JOIN titulos_financeiros t ON t.empresa_id=p.empresa_id AND t.id=p.titulo_id WHERE b.empresa_id IN ($m) AND b.data_baixa BETWEEN ? AND ? GROUP BY b.data_baixa,t.natureza ORDER BY dia,natureza";
  $s=$db->prepare($sql);$s->execute([...$ids,$inicio,$fim]);$real=$s->fetchAll(PDO::FETCH_ASSOC);
  $sql="SELECT p.vencimento AS dia,t.natureza,SUM(p.valor-COALESCE(b.liquidado,0)) AS valor FROM parcelas_financeiras p JOIN titulos_financeiros t ON t.empresa_id=p.empresa_id AND t.id=p.titulo_id LEFT JOIN (SELECT empresa_id,parcela_id,SUM(CASE WHEN estorno_de IS NULL THEN principal ELSE -principal END) liquidado FROM baixas_financeiras WHERE empresa_id IN ($m) GROUP BY empresa_id,parcela_id) b ON b.empresa_id=p.empresa_id AND b.parcela_id=p.id WHERE p.empresa_id IN ($m) AND t.cancelado=0 AND p.vencimento BETWEEN ? AND ? AND p.valor>COALESCE(b.liquidado,0) GROUP BY p.vencimento,t.natureza ORDER BY dia,natureza";
  $s=$db->prepare($sql);$s->execute([...$ids,...$ids,$inicio,$fim]);$prev=$s->fetchAll(PDO::FETCH_ASSOC);
  return ['realizado'=>$real,'projetado'=>$prev];
 }
}
