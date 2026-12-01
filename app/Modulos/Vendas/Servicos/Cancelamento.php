<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Vendas\Servicos;
use PDO;
use DomainException;
use Fulcrum\Nucleo\Permissoes;
use Fulcrum\Modulos\Financeiro\Servicos\CadastrosBasicos;
use Fulcrum\Modulos\Estoque\Servicos\Movimentos;
final class Cancelamento {
 public static function executar(PDO $c,int $u,int $o,int $e,int $v,string $motivo):void {
  $motivo=trim($motivo);
  if($motivo===''||!mb_check_encoding($motivo,'UTF-8')||mb_strlen($motivo)>200)throw new DomainException('Motivo inválido.');
  [$db,$emp]=CadastrosBasicos::contexto($c,$u,$o,'vendas.editar');
  if(!in_array($e,array_map('intval',array_column($emp,'id')),true)||!Permissoes::empresa($c,$u,$o,$e,'financeiro.editar')||!Permissoes::empresa($c,$u,$o,$e,'estoque.movimentar'))throw new DomainException('Cancelamento não autorizado.');
  $db->beginTransaction();
  try{
   $s=$db->prepare('SELECT id FROM empresas WHERE id=? AND ativa=1 FOR UPDATE');$s->execute([$e]);if(!$s->fetchColumn())throw new DomainException('Empresa indisponível.');
   $s=$db->prepare('SELECT situacao FROM vendas WHERE empresa_id=? AND id=? FOR UPDATE');$s->execute([$e,$v]);if($s->fetchColumn()!=='FINALIZADA')throw new DomainException('Venda não elegível.');
   $s=$db->prepare('SELECT titulo_id,total FROM vendas_finalizacoes WHERE empresa_id=? AND venda_id=? FOR UPDATE');$s->execute([$e,$v]);$f=$s->fetch(PDO::FETCH_ASSOC);if(!$f)throw new DomainException('Vínculo financeiro inexistente.');
   $s=$db->prepare('SELECT cancelado,valor FROM titulos_financeiros WHERE empresa_id=? AND id=? FOR UPDATE');$s->execute([$e,$f['titulo_id']]);$t=$s->fetch(PDO::FETCH_ASSOC);
   if(!$t||(int)$t['cancelado']!==0||$t['valor']!==$f['total'])throw new DomainException('Título divergente ou indisponível.');
   $s=$db->prepare('SELECT id FROM parcelas_financeiras WHERE empresa_id=? AND titulo_id=? ORDER BY id FOR UPDATE');$s->execute([$e,$f['titulo_id']]);$ps=$s->fetchAll(PDO::FETCH_COLUMN);
   if(!$ps)throw new DomainException('Título sem parcelas.');
   $s=$db->prepare('SELECT id FROM baixas_financeiras WHERE empresa_id=? AND parcela_id=? LIMIT 1');
   foreach($ps as $p){$s->execute([$e,$p]);if($s->fetchColumn())throw new DomainException('Título com histórico de baixas exige tratamento financeiro específico.');}
   $s=$db->prepare('SELECT movimento_id FROM vendas_movimentos WHERE empresa_id=? AND venda_id=? ORDER BY movimento_id FOR UPDATE');$s->execute([$e,$v]);$movs=$s->fetchAll(PDO::FETCH_COLUMN);
   foreach($movs as $m)Movimentos::estornarNaTransacao($db,$u,$e,(int)$m,'Cancelamento venda '.$v.': '.$motivo);
   $db->prepare('UPDATE titulos_financeiros SET cancelado=1 WHERE empresa_id=? AND id=?')->execute([$e,$f['titulo_id']]);
   $db->prepare("UPDATE vendas SET situacao='CANCELADA' WHERE empresa_id=? AND id=?")->execute([$e,$v]);
   Permissoes::auditar($db,$u,'vendas.cancelar_finalizada',json_encode(['empresa'=>$e,'venda'=>$v,'titulo'=>$f['titulo_id'],'motivo'=>$motivo],JSON_THROW_ON_ERROR));
   $db->commit();
  }catch(\Throwable $x){if($db->inTransaction())$db->rollBack();throw $x;}
 }
}
