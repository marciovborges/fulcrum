<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Estoque\Servicos;
use DomainException;
final class PoliticaSaldo {
    // Quantidades em unidades de 0,0001; sem aritmetica de ponto flutuante.
    public static function unidades(string $valor): int {
        if(!preg_match('/^(-?)([0-9]{1,14})(?:\.([0-9]{1,4}))?$/D',$valor,$m))throw new DomainException('Quantidade inválida.');
        $n=(int)$m[2]*10000+(int)str_pad($m[3]??'',4,'0');
        return $m[1]==='-'?-$n:$n;
    }
    public static function decimal(int $n): string {
        if($n>999999999999999999||$n< -999999999999999999)throw new DomainException('Saldo fora do limite.');
        $a=abs($n);
        return ($n<0?'-':'').intdiv($a,10000).'.'.str_pad((string)($a%10000),4,'0',STR_PAD_LEFT);
    }
    public static function calcular(string $saldo,string $quantidade,bool $entrada,bool $permiteNegativo): string {
        $s=self::unidades($saldo);$q=self::unidades($quantidade);
        if($q<=0)throw new DomainException('Quantidade deve ser positiva.');
        $novo=$entrada?$s+$q:$s-$q;
        if(!$entrada&&!$permiteNegativo&&$novo<0)throw new DomainException('Estoque insuficiente.');
        return self::decimal($novo);
    }
}
