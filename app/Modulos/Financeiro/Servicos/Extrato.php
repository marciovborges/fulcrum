<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Financeiro\Servicos;
use PDO;
use DomainException;
final class Extrato {
 public static function consultar(PDO $c,int $u,int $o,string $inicio,string $fim,int $empresa,int $conta,int $pagina):array {
  foreach([$inicio,$fim] as $d){$dt=\DateTimeImmutable::createFromFormat('!Y-m-d',$d);if(!$dt||$dt->format('Y-m-d')!==$d||$d<'1000-01-01')throw new DomainException('Data inválida.');}
  if($inicio>$fim||$pagina<1||$pagina>100000||$empresa<0||$conta<0)throw new DomainException('Filtro inválido.');
  [$db,$emp]=CadastrosBasicos::contexto($c,$u,$o,'financeiro.consultar');
  $ids=array_map('intval',array_column($emp,'id'));if(!$ids||($empresa&&!in_array($empresa,$ids,true)))throw new DomainException('Empresa não autorizada.');
  if($empresa)$ids=[$empresa];$m=implode(',',array_fill(0,count($ids),'?'));
  $s=$db->prepare("SELECT id,empresa_id,nome FROM contas_financeiras WHERE empresa_id IN ($m) ORDER BY empresa_id,nome");$s->execute($ids);$contas=$s->fetchAll(PDO::FETCH_ASSOC);
  if($conta&&!in_array($conta,array_map('intval',array_column($contas,'id')),true))throw new DomainException('Conta não autorizada.');
  $base="SELECT b.id,b.empresa_id,b.conta_id,b.data_baixa dia,t.descricao,CASE WHEN b.estorno_de IS NULL THEN 'Baixa' ELSE 'Estorno de baixa' END operacao,(CASE WHEN t.natureza='RECEITA' THEN 1 ELSE -1 END)*(CASE WHEN b.estorno_de IS NULL THEN 1 ELSE -1 END)*(b.principal+b.juros+b.multa-b.desconto) valor,1 ordem FROM baixas_financeiras b JOIN parcelas_financeiras p ON p.empresa_id=b.empresa_id AND p.id=b.parcela_id JOIN titulos_financeiros t ON t.empresa_id=p.empresa_id AND t.id=p.titulo_id WHERE b.empresa_id IN ($m) AND b.data_baixa BETWEEN ? AND ?";
  foreach(['origem','destino'] as $lado){$sinal=$lado==='origem'?'-':'';$ordem=$lado==='origem'?2:3;$base.=" UNION ALL SELECT x.id,x.empresa_id,x.conta_{$lado}_id,x.data_movimento,'Transferência interna',CASE WHEN x.estorno_de IS NULL THEN 'Transferência' ELSE 'Estorno de transferência' END,{$sinal}x.valor,$ordem FROM transferencias_financeiras x WHERE x.empresa_id IN ($m) AND x.data_movimento BETWEEN ? AND ?";}
  $args=[...$ids,$inicio,$fim,...$ids,$inicio,$fim,...$ids,$inicio,$fim];
  $sql="SELECT z.*,a.nome conta FROM ($base) z JOIN contas_financeiras a ON a.empresa_id=z.empresa_id AND a.id=z.conta_id";
  if($conta){$sql.=' WHERE z.conta_id=?';$args[]=$conta;}
  $offset=($pagina-1)*50;$sql.=" ORDER BY z.dia,z.ordem,z.id LIMIT 51 OFFSET $offset";
  $s=$db->prepare($sql);$s->execute($args);$linhas=$s->fetchAll(PDO::FETCH_ASSOC);
  return ['empresas'=>$emp,'contas'=>$contas,'linhas'=>array_slice($linhas,0,50),'mais'=>count($linhas)>50];
 }
}
