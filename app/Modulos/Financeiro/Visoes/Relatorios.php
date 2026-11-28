<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Financeiro\Visoes;
final class Relatorios {
 private static function e($v):string{return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
 private static function moeda($v):string{return 'R$ '.number_format((float)$v,2,',','.');}
 public static function renderizar(array $d,string $inicio,string $fim):string {
  $h='<form method="get" action="/relatorios"><label>Início<input type="date" name="inicio" value="'.self::e($inicio).'" required></label><label>Fim<input type="date" name="fim" value="'.self::e($fim).'" required></label><button>Consultar</button></form>';
  $h.='<p>Empresas: '.self::e(implode(', ',array_column($d['empresas'],'nome'))).'</p><p><a href="/relatorios?'.self::e(http_build_query(['inicio'=>$inicio,'fim'=>$fim,'formato'=>'csv'])).'">Exportar CSV</a></p>';
  $tot=['RECEITA'=>0,'DESPESA'=>0];$emp=[];foreach($d['empresas'] as $e)$emp[$e['id']]=['nome'=>$e['nome'],'RECEITA'=>0,'DESPESA'=>0];
  $h.='<div class="acoes-relatorios"><button type="button" id="imprimir-relatorio">Imprimir / salvar PDF</button><a href="/financeiro/extrato">Extrato financeiro</a> · <a href="/financeiro/fluxo">Fluxo de caixa</a> · <a href="/financeiro/disponibilidades">Disponibilidades</a></div><p>Período: '.self::e($inicio).' a '.self::e($fim).'</p>';
  $h.='<h3>Resultado por categoria e empresa</h3><table><thead><tr><th>Empresa</th><th>Natureza</th><th>Categoria</th><th>Valor</th></tr></thead><tbody>';
  foreach($d['linhas'] as $l){$n=$l['natureza'];$tot[$n]+=(float)$l['valor'];$emp[$l['empresa_id']][$n]+=(float)$l['valor'];$h.='<tr><td>'.self::e($l['empresa']).'</td><td>'.self::e($n).'</td><td>'.self::e($l['categoria']).'</td><td>'.self::moeda($l['valor']).'</td></tr>';}
  $h.='</tbody></table><h3>Comparativo por empresa</h3><table><thead><tr><th>Empresa</th><th>Receitas</th><th>Despesas</th><th>Resultado</th></tr></thead><tbody>';
  foreach($emp as $e)$h.='<tr><td>'.self::e($e['nome']).'</td><td>'.self::moeda($e['RECEITA']).'</td><td>'.self::moeda($e['DESPESA']).'</td><td>'.self::moeda($e['RECEITA']-$e['DESPESA']).'</td></tr>';
  return $h.'<tr><th>Total consolidado</th><td>'.self::moeda($tot['RECEITA']).'</td><td>'.self::moeda($tot['DESPESA']).'</td><td>'.self::moeda($tot['RECEITA']-$tot['DESPESA']).'</td></tr></tbody></table><p>Demonstrativo gerencial simplificado por competência dos títulos não cancelados. Não substitui DRE contábil; não elimina operações entre empresas nem inclui ajustes contábeis.</p>';
 }
 public static function csv(array $d):void {
  header('Content-Type: text/csv; charset=UTF-8');header('Content-Disposition: attachment; filename="resultado-competencia.csv"');
  $f=fopen('php://output','w');fwrite($f,"\xEF\xBB\xBF");fputcsv($f,['Empresa','Natureza','Categoria','Valor'],';','"','');
  foreach($d['linhas'] as $l){$campos=[];foreach(['empresa','natureza','categoria'] as $k){$v=(string)$l[$k];$campos[]=preg_match('/^[\s]*[=+\-@]|^[\t\r\n]/u',$v)?"'".$v:$v;}$campos[]=str_replace('.',',',(string)$l['valor']);fputcsv($f,$campos,';','"','');}fclose($f);
 }
}
