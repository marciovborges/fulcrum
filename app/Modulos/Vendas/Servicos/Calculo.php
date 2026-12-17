<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Vendas\Servicos;
use DomainException;
use Fulcrum\Modulos\Estoque\Servicos\PoliticaSaldo;
final class Calculo {
 public static function centavos(string $v):int {
  if(!preg_match('/^([0-9]{1,13})(?:\.([0-9]{1,2}))?$/D',$v,$m))throw new DomainException('Valor inválido.');
  return (int)$m[1]*100+(int)str_pad($m[2]??'',2,'0');
 }
 public static function decimal(int $v):string {
  if($v<0||$v>999999999999999)throw new DomainException('Valor fora do limite.');
  return intdiv($v,100).'.'.str_pad((string)($v%100),2,'0',STR_PAD_LEFT);
 }
 public static function item(string $quantidade,string $preco,string $desconto='0'):string {
  $q=PoliticaSaldo::unidades($quantidade);$p=self::centavos($preco);$d=self::centavos($desconto);
  if($q<=0)throw new DomainException('Quantidade inválida.');
  // Decomposição evita overflow e arredonda metade para cima.
  $inteira=intdiv($q,10000);$fracao=$q%10000;
  if($p&&$inteira>intdiv(999999999999999,$p))throw new DomainException('Total fora do limite.');
  $bruto=$inteira*$p+$fracao*intdiv($p,10000)+intdiv($fracao*($p%10000)+5000,10000);
  if($bruto>999999999999999||$d>$bruto)throw new DomainException('Total ou desconto inválido.');
  return self::decimal($bruto-$d);
 }
}
