<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Vendas\Servicos;
use PDO;
use DomainException;
use Fulcrum\Nucleo\Permissoes;
use Fulcrum\Modulos\Financeiro\Servicos\{CadastrosBasicos,Baixas};
use Fulcrum\Modulos\Estoque\Servicos\Movimentos;
final class Cancelamento {
 public static function executar(PDO $c,int $u,int $o,int $e,int $v,string $motivo,?string $dataEstorno=null):void {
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
   $s=$db->prepare('SELECT b.id,b.estorno_de,p.baixa_id AS vinculada FROM baixas_financeiras b LEFT JOIN vendas_pagamentos p ON p.empresa_id=b.empresa_id AND p.venda_id=? AND p.parcela_id=b.parcela_id AND p.baixa_id=b.id WHERE b.empresa_id=? AND b.parcela_id=? ORDER BY b.id FOR UPDATE');
   $estornos=[];
   foreach($ps as $p){
    $s->execute([$v,$e,$p]);
    foreach($s->fetchAll(PDO::FETCH_ASSOC) as $b){
     if($dataEstorno===null||$b['estorno_de']!==null||$b['vinculada']===null)throw new DomainException('Título com histórico de baixas exige tratamento financeiro específico.');
     $estornos[]=[(int)$p,(int)$b['id']];
    }
   }
   $s=$db->prepare('SELECT c.fechado_em,c.conta_id,p.id,p.valor,p.modalidade FROM vendas_pagamentos p JOIN vendas_caixas c ON c.empresa_id=p.empresa_id AND c.id=p.caixa_id WHERE p.empresa_id=? AND p.venda_id=? FOR UPDATE');$s->execute([$e,$v]);
   foreach($s->fetchAll(PDO::FETCH_ASSOC) as $cx)if($cx['fechado_em']!==null&&$cx['modalidade']==='DINHEIRO'){
    if($dataEstorno===null||$dataEstorno!==date('Y-m-d'))throw new DomainException('Devolução de caixa encerrado exige data atual.');
    $q=$db->prepare('SELECT id FROM vendas_caixas WHERE empresa_id=? AND conta_aberta=? AND operador_id=? FOR UPDATE');$q->execute([$e,$cx['conta_id'],$u]);$destino=$q->fetchColumn();
    if(!$destino)throw new DomainException('Abra uma sessão na mesma conta para devolver o dinheiro.');
    if(Caixas::saldo($db,$e,(int)$destino,$u)['esperado']<Calculo::centavos($cx['valor']))throw new DomainException('Saldo insuficiente para devolução.');
    $db->prepare('INSERT INTO vendas_caixas_devolucoes(empresa_id,pagamento_id,caixa_id,valor) VALUES(?,?,?,?)')->execute([$e,$cx['id'],$destino,$cx['valor']]);
   }
   foreach($estornos as [$parcela,$baixa])Baixas::registrarNaTransacao($db,$u,$e,$parcela,['data_baixa'=>$dataEstorno],$baixa);
   $s=$db->prepare('SELECT movimento_id FROM vendas_movimentos WHERE empresa_id=? AND venda_id=? ORDER BY movimento_id FOR UPDATE');$s->execute([$e,$v]);$movs=$s->fetchAll(PDO::FETCH_COLUMN);
   foreach($movs as $m)Movimentos::estornarNaTransacao($db,$u,$e,(int)$m,'Cancelamento venda '.$v);
   $db->prepare('UPDATE titulos_financeiros SET cancelado=1 WHERE empresa_id=? AND id=?')->execute([$e,$f['titulo_id']]);
   $db->prepare("UPDATE vendas SET situacao='CANCELADA' WHERE empresa_id=? AND id=?")->execute([$e,$v]);
   Permissoes::auditar($db,$u,'vendas.cancelar_finalizada',json_encode(['empresa'=>$e,'venda'=>$v,'titulo'=>$f['titulo_id'],'motivo'=>$motivo,'estornos'=>count($estornos),'data_estorno'=>$dataEstorno],JSON_THROW_ON_ERROR));
   $db->commit();
  }catch(\Throwable $x){if($db->inTransaction())$db->rollBack();throw $x;}
 }
}
