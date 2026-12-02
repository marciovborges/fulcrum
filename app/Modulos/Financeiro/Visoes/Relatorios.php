<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Financeiro\Visoes;
final class Relatorios {
 private static function e($v):string{return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
 private static function centavos(string $v):int {
  if(!preg_match('/^([0-9]{1,16})(?:\.([0-9]{1,2}))?$/D',$v,$m))throw new \DomainException('Total monetário fora do limite.');
  return (int)$m[1]*100+(int)str_pad($m[2]??'',2,'0');
 }
 private static function somar(int $a,int $b):int {
  if($b>PHP_INT_MAX-$a)throw new \DomainException('Total monetário fora do limite.');
  return $a+$b;
 }
 private static function moeda(int $v):string{
  $abs=abs($v);$inteiro=(string)intdiv($abs,100);
  return 'R$ '.($v<0?'-':'').preg_replace('/\B(?=(\d{3})+(?!\d))/','.',$inteiro).','.str_pad((string)($abs%100),2,'0',STR_PAD_LEFT);
 }
 public static function renderizar(array $d,string $inicio,string $fim):string {
  $h='<div class="ui-cadastro"><div class="ui-acoes"><button type="button" class="ui-acao" data-ui-painel aria-controls="rel-filtros" aria-expanded="false">Filtrar</button><a class="ui-acao" href="/relatorios">Limpar filtros</a></div><section id="rel-filtros" class="ui-painel ui-filtros" data-ui-aberto="true"><form method="get" action="/relatorios"><label>Início<input type="date" name="inicio" value="'.self::e($inicio).'" required></label><label>Fim<input type="date" name="fim" value="'.self::e($fim).'" required></label><button>Consultar</button></form></section>';
  $h.='<p>Empresas: '.self::e(implode(', ',array_column($d['empresas'],'nome'))).'</p><p><a href="/relatorios?'.self::e(http_build_query(['inicio'=>$inicio,'fim'=>$fim,'formato'=>'csv'])).'">Exportar CSV</a></p>';
  $tot=['RECEITA'=>0,'DESPESA'=>0];$emp=[];foreach($d['empresas'] as $e)$emp[$e['id']]=['nome'=>$e['nome'],'RECEITA'=>0,'DESPESA'=>0];
  $h.='<div class="acoes-relatorios"><button type="button" id="imprimir-relatorio">Imprimir / salvar PDF</button><a href="/financeiro/extrato">Extrato financeiro</a> · <a href="/financeiro/fluxo">Fluxo de caixa</a> · <a href="/financeiro/disponibilidades">Disponibilidades</a></div><p>Período: '.self::e($inicio).' a '.self::e($fim).'</p>';
  $h.='<h3>Resultado por categoria e empresa</h3><div class="ui-listagem"><table><thead><tr><th>Empresa</th><th>Natureza</th><th>Categoria</th><th>Valor</th></tr></thead><tbody>';
  foreach($d['linhas'] as $l){$n=$l['natureza'];$valor=self::centavos((string)$l['valor']);$tot[$n]=self::somar($tot[$n],$valor);$emp[$l['empresa_id']][$n]=self::somar($emp[$l['empresa_id']][$n],$valor);$h.='<tr><td>'.self::e($l['empresa']).'</td><td>'.self::e($n).'</td><td>'.self::e($l['categoria']).'</td><td>'.self::moeda($valor).'</td></tr>';}
  $h.='</tbody></table></div><h3>Comparativo por empresa</h3><div class="ui-listagem"><table><thead><tr><th>Empresa</th><th>Receitas</th><th>Despesas</th><th>Resultado</th></tr></thead><tbody>';
  foreach($emp as $e)$h.='<tr><td>'.self::e($e['nome']).'</td><td>'.self::moeda($e['RECEITA']).'</td><td>'.self::moeda($e['DESPESA']).'</td><td>'.self::moeda($e['RECEITA']-$e['DESPESA']).'</td></tr>';
  return $h.'<tr><th>Total consolidado</th><td>'.self::moeda($tot['RECEITA']).'</td><td>'.self::moeda($tot['DESPESA']).'</td><td>'.self::moeda($tot['RECEITA']-$tot['DESPESA']).'</td></tr></tbody></table></div><p>Demonstrativo gerencial simplificado por competência dos títulos não cancelados. Não substitui DRE contábil; não elimina operações entre empresas nem inclui ajustes contábeis.</p></div>';
 }
 public static function csv(array $d):void {
  header('Content-Type: text/csv; charset=UTF-8');header('Content-Disposition: attachment; filename="resultado-competencia.csv"');
  $f=fopen('php://output','w');fwrite($f,"\xEF\xBB\xBF");fputcsv($f,['Empresa','Natureza','Categoria','Valor'],';','"','');
  foreach($d['linhas'] as $l){$campos=[];foreach(['empresa','natureza','categoria'] as $k){$v=(string)$l[$k];$campos[]=preg_match('/^[\s]*[=+\-@]|^[\t\r\n]/u',$v)?"'".$v:$v;}$campos[]=str_replace('.',',',(string)$l['valor']);fputcsv($f,$campos,';','"','');}fclose($f);
 }
}
