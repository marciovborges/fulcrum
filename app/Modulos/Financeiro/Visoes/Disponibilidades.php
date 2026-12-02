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
  $h.='<p>'.($faltam?'Subtotal conhecido ('.$faltam.' contas sem saldo disponível): ':'Saldo consolidado: ').'R$ '.($total<0?'-':'').self::e(\Fulcrum\Modulos\Financeiro\Servicos\Titulos::decimal(abs($total))).'</p>';
  $h.='<div class="tabela-rolagem ui-listagem"><table><thead><tr><th>Empresa</th><th>Conta financeira</th><th>Saldo (R$)</th><th>Situação</th><th>Ações</th></tr></thead><tbody>';$aberturas='';
  foreach($ls as $l){
   $id=(int)$l['empresa_id'];$janela='disp-abertura-'.$id.'-'.(int)$l['id'];
   $h.='<tr><td>'.self::e($nomes[$id]??'').'</td><td>'.self::e($l['nome']).'</td><td class="valor-tabela">'.($l['saldo']===null?'Não disponível':self::e($l['saldo'])).'</td><td>'.($l['ativa']?'Ativa':'Inativa').'</td><td>';
   if($l['data_base']===null&&$l['ativa']&&in_array($id,$edit,true)){
    $h.='<button type="button" class="ui-acao" data-janela="'.$janela.'" aria-haspopup="dialog">Registrar abertura</button>';
    $aberturas.='<dialog id="'.$janela.'" class="janela-sobreposta" aria-labelledby="'.$janela.'-titulo"><header class="janela-sobreposta-cabecalho"><h3 id="'.$janela.'-titulo">Registrar abertura</h3><button type="button" class="janela-fechar" aria-label="Fechar">×</button></header><section class="janela-sobreposta-corpo"><p>'.self::e($nomes[$id]??'').' — '.self::e($l['nome']).'</p>'.self::form('abertura',$id).'<input type="hidden" name="conta_id" value="'.(int)$l['id'].'"><label>Data de abertura<input type="date" name="data" required></label><label>Saldo inicial<input type="number" step="0.01" name="valor" required></label><button>Registrar abertura</button></form></section></dialog>';
   }else $h.='—';
   $h.='</td></tr>';
  }
  if(!$ls)$h.='<tr><td colspan="5">Nenhuma conta financeira encontrada.</td></tr>';
  $h.='</tbody></table></div>'.$aberturas;
  foreach($ed as $e){$id=(int)$e['id'];$contas=array_filter($ls,static fn($l)=>(int)$l['empresa_id']===$id);$h.='<section class="painel"><h3>Transferências — '.self::e($e['nome']).'</h3><div class="ui-acoes"><button type="button" class="ui-acao ui-novo" data-ui-painel aria-controls="disp-transferir-'.$id.'" aria-expanded="false">+ Nova transferência</button></div><section class="ui-painel" id="disp-transferir-'.$id.'">'.self::form('transferir',$id).self::contas($contas,'origem').self::contas($contas,'destino').'<label>Data<input type="date" name="data" required></label><label>Valor<input type="number" name="valor" min="0.01" step="0.01" required></label><button>Transferir</button></form></section>';
   $s=$db->prepare('SELECT t.id,t.data_movimento,t.valor,a.nome origem,b.nome destino FROM transferencias_financeiras t JOIN contas_financeiras a ON a.id=t.conta_origem_id AND a.empresa_id=t.empresa_id JOIN contas_financeiras b ON b.id=t.conta_destino_id AND b.empresa_id=t.empresa_id WHERE t.empresa_id=? AND t.estorno_de IS NULL AND NOT EXISTS(SELECT 1 FROM transferencias_financeiras x WHERE x.estorno_de=t.id) ORDER BY t.data_movimento DESC,t.id DESC LIMIT 200');$s->execute([$id]);
   $h.='<div class="tabela-rolagem ui-listagem"><table><thead><tr><th>Data</th><th>Origem</th><th>Destino</th><th>Valor (R$)</th><th>Ações</th></tr></thead><tbody>';$janelas='';
   foreach($s->fetchAll(\PDO::FETCH_ASSOC) as $t){
    $janela='transferencia-'.$id.'-'.(int)$t['id'];
    $h.='<tr><td>'.self::e($t['data_movimento']).'</td><td>'.self::e($t['origem']).'</td><td>'.self::e($t['destino']).'</td><td class="valor-tabela">'.self::e($t['valor']).'</td><td><button type="button" class="acao-icone" data-icone="estorno" data-janela="'.$janela.'" title="Estornar transferência" aria-label="Estornar transferência" aria-haspopup="dialog">Estornar</button></td></tr>';
    $janelas.='<dialog id="'.$janela.'" class="janela-sobreposta" aria-labelledby="'.$janela.'-titulo"><header class="janela-sobreposta-cabecalho"><h3 id="'.$janela.'-titulo">Estornar transferência</h3><button type="button" class="janela-fechar" aria-label="Fechar">×</button></header><section class="janela-sobreposta-corpo"><p>'.self::e($t['origem'].' → '.$t['destino'].' R$ '.$t['valor']).'</p>'.self::form('estorno',$id).'<input type="hidden" name="estorno_id" value="'.(int)$t['id'].'"><label>Data do estorno<input type="date" name="data" required></label><button>Confirmar estorno</button></form></section></dialog>';
   }
   $h.='</tbody></table></div>'.$janelas;
   $h.='</section>';
  }
  return $h.'</div>';
 }
}
