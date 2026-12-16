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
  return ($v<0?'-':'').'R$ '.preg_replace('/\B(?=(\d{3})+(?!\d))/','.',$inteiro).','.str_pad((string)($abs%100),2,'0',STR_PAD_LEFT);
 }
 public static function renderizar(array $d,string $inicio,string $fim):string {
  $tot=['RECEITA'=>0,'DESPESA'=>0];$emp=[];$detalhes='';$grupos=[];$categorias=array_column($d['categorias']??[],null,'id');
  foreach($d['empresas'] as $e)$emp[$e['id']]=['nome'=>$e['nome'],'RECEITA'=>0,'DESPESA'=>0];
  foreach($d['linhas'] as $l){$n=$l['natureza'];$valor=self::centavos((string)$l['valor']);$tot[$n]=self::somar($tot[$n],$valor);$emp[$l['empresa_id']][$n]=self::somar($emp[$l['empresa_id']][$n],$valor);foreach($l['ancestrais']??[] as $pai)$grupos[$pai]=self::somar($grupos[$pai]??0,$valor);$detalhes.='<tr><td>'.self::e($l['empresa']).'</td><td>'.self::e($n).'</td><td>'.self::e($l['categoria']).'</td><td>'.self::moeda($valor).'</td></tr>';}
  $h='<div class="ui-cadastro ui-relatorio"><div class="ui-acoes acoes-relatorios"><button type="button" class="ui-acao" data-ui-painel aria-controls="rel-filtros" aria-expanded="false">Filtrar</button><a class="ui-acao" href="/relatorios">Limpar filtros</a><a class="ui-acao" href="/relatorios?'.self::e(http_build_query(['inicio'=>$inicio,'fim'=>$fim,'formato'=>'csv','empresa'=>$d['empresa_filtro']??null,'categoria'=>$d['categoria_filtro']??null])).'">Exportar CSV</a><button type="button" class="ui-acao" id="imprimir-relatorio">Imprimir / salvar PDF</button></div><section id="rel-filtros" class="ui-painel ui-filtros"><form method="get" action="/relatorios"><label>Início<input type="date" name="inicio" value="'.self::e($inicio).'" required></label><label>Fim<input type="date" name="fim" value="'.self::e($fim).'" required></label>';
  $opcoes=$d['empresas_autorizadas']??$d['empresas'];if(count($opcoes)>1){$h.='<label>Empresa<select name="empresa"><option value="">Todas</option>';foreach($opcoes as $e)$h.='<option value="'.(int)$e['id'].'"'.((int)$e['id']===($d['empresa_filtro']??null)?' selected':'').'>'.self::e($e['nome']).'</option>';$h.='</select></label>';}
  if($categorias){
   $nomes=array_column($d['empresas'],'nome','id');
   $h.='<label>Categoria / subcategoria<select name="categoria"><option value="">Todas</option>';
   foreach($categorias as $c)$h.='<option value="'.(int)$c['id'].'"'.((int)$c['id']===($d['categoria_filtro']??null)?' selected':'').'>'.self::e($nomes[$c['empresa_id']].' — '.$c['natureza'].' — '.$c['caminho']).'</option>';
   $h.='</select></label>';
  }
  $h.='<button>Consultar</button></form></section>';
  $h.='<p>Período: '.self::e($inicio).' a '.self::e($fim).' · Empresas: '.self::e(implode(', ',array_column($d['empresas'],'nome'))).'</p>';
  $h.='<div class="relatorio-indicadores">';
  foreach(['Receitas'=>$tot['RECEITA'],'Despesas'=>$tot['DESPESA'],'Resultado líquido'=>$tot['RECEITA']-$tot['DESPESA']] as $rotulo=>$valor)$h.='<section class="painel relatorio-indicador"><h3>'.$rotulo.'</h3><strong>'.self::moeda($valor).'</strong></section>';
  $h.='</div><h3>Comparativo por empresa</h3><div class="ui-listagem"><table><thead><tr><th>Empresa</th><th>Receitas</th><th>Despesas</th><th>Resultado</th></tr></thead><tbody>';
  foreach($emp as $e)$h.='<tr><td>'.self::e($e['nome']).'</td><td>'.self::moeda($e['RECEITA']).'</td><td>'.self::moeda($e['DESPESA']).'</td><td>'.self::moeda($e['RECEITA']-$e['DESPESA']).'</td></tr>';
  $h.='<tr><th>Total consolidado</th><td>'.self::moeda($tot['RECEITA']).'</td><td>'.self::moeda($tot['DESPESA']).'</td><td>'.self::moeda($tot['RECEITA']-$tot['DESPESA']).'</td></tr></tbody></table></div>';
  if($grupos){
   $h.='<h3>Subtotais por categoria sintética</h3><p>Os subtotais podem conter outros subtotais; não são somados novamente ao resultado.</p><div class="ui-listagem"><table><thead><tr><th>Empresa</th><th>Natureza</th><th>Categoria sintética</th><th>Subtotal filtrado</th></tr></thead><tbody>';
   foreach($categorias as $c)if(isset($grupos[$c['id']]))$h.='<tr><td>'.self::e($emp[$c['empresa_id']]['nome']).'</td><td>'.self::e($c['natureza']).'</td><td>'.self::e($c['caminho']).'</td><td>'.self::moeda($grupos[$c['id']]).'</td></tr>';
   $h.='</tbody></table></div>';
  }
  $h.='<h3>Resultado por categoria e empresa</h3><div class="ui-listagem"><table><thead><tr><th>Empresa</th><th>Natureza</th><th>Categoria</th><th>Valor</th></tr></thead><tbody>'.($detalhes?:'<tr><td colspan="4">Nenhum registro encontrado.</td></tr>').'</tbody></table></div>';
  return $h.'<p>Demonstrativo gerencial simplificado por competência dos títulos não cancelados. Não substitui DRE contábil; não elimina operações entre empresas nem inclui ajustes contábeis.</p></div>';
 }
 public static function csv(array $d):void {
  header('Content-Type: text/csv; charset=UTF-8');header('Content-Disposition: attachment; filename="resultado-competencia.csv"');
  $f=fopen('php://output','w');fwrite($f,"\xEF\xBB\xBF");fputcsv($f,['Empresa','Natureza','Categoria','Valor'],';','"','');
  foreach($d['linhas'] as $l){$campos=[];foreach(['empresa','natureza','categoria'] as $k){$v=(string)$l[$k];$campos[]=preg_match('/^[\s]*[=+\-@]|^[\t\r\n]/u',$v)?"'".$v:$v;}$campos[]=str_replace('.',',',(string)$l['valor']);fputcsv($f,$campos,';','"','');}fclose($f);
 }
}
