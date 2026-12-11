<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Vendas\Servicos;
use PDO;
use DomainException;
use Fulcrum\Nucleo\Permissoes;
use Fulcrum\Modulos\Financeiro\Servicos\CadastrosBasicos;
final class FormasPagamento {
 public const MODALIDADES=['DINHEIRO','PIX','DEBITO','CREDITO','TRANSFERENCIA','BOLETO','A_PRAZO'];
 private static function contexto(PDO $c,int $u,int $o,int $e,string $p):PDO {
  [$db,$emp]=CadastrosBasicos::contexto($c,$u,$o,$p);
  if(!in_array($e,array_map('intval',array_column($emp,'id')),true))throw new DomainException('Empresa não autorizada.');
  return $db;
 }
 public static function listar(PDO $c,int $u,int $o,int $e,bool $somenteAtivas=true):array {
  $db=self::contexto($c,$u,$o,$e,$somenteAtivas?'vendas.editar':'cadastros.editar');
  if(!$somenteAtivas&&!Permissoes::empresa($c,$u,$o,$e,'financeiro.editar'))throw new DomainException('Configuração financeira não autorizada.');
  $s=$db->prepare('SELECT f.*,c.nome AS conta_nome FROM vendas_formas_pagamento f LEFT JOIN contas_financeiras c ON c.id=f.conta_id AND c.empresa_id=f.empresa_id WHERE f.empresa_id=?'.($somenteAtivas?' AND f.ativo=1 AND (f.conta_id IS NULL OR c.ativa=1)':'').' ORDER BY f.nome,f.id LIMIT 200');
  $s->execute([$e]);return $s->fetchAll(PDO::FETCH_ASSOC);
 }
 public static function salvar(PDO $c,int $u,int $o,int $e,int $id,string $nome,string $modalidade,?int $conta,bool $ativo):int {
  $db=self::contexto($c,$u,$o,$e,'cadastros.editar');
  if(!Permissoes::empresa($c,$u,$o,$e,'financeiro.editar'))throw new DomainException('Configuração financeira não autorizada.');
  $nome=trim($nome);
  if($id<0||$nome===''||!mb_check_encoding($nome,'UTF-8')||mb_strlen($nome)>120||!in_array($modalidade,self::MODALIDADES,true))throw new DomainException('Forma de pagamento inválida.');
  if(in_array($modalidade,['DINHEIRO','PIX','DEBITO','CREDITO','TRANSFERENCIA'],true)&&$conta===null)throw new DomainException('Conta financeira obrigatória.');
  $db->beginTransaction();
  try{
   $s=$db->prepare('SELECT id FROM empresas WHERE id=? AND ativa=1 FOR UPDATE');$s->execute([$e]);if(!$s->fetchColumn())throw new DomainException('Empresa indisponível.');
   if($id){$s=$db->prepare('SELECT id FROM vendas_formas_pagamento WHERE empresa_id=? AND id=? FOR UPDATE');$s->execute([$e,$id]);if(!$s->fetchColumn())throw new DomainException('Forma de pagamento indisponível.');}
   if($conta!==null){$s=$db->prepare('SELECT tipo,ativa FROM contas_financeiras WHERE empresa_id=? AND id=? FOR UPDATE');$s->execute([$e,$conta]);$x=$s->fetch(PDO::FETCH_ASSOC);if(!$x||($ativo&&(int)$x['ativa']!==1)||($modalidade==='DINHEIRO'&&$x['tipo']!=='CAIXA'))throw new DomainException('Conta financeira incompatível.');}
   if($id){$db->prepare('UPDATE vendas_formas_pagamento SET nome=?,modalidade=?,conta_id=?,ativo=? WHERE empresa_id=? AND id=?')->execute([$nome,$modalidade,$conta,(int)$ativo,$e,$id]);}
   else{$db->prepare('INSERT INTO vendas_formas_pagamento(empresa_id,nome,modalidade,conta_id,ativo) VALUES(?,?,?,?,?)')->execute([$e,$nome,$modalidade,$conta,(int)$ativo]);$id=(int)$db->lastInsertId();}
   Permissoes::auditar($db,$u,'vendas.forma_pagamento',json_encode(['empresa'=>$e,'id'=>$id,'nome'=>$nome,'modalidade'=>$modalidade,'conta'=>$conta,'ativo'=>$ativo],JSON_THROW_ON_ERROR));
   $db->commit();return $id;
  }catch(\Throwable $x){if($db->inTransaction())$db->rollBack();if($x instanceof \PDOException&&($x->errorInfo[1]??null)===1062)throw new DomainException('Nome de forma de pagamento já cadastrado.');throw $x;}
 }
}
