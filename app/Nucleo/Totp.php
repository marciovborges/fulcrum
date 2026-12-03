<?php
declare(strict_types=1);
namespace Fulcrum\Nucleo;
final class Totp {
 public static function gerarSegredo():string{return random_bytes(20);}
 public static function base32(string $segredo):string {
  $alf='ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';$bits=0;$buffer=0;$out='';
  foreach(unpack('C*',$segredo) as $b){$buffer=($buffer<<8)|$b;$bits+=8;while($bits>=5){$bits-=5;$out.=$alf[($buffer>>$bits)&31];}$buffer&=(1<<$bits)-1;}
  if($bits)$out.=$alf[($buffer<<(5-$bits))&31];return $out;
 }
 public static function codigo(string $segredo,int $contador,int $digitos=6):string {
  if($contador<0||!in_array($digitos,[6,8],true))throw new \InvalidArgumentException('Parâmetros TOTP inválidos.');
  $h=hash_hmac('sha1',pack('N2',intdiv($contador,4294967296),$contador%4294967296),$segredo,true);
  $o=ord($h[19])&15;$n=unpack('N',substr($h,$o,4))[1]&0x7fffffff;
  return str_pad((string)($n%(10**$digitos)),$digitos,'0',STR_PAD_LEFT);
 }
 public static function verificar(string $segredo,string $codigo,int $agora,int $ultimo=-1):?int {
  if(!preg_match('/^[0-9]{6}$/D',$codigo))return null;
  $c=intdiv($agora,30);foreach([$c,$c-1,$c+1] as $i)if($i>=0&&$i>$ultimo&&hash_equals(self::codigo($segredo,$i),$codigo))return $i;
  return null;
 }
}
