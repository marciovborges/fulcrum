<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Vendas\Servicos;
use PDO;
use DomainException;
use Fulcrum\Nucleo\Permissoes;
use Fulcrum\Modulos\Financeiro\Servicos\{CadastrosBasicos,Titulos};
use Fulcrum\Modulos\Estoque\Servicos\Movimentos;

// Incremento interno: venda identificada a prazo, sem rota pública.
final class Finalizacao {
 public static function aPrazo(PDO $c,int $u,int $o,int $e,int $v,int $local,int $categoria,string $emissao,string $vencimento):int {
  return self::executar($c,$u,$o,$e,$v,$local,$categoria,$emissao,$vencimento,null);
 }
 public static function comPagamentos(PDO $c,int $u,int $o,int $e,int $v,int $local,int $categoria,string $emissao,array $pagamentos,?int $sessaoCaixa=null):int {
  if(!$pagamentos||count($pagamentos)>100)throw new DomainException('Pagamentos inválidos.');
  $datas=[];foreach($pagamentos as $p){if(!is_array($p)||!is_string($p['vencimento']??null))throw new DomainException('Pagamento inválido.');$datas[]=$p['vencimento'];}
  return self::executar($c,$u,$o,$e,$v,$local,$categoria,$emissao,max($datas),$pagamentos,$sessaoCaixa);
 }
 private static function executar(PDO $c,int $u,int $o,int $e,int $v,int $local,int $categoria,string $emissao,string $vencimento,?array $pagamentos,?int $sessaoCaixa=null):int {
  [$db,$empresas]=CadastrosBasicos::contexto($c,$u,$o,'vendas.editar');
  if(!in_array($e,array_map('intval',array_column($empresas,'id')),true)
   ||!Permissoes::empresa($c,$u,$o,$e,'financeiro.editar')
   ||!Permissoes::empresa($c,$u,$o,$e,'estoque.movimentar'))throw new DomainException('Finalização não autorizada.');
  $db->beginTransaction();
  try {
   $s=$db->prepare('SELECT id FROM empresas WHERE id=? AND ativa=1 FOR UPDATE');$s->execute([$e]);
   if(!$s->fetchColumn())throw new DomainException('Empresa indisponível.');
   $s=$db->prepare('SELECT * FROM vendas WHERE empresa_id=? AND id=? FOR UPDATE');$s->execute([$e,$v]);$venda=$s->fetch(PDO::FETCH_ASSOC);
   if($venda&&$venda['situacao']==='FINALIZADA'){
    $s=$db->prepare('SELECT * FROM vendas_finalizacoes WHERE empresa_id=? AND venda_id=? FOR UPDATE');$s->execute([$e,$v]);$registro=$s->fetch(PDO::FETCH_ASSOC);
    if(!$registro||(int)$registro['local_id']!==$local||(int)$registro['categoria_id']!==$categoria||$registro['emissao']!==$emissao||$registro['vencimento']!==$vencimento)throw new DomainException('Finalização divergente.');
    $s=$db->prepare('SELECT p.forma_id,p.valor,p.valor_entregue,p.caixa_id,f.vencimento FROM vendas_pagamentos p JOIN parcelas_financeiras f ON f.empresa_id=p.empresa_id AND f.id=p.parcela_id WHERE p.empresa_id=? AND p.venda_id=? ORDER BY p.id');$s->execute([$e,$v]);$historico=$s->fetchAll(PDO::FETCH_ASSOC);
    if($pagamentos===null){if($historico)throw new DomainException('Finalização divergente.');}
    else{
     if(count($historico)!==count($pagamentos))throw new DomainException('Finalização divergente.');
     foreach(array_values($pagamentos) as $i=>$p){$h=$historico[$i];if($sessaoCaixa!==null&&($h['caixa_id']===null?null:(int)$h['caixa_id'])!==$sessaoCaixa)throw new DomainException('Sessão divergente.');$entregue=$p['valor_entregue']??null;if($entregue==='')$entregue=null;if($entregue!==null){if(!is_string($entregue))throw new DomainException('Valor entregue inválido.');$entregue=Calculo::decimal(Calculo::centavos($entregue));}if($h['valor_entregue']!==$entregue||!is_int($p['forma_id']??null)||!is_string($p['valor']??null)||(int)$h['forma_id']!==$p['forma_id']||$h['valor']!==Calculo::decimal(Calculo::centavos($p['valor']))||$h['vencimento']!==$p['vencimento'])throw new DomainException('Finalização divergente.');}
    }
    $db->commit();return (int)$registro['titulo_id'];
   }
   if(!$venda||$venda['situacao']!=='RASCUNHO')throw new DomainException('Venda indisponível.');
   $s=$db->prepare('SELECT * FROM vendas_itens WHERE empresa_id=? AND venda_id=? ORDER BY produto_id,id FOR UPDATE');$s->execute([$e,$v]);$itens=$s->fetchAll(PDO::FETCH_ASSOC);
   if(!$itens)throw new DomainException('Venda sem itens.');
   $total=0;
   foreach($itens as $i){
    $valor=Calculo::item((string)$i['quantidade'],(string)$i['preco_unitario'],(string)$i['desconto']);
    if($valor!==(string)$i['total'])throw new DomainException('Item inconsistente.');
    $total+=Calculo::centavos($valor);
    if($total>999999999999999)throw new DomainException('Total fora do limite.');
    if($i['produto_id']!==null){
     $s=$db->prepare('SELECT p.movimenta_estoque FROM estoque_produtos p JOIN estoque_produtos_empresas x ON x.produto_id=p.id WHERE x.empresa_id=? AND p.id=? AND p.ativo=1 FOR UPDATE');$s->execute([$e,$i['produto_id']]);$movimenta=$s->fetchColumn();
     if($movimenta===false)throw new DomainException('Produto indisponível.');
     if((int)$movimenta===1){
      $movimento=Movimentos::registrarNaTransacao($db,$u,$e,(int)$i['produto_id'],$local,'SAIDA',(string)$i['quantidade'],'Venda '.$v);
      $db->prepare('INSERT INTO vendas_movimentos(empresa_id,venda_id,movimento_id) VALUES(?,?,?)')->execute([$e,$v,$movimento]);
     }
    }else{
     $s=$db->prepare('SELECT id FROM estoque_servicos WHERE empresa_id=? AND id=? AND ativo=1 FOR UPDATE');$s->execute([$e,$i['servico_id']]);
     if(!$s->fetchColumn())throw new DomainException('Serviço indisponível.');
    }
   }
   $valor=Calculo::decimal($total);
   $preparados=$pagamentos===null?null:Pagamentos::preparar($db,$e,$pagamentos,$valor,$emissao);
   $pessoa=$venda['pessoa_id'];
   if($pessoa===null){
    if(!$preparados)throw new DomainException('Venda sem cliente exige pagamento imediato.');
    foreach($preparados as $p)if(!$p['imediato'])throw new DomainException('Venda sem cliente exige pagamento imediato.');
    $s=$db->prepare('SELECT consumidor_id FROM vendas_configuracoes WHERE empresa_id=? FOR UPDATE');$s->execute([$e]);$pessoa=$s->fetchColumn();
    if(!$pessoa)throw new DomainException('Configure o consumidor não identificado da empresa.');
   }
   $parcelas=$preparados===null?[['valor'=>$valor,'vencimento'=>$vencimento]]:array_map(static fn($p)=>['valor'=>$p['valor'],'vencimento'=>$p['vencimento']],$preparados);
   $titulo=Titulos::inserirNaTransacao($db,$u,$e,['natureza'=>'RECEITA','descricao'=>'Venda '.$v,'documento'=>'VENDA-'.$v,'pessoa_id'=>(int)$pessoa,'categoria_id'=>$categoria,'valor'=>$valor,'data_emissao'=>$emissao,'data_competencia'=>$emissao],$parcelas,exigirCliente:true);
   $db->prepare('INSERT INTO vendas_finalizacoes(empresa_id,venda_id,titulo_id,local_id,categoria_id,emissao,vencimento,total) VALUES(?,?,?,?,?,?,?,?)')->execute([$e,$v,$titulo,$local,$categoria,$emissao,$vencimento,$valor]);
   if($preparados!==null)Pagamentos::registrar($db,$u,$e,$v,$titulo,$preparados,$sessaoCaixa);
   $s=$db->prepare("UPDATE vendas SET situacao='FINALIZADA' WHERE empresa_id=? AND id=? AND situacao='RASCUNHO'");$s->execute([$e,$v]);
   if($s->rowCount()!==1)throw new DomainException('Venda alterada.');
   Permissoes::auditar($db,$u,'vendas.finalizar',json_encode(['empresa'=>$e,'venda'=>$v,'titulo'=>$titulo,'total'=>$valor],JSON_THROW_ON_ERROR));
   $db->commit();return $titulo;
  }catch(\Throwable $x){if($db->inTransaction())$db->rollBack();throw $x;}
 }
}
