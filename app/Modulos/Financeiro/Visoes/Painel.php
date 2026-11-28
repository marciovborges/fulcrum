<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Financeiro\Visoes;
final class Painel {
 private static function e($v):string{return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
 private static function moeda($v):string{return 'R$ '.number_format((float)$v,2,',','.');}
 public static function renderizar(array $d):string {
  if(!$d)return '<p>Selecione uma empresa com permissão de consulta financeira.</p>';
  $saldo=0;$faltam=0;foreach($d['saldos'] as $s){if($s['saldo']===null)$faltam++;else $saldo+=(float)$s['saldo'];}
  $a=$d['abertos'];$r=$d['real'];
  $cards=[['Disponibilidades conhecidas',$saldo,'/financeiro/disponibilidades'],['Recebimentos no mês',$r['RECEITA']??0,'/financeiro/fluxo'],['Pagamentos no mês',$r['DESPESA']??0,'/financeiro/fluxo'],['A receber em aberto',$a['RECEITA']['aberto']??0,'/financeiro?natureza=RECEITA'],['A pagar em aberto',$a['DESPESA']['aberto']??0,'/financeiro?natureza=DESPESA'],['Recebíveis vencidos',$a['RECEITA']['vencido']??0,'/financeiro?natureza=RECEITA'],['Obrigações vencidas',$a['DESPESA']['vencido']??0,'/financeiro?natureza=DESPESA']];
  $h='<h2>Dashboard financeiro</h2><p>Data de referência: '.self::e($d['data']).' · '.self::e(implode(', ',array_column($d['empresas'],'nome'))).'</p>';
  if($faltam)$h.='<p role="status">Saldo parcial: '.$faltam.' conta(s) sem saldo inicial válido na data.</p>';
  $h.='<div class="grade indicadores">';foreach($cards as [$n,$v,$url])$h.='<a class="painel indicador" href="'.$url.'"><span>'.self::e($n).'</span><strong>'.self::moeda($v).'</strong></a>';
  return $h.'</div><p>Recebimentos e pagamentos líquidos de estornos, do início do mês até hoje. Valores em aberto refletem o saldo atual das parcelas não canceladas.</p>';
 }
}
