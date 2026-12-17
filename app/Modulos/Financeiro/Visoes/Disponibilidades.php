<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Financeiro\Visoes;
use Fulcrum\Nucleo\ProtecaoCsrf;
final class Disponibilidades {
 private static function e($v):string{return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
 private static function form(string $a,int $e):string{return '<form method="post" action="/financeiro/disponibilidades"><input type="hidden" name="csrf" value="'.self::e(ProtecaoCsrf::token()).'"><input type="hidden" name="acao" value="'.$a.'"><input type="hidden" name="empresa_id" value="'.$e.'">';}
 private static function contas(array $ls,string $campo):string{$h='<label>'.self::e($campo).'<select name="'.$campo.'" required><option value="">Selecione</option>';foreach($ls as $l)if($l['ativa'])$h.='<option value="'.(int)$l['id'].'">'.self::e($l['nome']).'</option>';return $h.'</select></label>';}
 public static function renderizar(\PDO $db,array $emp,array $ed,array $ls,string $data):string{
  $h='<div class="ui-cadastro"><p><a href="/financeiro">Voltar ao financeiro</a></p><div class="ui-acoes"><button type="button" class="ui-acao" data-ui-painel aria-controls="disp-filtro" aria-expanded="false">Filtrar</button><a class="ui-acao" href="/financeiro/disponibilidades">Limpar filtros</a></div><section id="disp-filtro" class="ui-painel ui-filtros" data-ui-aberto="'.($data!==date('Y-m-d')?'true':'false').'"><form method="get"><label>Data de referência<input type="date" name="data" value="'.self::e($data).'" required></label><button>Consultar</button></form></section>';
  $nomes=array_column($emp,'nome','id');$edit=array_map('intval',array_column($ed,'id'));$faltam=0;$total=0;
  foreach($ls as $l){if($l['saldo']===null){$faltam++;continue;}$v=(string)$l['saldo'];$neg=str_starts_with($v,'-');$total+=($neg?-1:1)*\Fulcrum\Modulos\Financeiro\Servicos\Titulos::centavos(ltrim($v,'-'));}
  $h.='<p>'.($faltam?'Subtotal conhecido ('.$faltam.' contas sem saldo disponível): ':'Saldo consolidado: ').self::e(\Fulcrum\Nucleo\Formato::moeda(($total<0?'-':'').\Fulcrum\Modulos\Financeiro\Servicos\Titulos::decimal(abs($total)))).'</p>';
  $h.='<div class="tabela-rolagem ui-listagem"><table><thead><tr><th>Empresa</th><th>Conta financeira</th><th>Saldo (R$)</th><th>Situação</th><th>Ações</th></tr></thead><tbody>';$aberturas='';
  foreach($ls as $l){
   $id=(int)$l['empresa_id'];$janela='disp-abertura-'.$id.'-'.(int)$l['id'];
   $h.='<tr><td>'.self::e($nomes[$id]??'').'</td><td>'.self::e($l['nome']).'</td><td class="valor-tabela">'.($l['saldo']===null?'Não disponível':self::e(\Fulcrum\Nucleo\Formato::moeda($l['saldo']))).'</td><td>'.($l['ativa']?'Ativa':'Inativa').'</td><td>';
   if($l['data_base']===null&&$l['ativa']&&in_array($id,$edit,true)){
    $h.='<button type="button" class="ui-acao" data-janela="'.$janela.'" aria-haspopup="dialog">Registrar abertura</button>';
    $aberturas.='<dialog id="'.$janela.'" class="janela-sobreposta" aria-labelledby="'.$janela.'-titulo"><header class="janela-sobreposta-cabecalho"><h3 id="'.$janela.'-titulo">Registrar abertura</h3><button type="button" class="janela-fechar" aria-label="Fechar">×</button></header><section class="janela-sobreposta-corpo"><p>'.self::e($nomes[$id]??'').' — '.self::e($l['nome']).'</p>'.self::form('abertura',$id).'<input type="hidden" name="conta_id" value="'.(int)$l['id'].'"><label>Data de abertura<input type="date" name="data" required></label><label>Saldo inicial<input type="number" step="0.01" name="valor" required></label><button>Registrar abertura</button></form></section></dialog>';
   }else $h.='—';
   $h.='</td></tr>';
  }
  if(!$ls)$h.='<tr><td colspan="5">Nenhuma conta financeira encontrada.</td></tr>';
  $h.='</tbody></table></div>'.$aberturas;
  return $h.'</div>';
 }
 public static function transferencias(\PDO $db,array $emp,array $ed,array $ls,array $f):string{
  $ids=array_map('intval',array_column($emp,'id'));$edit=array_map('intval',array_column($ed,'id'));$nomes=array_column($emp,'nome','id');
  $empresa=$f['empresa']??'';$inicio=$f['inicio']??'';$fim=$f['fim']??'';$busca=$f['busca']??'';
  foreach([$empresa,$inicio,$fim,$busca] as $v)if(!is_string($v))throw new \DomainException('Filtro inválido.');
  if($empresa!==''&&!in_array(filter_var($empresa,FILTER_VALIDATE_INT),$ids,true))throw new \DomainException('Empresa não autorizada.');
  foreach([$inicio,$fim] as $d)if($d!==''&&(!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$d)||!checkdate((int)substr($d,5,2),(int)substr($d,8,2),(int)substr($d,0,4))))throw new \DomainException('Data inválida.');
  if(($inicio!==''&&$fim!==''&&$inicio>$fim)||mb_strlen($busca)>150)throw new \DomainException('Filtro inválido.');
  $h='<div class="ui-cadastro"><div class="ui-acoes">';
  if($ed)$h.='<button type="button" class="ui-acao ui-novo" data-ui-painel aria-controls="trans-nova" aria-expanded="false">+ Nova transferência</button>';
  $h.='<button type="button" class="ui-acao" data-ui-painel aria-controls="trans-filtro" aria-expanded="false">Filtrar</button><a class="ui-acao" href="/financeiro/transferencias">Limpar filtros</a></div>';
  if($ed){$h.='<section class="ui-painel" id="trans-nova">';foreach($ed as $e){$id=(int)$e['id'];$contas=array_filter($ls,static fn($l)=>(int)$l['empresa_id']===$id);$h.='<section class="painel"><h3>'.self::e($e['nome']).'</h3>'.self::form('transferir',$id).self::contas($contas,'origem').self::contas($contas,'destino').'<label>Data<input type="date" name="data" required></label><label>Valor<input type="number" data-moeda-br name="valor" min="0.01" step="0.01" required></label><button>Transferir</button></form></section>';}$h.='</section>';}
  $h.='<section class="ui-painel ui-filtros" id="trans-filtro"><form method="get">';
  if(count($emp)>1){$h.='<label>Empresa<select name="empresa"><option value="">Todas</option>';foreach($emp as $e)$h.='<option value="'.(int)$e['id'].'"'.((string)$e['id']===$empresa?' selected':'').'>'.self::e($e['nome']).'</option>';$h.='</select></label>';}
  $h.='<label>Início<input type="date" name="inicio" value="'.self::e($inicio).'"></label><label>Fim<input type="date" name="fim" value="'.self::e($fim).'"></label><label>Origem ou destino<input name="busca" maxlength="150" value="'.self::e($busca).'"></label><button>Aplicar filtros</button></form></section>';
  $sel=$empresa===''?$ids:[(int)$empresa];$args=$sel;
  $sql=' FROM transferencias_financeiras t JOIN contas_financeiras a ON a.id=t.conta_origem_id AND a.empresa_id=t.empresa_id JOIN contas_financeiras b ON b.id=t.conta_destino_id AND b.empresa_id=t.empresa_id WHERE t.empresa_id IN ('.implode(',',array_fill(0,count($sel),'?')).') AND t.estorno_de IS NULL';
  if($inicio!==''){$sql.=' AND t.data_movimento>=?';$args[]=$inicio;}if($fim!==''){$sql.=' AND t.data_movimento<=?';$args[]=$fim;}if($busca!==''){$sql.=' AND (CONVERT(a.nome USING utf8mb4) COLLATE utf8mb4_unicode_ci LIKE CONCAT(CHAR(37),REPLACE(REPLACE(REPLACE(CONVERT(? USING utf8mb4),CHAR(33),CHAR(33,33)),CHAR(37),CHAR(33,37)),CHAR(95),CHAR(33,95)),CHAR(37)) COLLATE utf8mb4_unicode_ci ESCAPE CHAR(33) OR CONVERT(b.nome USING utf8mb4) COLLATE utf8mb4_unicode_ci LIKE CONCAT(CHAR(37),REPLACE(REPLACE(REPLACE(CONVERT(? USING utf8mb4),CHAR(33),CHAR(33,33)),CHAR(37),CHAR(33,37)),CHAR(95),CHAR(33,95)),CHAR(37)) COLLATE utf8mb4_unicode_ci ESCAPE CHAR(33))';$args[]=$busca;$args[]=$busca;}
  $pg=filter_var($f['pagina']??1,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>100000]]);if($pg===false||!$sel)throw new \DomainException('Consulta inválida.');
  $s=$db->prepare('SELECT COUNT(*)'.$sql);$s->execute($args);$total=(int)$s->fetchColumn();$ultima=max(1,(int)ceil($total/50));$pg=min($pg,$ultima);
  $s=$db->prepare('SELECT t.id,t.empresa_id,t.data_movimento,t.valor,a.nome origem,b.nome destino,EXISTS(SELECT 1 FROM transferencias_financeiras x WHERE x.empresa_id=t.empresa_id AND x.estorno_de=t.id) estornada'.$sql.' ORDER BY t.data_movimento DESC,t.id DESC,t.empresa_id LIMIT 50 OFFSET '.(($pg-1)*50));$s->execute($args);$rows=$s->fetchAll(\PDO::FETCH_ASSOC);
  $h.='<p class="ui-listagem-info">Total: '.$total.' registros</p><div class="tabela-rolagem ui-listagem"><table><thead><tr><th>Empresa</th><th>Data</th><th>Origem</th><th>Destino</th><th>Valor (R$)</th><th>Situação</th><th>Ações</th></tr></thead><tbody>';$janelas='';
  foreach($rows as $t){$id=(int)$t['empresa_id'];$janela='transferencia-'.$id.'-'.(int)$t['id'];$h.='<tr><td>'.self::e($nomes[$id]).'</td><td>'.self::e(\Fulcrum\Nucleo\Formato::data($t['data_movimento'])).'</td><td>'.self::e($t['origem']).'</td><td>'.self::e($t['destino']).'</td><td>'.self::e(\Fulcrum\Nucleo\Formato::moeda($t['valor'])).'</td><td>'.($t['estornada']?'Estornada':'Efetivada').'</td><td>';
   if(!$t['estornada']&&in_array($id,$edit,true)){$h.='<button type="button" class="acao-icone" data-icone="estorno" data-janela="'.$janela.'" aria-label="Estornar transferência">Estornar</button>';$janelas.='<dialog id="'.$janela.'" class="janela-sobreposta"><header class="janela-sobreposta-cabecalho"><h3>Estornar transferência</h3><button type="button" class="janela-fechar" aria-label="Fechar">×</button></header><section class="janela-sobreposta-corpo"><p>'.self::e($t['origem'].' → '.$t['destino'].' R$ '.$t['valor']).'</p>'.self::form('estorno',$id).'<input type="hidden" name="estorno_id" value="'.(int)$t['id'].'"><label>Data do estorno<input type="date" name="data" required></label><button>Confirmar estorno</button></form></section></dialog>';}
   $h.='</td></tr>';}
  if(!$rows)$h.='<tr><td colspan="7">Nenhuma transferência encontrada.</td></tr>';
  $h.='</tbody></table></div>'.$janelas;
  foreach([$pg-1=>'Anterior',$pg+1=>'Próxima'] as $n=>$l)if($n>=1&&$n<=$ultima)$h.='<a class="ui-acao" href="/financeiro/transferencias?'.self::e(http_build_query(['empresa'=>$empresa,'inicio'=>$inicio,'fim'=>$fim,'busca'=>$busca,'pagina'=>$n])).'">'.$l.'</a> ';
  return $h.'</div>';
 }
}
