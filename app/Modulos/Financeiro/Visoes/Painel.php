<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Financeiro\Visoes;
final class Painel {
 private static function e($v):string{return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
 private static function moeda($v):string{return \Fulcrum\Nucleo\Formato::moeda($v);}
 public static function renderizar(array $d):string {
  if(!$d)return '<p>Selecione uma empresa com permissão de consulta financeira.</p>';
  $saldo=0;$faltam=0;foreach($d['saldos'] as $s){if($s['saldo']===null)$faltam++;else $saldo+=(float)$s['saldo'];}
  $a=$d['abertos'];$r=$d['real'];
  $cards=[['Disponibilidades conhecidas',$saldo,'/financeiro/disponibilidades'],['Recebimentos no mês',$r['RECEITA']??0,'/financeiro/fluxo'],['Pagamentos no mês',$r['DESPESA']??0,'/financeiro/fluxo'],['A receber em aberto',$a['RECEITA']['aberto']??0,'/financeiro?natureza=RECEITA'],['A pagar em aberto',$a['DESPESA']['aberto']??0,'/financeiro?natureza=DESPESA'],['Recebíveis vencidos',$a['RECEITA']['vencido']??0,'/financeiro?natureza=RECEITA'],['Obrigações vencidas',$a['DESPESA']['vencido']??0,'/financeiro?natureza=DESPESA']];
  $h='<p>Data de referência: '.self::e(\Fulcrum\Nucleo\Formato::data($d['data'])).' · '.self::e(implode(', ',array_column($d['empresas'],'nome'))).'</p>';
  if($faltam)$h.='<p role="status">Saldo parcial: '.$faltam.' conta(s) sem saldo inicial válido na data.</p>';
  $h.='<div class="grade indicadores indicadores-visao-geral">';foreach($cards as [$n,$v,$url])$h.='<a class="painel indicador" href="'.$url.'"><span>'.self::e($n).'</span><strong>'.self::moeda($v).'</strong></a>';
  $h.='</div><section class="painel"><h3>Alertas financeiros</h3><ul>';
  $alertas=0;
  foreach(['RECEITA'=>['Recebíveis vencidos','/financeiro?natureza=RECEITA'],'DESPESA'=>['Obrigações vencidas','/financeiro?natureza=DESPESA']] as $n=>[$rotulo,$url])if((float)($a[$n]['vencido']??0)>0){$alertas++;$h.='<li><a href="'.$url.'">'.self::e($rotulo).': '.self::moeda($a[$n]['vencido']).'</a></li>';}
  if($faltam){$alertas++;$h.='<li><a href="/financeiro/disponibilidades">'.$faltam.' conta(s) sem saldo inicial válido.</a></li>';}
  if(!$alertas)$h.='<li>Nenhum alerta financeiro nestes indicadores.</li>';
  $h.='</ul></section><h3>Indicadores gerenciais</h3><div class="grade indicadores indicadores-visao-geral">';
  $extras=[['Resultado de caixa no mês',(float)($r['RECEITA']??0)-(float)($r['DESPESA']??0)],['Recebimentos previstos até 30 dias',$d['previsao']['RECEITA']],['Pagamentos previstos até 30 dias',$d['previsao']['DESPESA']],['Resultado previsto até 30 dias',$d['previsao']['RECEITA']-$d['previsao']['DESPESA']]];
  foreach($extras as [$n,$valor])$h.='<div class="painel indicador"><span>'.self::e($n).'</span><strong>'.self::moeda($valor).'</strong></div>';
  $h.='</div><section class="painel"><h3>Evolução de caixa — últimos seis meses</h3><p>Recebimentos e pagamentos líquidos de estornos; mês atual até hoje.</p><table class="evolucao"><thead><tr><th>Mês</th><th>Recebimentos</th><th>Pagamentos</th><th>Resultado</th></tr></thead><tbody>';
  $max=1;foreach($d['meses'] as $m)$max=max($max,abs($m['RECEITA']),abs($m['DESPESA']));
  foreach($d['meses'] as $mes=>$m){$h.='<tr><th>'.self::e(substr($mes,5,2).'/'.substr($mes,0,4)).'</th>';foreach(['RECEITA','DESPESA'] as $n){$h.='<td>'.self::moeda($m[$n]).'<meter class="'.strtolower($n).'" min="0" max="'.self::e($max).'" value="'.self::e(abs($m[$n])).'" aria-label="Magnitude do valor"></meter></td>';}$h.='<td>'.self::moeda($m['RECEITA']-$m['DESPESA']).'</td></tr>';}
  $h.='</tbody></table><p>Barras representam magnitudes absolutas; os valores numéricos preservam o sinal. Projeção exclui parcelas vencidas antes de hoje e não representa saldo bancário futuro.</p></section>';
  return $h.'<p class="indicadores-nota">Recebimentos e pagamentos líquidos de estornos, do início do mês até hoje. Valores em aberto refletem o saldo atual das parcelas não canceladas.</p>';
 }
}
