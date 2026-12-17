<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Comercial\Servicos;
use DomainException;
use Fulcrum\Modulos\Vendas\Servicos\Calculo;
final class ValoresContratuais {
    public static function total(array $itens,string $acrescimo='0',string $desconto='0'):string {
        if(!$itens||count($itens)>500)throw new DomainException('Quantidade de itens inválida.');
        $total=0;
        foreach($itens as $item){
            $total+=Calculo::centavos(Calculo::item((string)($item['quantidade']??''),(string)($item['preco']??''),(string)($item['desconto']??'0')));
            if($total>999999999999999)throw new DomainException('Total fora do limite.');
        }
        return self::ajustar(Calculo::decimal($total),$acrescimo,$desconto);
    }
    public static function ajustar(string $subtotal,string $acrescimo='0',string $desconto='0'):string {
        $total=Calculo::centavos($subtotal)+Calculo::centavos($acrescimo);
        if($total>999999999999999)throw new DomainException('Total fora do limite.');
        return Calculo::decimal($total-Calculo::centavos($desconto));
    }
    public static function percentual(string $subtotal,string $taxa):string {
        if(!preg_match('/^[0-9]{1,3}(?:\.[0-9]{1,2})?$/D',$taxa))throw new DomainException('Percentual inválido.');
        $p=Calculo::centavos($taxa);
        if($p>10000)throw new DomainException('Percentual superior a 100%.');
        $v=Calculo::centavos($subtotal);
        $resultado=intdiv($v,10000)*$p+intdiv(($v%10000)*$p+5000,10000);
        return Calculo::decimal($resultado);
    }
    public static function parcelas(string $valor,int $numero,string $modo):array {
        $v=Calculo::centavos($valor);
        if($v<=0||$numero<1||$numero>600||!in_array($modo,['DIVIDIR','REPETIR'],true))throw new DomainException('Parcelamento inválido.');
        if($modo==='REPETIR')return array_fill(0,$numero,Calculo::decimal($v));
        if($v<$numero)throw new DomainException('Parcela inferior a um centavo.');
        $base=intdiv($v,$numero);$resto=$v%$numero;$resultado=[];
        for($i=0;$i<$numero;$i++)$resultado[]=Calculo::decimal($base+($i<$resto?1:0));
        return $resultado;
    }
}
