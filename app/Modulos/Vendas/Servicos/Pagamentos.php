<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Vendas\Servicos;
use PDO;
use DomainException;
use Fulcrum\Nucleo\Ambiente;
use Fulcrum\Modulos\Financeiro\Servicos\Baixas;
final class Pagamentos {
 // Chamador autoriza a operação e controla a transação.
 public static function preparar(PDO $db,int $empresa,array $dados,string $total,string $emissao):array {
  if(!$db->inTransaction())throw new \LogicException('Transação obrigatória.');
  if(!$dados||count($dados)>100)throw new DomainException('Quantidade de pagamentos inválida.');
  $ids=[];foreach($dados as $d){
   if(!is_array($d)||!is_int($d['forma_id']??null)||$d['forma_id']<1)throw new DomainException('Forma inválida.');
   $ids[]=$d['forma_id'];
  }
  $ids=array_unique($ids);sort($ids,SORT_NUMERIC);$formas=[];
  $s=$db->prepare('SELECT * FROM vendas_formas_pagamento WHERE empresa_id=? AND id=? AND ativo=1 FOR UPDATE');
  foreach($ids as $id){$s->execute([$empresa,$id]);$f=$s->fetch(PDO::FETCH_ASSOC);if(!$f)throw new DomainException('Forma indisponível.');$formas[$id]=$f;}
  $soma=0;$ret=[];
  foreach($dados as $d){
   $f=$formas[$d['forma_id']];$valor=$d['valor']??null;$data=$d['vencimento']??null;
   if(!is_string($valor)||!is_string($data)||!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$data)||!checkdate((int)substr($data,5,2),(int)substr($data,8,2),(int)substr($data,0,4))||$data<$emissao)throw new DomainException('Pagamento inválido.');
   $v=Calculo::centavos($valor);$soma+=$v;if($v<=0||$soma>999999999999999)throw new DomainException('Valor inválido.');
   $imediato=in_array($f['modalidade'],['DINHEIRO','PIX','TRANSFERENCIA'],true);
   if($imediato&&($data!==$emissao||!$f['conta_id']))throw new DomainException('Recebimento imediato inválido.');
   if($f['conta_id']!==null){$q=$db->prepare('SELECT id FROM contas_financeiras WHERE empresa_id=? AND id=? AND ativa=1 FOR UPDATE');$q->execute([$empresa,$f['conta_id']]);if(!$q->fetchColumn())throw new DomainException('Conta indisponível.');}
   $entregue=$d['valor_entregue']??null;$troco=0;
   if($entregue!==null&&$entregue!==''){
    if($f['modalidade']!=='DINHEIRO'||!is_string($entregue))throw new DomainException('Valor entregue permitido somente em dinheiro.');
    $entregue=Calculo::centavos($entregue);if($entregue<$v)throw new DomainException('Dinheiro insuficiente.');
    $troco=$entregue-$v;$entregue=Calculo::decimal($entregue);
   }else $entregue=null;
   $ret[]=['forma_id'=>(int)$f['id'],'nome'=>$f['nome'],'modalidade'=>$f['modalidade'],'conta_id'=>$f['conta_id']===null?null:(int)$f['conta_id'],'valor'=>Calculo::decimal($v),'vencimento'=>$data,'imediato'=>$imediato,'valor_entregue'=>$entregue,'troco'=>Calculo::decimal($troco)];
  }
  if($soma!==Calculo::centavos($total))throw new DomainException('Pagamentos não correspondem ao total.');
  return $ret;
 }
 public static function registrar(PDO $db,int $u,int $empresa,int $venda,int $titulo,array $pagamentos,?int $sessaoCaixa=null):void {
  if(!$db->inTransaction())throw new \LogicException('Transação obrigatória.');
  $s=$db->prepare('SELECT titulo_id FROM vendas_finalizacoes WHERE empresa_id=? AND venda_id=? FOR UPDATE');$s->execute([$empresa,$venda]);if((int)$s->fetchColumn()!==$titulo||$titulo<1)throw new DomainException('Título não vinculado à venda.');
  $s=$db->prepare('SELECT id FROM vendas_pagamentos WHERE empresa_id=? AND venda_id=? LIMIT 1 FOR UPDATE');$s->execute([$empresa,$venda]);if($s->fetchColumn())throw new DomainException('Pagamentos já registrados.');
  $s=$db->prepare('SELECT id,valor,vencimento FROM parcelas_financeiras WHERE empresa_id=? AND titulo_id=? ORDER BY numero FOR UPDATE');$s->execute([$empresa,$titulo]);$parcelas=$s->fetchAll(PDO::FETCH_ASSOC);
  if(!$pagamentos||count($parcelas)!==count($pagamentos))throw new DomainException('Parcelas incompatíveis.');
  $q=$db->prepare('SELECT origem FROM vendas WHERE empresa_id=? AND id=?');$q->execute([$empresa,$venda]);$pdv=$q->fetchColumn()==='PDV';
  $sessao=null;
  if($sessaoCaixa!==null){
   if(!$pdv)throw new DomainException('Sessão explícita exclusiva do PDV.');
   $q=$db->prepare('SELECT id,conta_id FROM vendas_caixas WHERE empresa_id=? AND id=? AND operador_id=? AND fechado_em IS NULL FOR UPDATE');$q->execute([$empresa,$sessaoCaixa,$u]);$escolhida=$q->fetch(PDO::FETCH_ASSOC);
   if(!$escolhida)throw new DomainException('Sessão de caixa indisponível.');
   foreach($pagamentos as $p)if($p['modalidade']==='DINHEIRO'&&(int)$p['conta_id']!==(int)$escolhida['conta_id'])throw new DomainException('Conta de dinheiro incompatível com a sessão.');
   $sessao=$sessaoCaixa;
  }
  if($pdv){
   foreach($pagamentos as $p)if($p['modalidade']==='DINHEIRO'){
    $q=$db->prepare('SELECT id,operador_id FROM vendas_caixas WHERE empresa_id=? AND conta_aberta=? FOR UPDATE');$q->execute([$empresa,$p['conta_id']]);$cx=$q->fetch(PDO::FETCH_ASSOC);
    if($cx){if((int)$cx['operador_id']!==$u||($sessao!==null&&$sessao!==(int)$cx['id']))throw new DomainException('Pagamentos em dinheiro devem pertencer à mesma sessão do operador.');$sessao=(int)$cx['id'];}
   }
  }
  foreach(array_values($pagamentos) as $i=>$p){
   $par=$parcelas[$i];if((string)$par['valor']!==$p['valor']||$par['vencimento']!==$p['vencimento'])throw new DomainException('Parcela incompatível.');
   $caixa=null;
   if($p['modalidade']==='DINHEIRO'){
    $q=$db->prepare('SELECT id,operador_id FROM vendas_caixas WHERE empresa_id=? AND conta_aberta=? FOR UPDATE');$q->execute([$empresa,$p['conta_id']]);$cx=$q->fetch(PDO::FETCH_ASSOC);
    if(!$cx&&$pdv&&Ambiente::obter('PDV_CAIXA_OBRIGATORIO','false')==='true')throw new DomainException('Abra o caixa antes de receber dinheiro no PDV.');
    if($cx){if((int)$cx['operador_id']!==$u)throw new DomainException('Caixa pertence a outro operador.');$caixa=(int)$cx['id'];}
   }
   if($pdv&&$p['modalidade']!=='DINHEIRO'&&$sessao!==null)$caixa=$sessao;
   elseif($pdv&&$p['modalidade']!=='DINHEIRO'){
    $q=$db->prepare('SELECT id FROM vendas_caixas WHERE empresa_id=? AND operador_id=? AND fechado_em IS NULL ORDER BY id FOR UPDATE');$q->execute([$empresa,$u]);$abertos=$q->fetchAll(PDO::FETCH_COLUMN);
    if(count($abertos)===1)$caixa=(int)$abertos[0];
    elseif(Ambiente::obter('PDV_CAIXA_OBRIGATORIO','false')==='true')throw new DomainException('Selecione uma única sessão de caixa para operar o PDV.');
   }
   $baixa=null;if($p['imediato'])$baixa=Baixas::registrarNaTransacao($db,$u,$empresa,(int)$par['id'],['conta_id'=>$p['conta_id'],'principal'=>$p['valor'],'data_baixa'=>$p['vencimento']]);
   $db->prepare('INSERT INTO vendas_pagamentos(empresa_id,venda_id,forma_id,nome_forma,modalidade,conta_id,parcela_id,baixa_id,valor,valor_entregue,troco,caixa_id) VALUES(?,?,?,?,?,?,?,?,?,?,?,?)')->execute([$empresa,$venda,$p['forma_id'],$p['nome'],$p['modalidade'],$p['conta_id'],$par['id'],$baixa,$p['valor'],$p['valor_entregue'],$p['troco'],$caixa]);
  }
 }
}
