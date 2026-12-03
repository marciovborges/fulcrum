<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Financeiro\Servicos;
use PDO;
use DomainException;
final class Relatorios {
 public static function competencia(PDO $c,int $u,int $o,string $inicio,string $fim,?int $empresa=null):array {
  foreach([$inicio,$fim] as $d){$dt=\DateTimeImmutable::createFromFormat('!Y-m-d',$d);if(!$dt||$dt->format('Y-m-d')!==$d||$d<'1000-01-01')throw new DomainException('Data inválida.');}
  if($inicio>$fim)throw new DomainException('Período inválido.');
  [$db,$emp]=CadastrosBasicos::contexto($c,$u,$o,'financeiro.consultar');
  if(!$emp)throw new DomainException('Nenhuma empresa autorizada.');
  $autorizadas=$emp;$ids=array_map('intval',array_column($emp,'id'));
  if($empresa!==null){if(!in_array($empresa,$ids,true))throw new DomainException('Empresa não autorizada.');$ids=[$empresa];$emp=array_values(array_filter($emp,static fn($e)=>(int)$e['id']===$empresa));}$m=implode(',',array_fill(0,count($ids),'?'));
  $sql="SELECT t.empresa_id,e.nome empresa,t.natureza,c.nome categoria,SUM(t.valor) valor FROM titulos_financeiros t JOIN empresas e ON e.id=t.empresa_id JOIN categorias_financeiras c ON c.empresa_id=t.empresa_id AND c.id=t.categoria_id WHERE t.empresa_id IN ($m) AND t.cancelado=0 AND t.data_competencia BETWEEN ? AND ? GROUP BY t.empresa_id,e.nome,t.natureza,c.id,c.nome ORDER BY e.nome,t.natureza,c.nome";
  $s=$db->prepare($sql);$s->execute([...$ids,$inicio,$fim]);return ['empresas'=>$emp,'empresas_autorizadas'=>$autorizadas,'empresa_filtro'=>$empresa,'linhas'=>$s->fetchAll(PDO::FETCH_ASSOC)];
 }
}
