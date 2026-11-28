<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Financeiro\Servicos;
use PDO;
final class Painel {
 public static function consultar(PDO $c,int $u,int $o):array {
  [$db,$emp]=CadastrosBasicos::contexto($c,$u,$o,'financeiro.consultar');
  if(!$emp)return [];
  $ids=array_map('intval',array_column($emp,'id'));$m=implode(',',array_fill(0,count($ids),'?'));
  $hoje=date('Y-m-d');$inicio=date('Y-m-01');
  $sql="SELECT t.natureza, SUM(GREATEST(p.valor-COALESCE(b.liquidado,0),0)) aberto,SUM(CASE WHEN p.vencimento<? THEN GREATEST(p.valor-COALESCE(b.liquidado,0),0) ELSE 0 END) vencido FROM parcelas_financeiras p JOIN titulos_financeiros t ON t.empresa_id=p.empresa_id AND t.id=p.titulo_id LEFT JOIN (SELECT empresa_id,parcela_id,SUM(CASE WHEN estorno_de IS NULL THEN principal ELSE -principal END) liquidado FROM baixas_financeiras WHERE empresa_id IN ($m) GROUP BY empresa_id,parcela_id) b ON b.empresa_id=p.empresa_id AND b.parcela_id=p.id WHERE p.empresa_id IN ($m) AND t.cancelado=0 GROUP BY t.natureza";
  $s=$db->prepare($sql);$s->execute([$hoje,...$ids,...$ids]);$abertos=$s->fetchAll(PDO::FETCH_UNIQUE|PDO::FETCH_ASSOC);
  $sql="SELECT t.natureza,SUM((CASE WHEN b.estorno_de IS NULL THEN 1 ELSE -1 END)*(b.principal+b.juros+b.multa-b.desconto)) valor FROM baixas_financeiras b JOIN parcelas_financeiras p ON p.empresa_id=b.empresa_id AND p.id=b.parcela_id JOIN titulos_financeiros t ON t.empresa_id=p.empresa_id AND t.id=p.titulo_id WHERE b.empresa_id IN ($m) AND b.data_baixa BETWEEN ? AND ? GROUP BY t.natureza";
  $s=$db->prepare($sql);$s->execute([...$ids,$inicio,$hoje]);$real=$s->fetchAll(PDO::FETCH_KEY_PAIR);
  $primeiro=(new \DateTimeImmutable($inicio))->modify('-5 months')->format('Y-m-d');
  $ultimo=(new \DateTimeImmutable($hoje))->modify('+30 days')->format('Y-m-d');
  $fluxo=FluxoCaixa::consultar($c,$u,$o,$primeiro,$ultimo);
  $meses=[];for($i=5;$i>=0;$i--){$mes=(new \DateTimeImmutable($inicio))->modify("-$i months")->format('Y-m');$meses[$mes]=['RECEITA'=>0,'DESPESA'=>0];}
  foreach($fluxo['realizado'] as $linha){$mes=substr($linha['dia'],0,7);if(isset($meses[$mes])&&$linha['dia']<=$hoje)$meses[$mes][$linha['natureza']]+=(float)$linha['valor'];}
  $previsao=['RECEITA'=>0,'DESPESA'=>0];foreach($fluxo['projetado'] as $linha){if($linha['dia']>=$hoje)$previsao[$linha['natureza']]+=(float)$linha['valor'];}
  return ['meses'=>$meses,'previsao'=>$previsao,'empresas'=>$emp,'data'=>$hoje,'abertos'=>$abertos,'real'=>$real,'saldos'=>Disponibilidades::saldos($c,$u,$o,$hoje)];
 }
}
