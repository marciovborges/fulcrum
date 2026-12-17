<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Financeiro\Servicos;
use PDO;
use DomainException;
final class FechamentoContabil {
 public static function consultar(PDO $central,int $u,int $org,int $empresa,string $mes):array {
  if(!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/D',$mes)||$mes<'1000-01'||$mes>'9998-12')throw new DomainException('Competência inválida.');
  [$db,$emp]=CadastrosBasicos::contexto($central,$u,$org,'financeiro.consultar');
  if(!in_array($empresa,array_map('intval',array_column($emp,'id')),true))throw new DomainException('Empresa não autorizada.');
  $inicio=$mes.'-01';$fim=(new \DateTimeImmutable($inicio))->modify('+1 month')->format('Y-m-d');
  $s=$db->prepare("SELECT t.id,t.descricao,t.documento,t.data_competencia,t.data_emissao,t.valor,p.nome pessoa,
  (SELECT COUNT(*) FROM financeiro_documentos d WHERE d.empresa_id=t.empresa_id AND d.titulo_id=t.id AND d.arquivado_em IS NULL) anexos,
  (SELECT COUNT(*) FROM financeiro_documentos d WHERE d.empresa_id=t.empresa_id AND d.titulo_id=t.id AND d.arquivado_em IS NULL AND d.tipo='NOTA_FISCAL') fiscais,
  (SELECT COUNT(*) FROM baixas_financeiras b JOIN parcelas_financeiras x ON x.empresa_id=b.empresa_id AND x.id=b.parcela_id WHERE x.empresa_id=t.empresa_id AND x.titulo_id=t.id AND b.estorno_de IS NULL AND NOT EXISTS(SELECT 1 FROM baixas_financeiras z WHERE z.empresa_id=b.empresa_id AND z.estorno_de=b.id) AND NOT EXISTS(SELECT 1 FROM financeiro_documentos d WHERE d.empresa_id=t.empresa_id AND d.titulo_id=t.id AND d.baixa_id=b.id AND d.tipo='COMPROVANTE' AND d.arquivado_em IS NULL)) baixas_sem_comprovante
  FROM titulos_financeiros t JOIN pessoas p ON p.empresa_id=t.empresa_id AND p.id=t.pessoa_id WHERE t.empresa_id=? AND t.natureza='DESPESA' AND t.cancelado=0 AND t.data_competencia>=? AND t.data_competencia<? ORDER BY t.data_competencia,t.id LIMIT 10001");
  $s->execute([$empresa,$inicio,$fim]);$linhas=$s->fetchAll(PDO::FETCH_ASSOC);
  if(count($linhas)>10000)throw new DomainException('Volume superior ao limite de 10 mil títulos.');
  $total=0;$sem=0;$fiscal=0;$baixas=0;
  foreach($linhas as $l){$total+=Titulos::centavos((string)$l['valor']);$sem+=(int)$l['anexos']===0?1:0;$fiscal+=(int)$l['fiscais']===0?1:0;$baixas+=(int)$l['baixas_sem_comprovante'];}
  return ['linhas'=>$linhas,'total'=>Titulos::decimal($total),'sem'=>$sem,'fiscal'=>$fiscal,'baixas'=>$baixas];
 }
 public static function csvCampo(string $v):string {
  return preg_match('/^[\s\x00-\x1f]*[=+\-@]/u',$v)?"'".$v:$v;
 }
 public static function escreverCsv($f,array $d):void {
  fwrite($f,"\xEF\xBB\xBF");
 fputcsv($f,['ID','Competência','Emissão','Fornecedor','Descrição','Documento','Valor','Anexos','Notas fiscais','Baixas sem comprovante'],';','"','');
 foreach($d['linhas'] as $l)fputcsv($f,[$l['id'],$l['data_competencia'],$l['data_emissao'],self::csvCampo($l['pessoa']),self::csvCampo($l['descricao']),self::csvCampo((string)$l['documento']),str_replace('.',',',$l['valor']),$l['anexos'],$l['fiscais'],$l['baixas_sem_comprovante']],';','"','');
 }
}
