<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Comercial\Servicos;
use PDO;
use DomainException;
use Fulcrum\Modulos\Vendas\Servicos\Calculo;
final class ItensContratuais {
    public static function preparar(PDO $db,int $empresa,array $itens):array {
        if(!$db->inTransaction())throw new \LogicException('Transação obrigatória.');
        if(!$itens||count($itens)>500)throw new DomainException('Quantidade de serviços inválida.');
        $ids=[];
        foreach($itens as $i){
            if(!is_array($i))throw new DomainException('Item inválido.');
            $id=filter_var($i['servico_id']??null,FILTER_VALIDATE_INT);
            if(!$id||$id<1)throw new DomainException('Serviço inválido.');
            $ids[]=$id;
        }
        $unicos=array_values(array_unique($ids));sort($unicos,SORT_NUMERIC);
        $s=$db->prepare('SELECT nome,descricao,preco FROM estoque_servicos WHERE empresa_id=? AND id=? AND ativo=1 FOR UPDATE');
        $catalogo=[];
        foreach($unicos as $id){
            $s->execute([$empresa,$id]);$linha=$s->fetch(PDO::FETCH_ASSOC);
            if(!$linha)throw new DomainException('Serviço indisponível.');
            $catalogo[$id]=$linha;
        }
        $resultado=[];$total=0;$n=0;
        foreach($itens as $i){
            $id=$ids[$n++];$c=$catalogo[$id];
            $q=(string)($i['quantidade']??'');$p=(string)($i['preco']??$c['preco']);$d=(string)($i['desconto']??'0');
            if(!preg_match('/^[0-9]{1,14}(?:\.[0-9]{1,4})?$/D',$q))throw new DomainException('Quantidade contratual inválida.');
            $v=Calculo::item($q,$p,$d);$total+=Calculo::centavos($v);
            if($total>999999999999999)throw new DomainException('Total fora do limite.');
            $resultado[]=[$id,$c['nome'],$c['descricao'],$q,$p,$d,$v];
        }
        return ['itens'=>$resultado,'total'=>Calculo::decimal($total)];
    }
    public static function inserir(PDO $db,int $empresa,int $contrato,array $itens):void {
        if(!$db->inTransaction())throw new \LogicException('Transação obrigatória.');
        $s=$db->prepare('SELECT id FROM contratos WHERE empresa_id=? AND id=? FOR UPDATE');$s->execute([$empresa,$contrato]);
        if(!$s->fetchColumn())throw new DomainException('Contrato indisponível.');
        $s=$db->prepare('INSERT INTO contratos_itens(empresa_id,contrato_id,servico_id,nome,descricao,quantidade,preco,desconto,total) VALUES(?,?,?,?,?,?,?,?,?)');
        $validar=$db->prepare('SELECT id FROM estoque_servicos WHERE empresa_id=? AND id=? FOR UPDATE');
        foreach($itens as $i){
            $validar->execute([$empresa,$i[0]]);
            if(!$validar->fetchColumn())throw new DomainException('Serviço de outra empresa ou inexistente.');
            $s->execute([$empresa,$contrato,...$i]);
        }
    }
}
