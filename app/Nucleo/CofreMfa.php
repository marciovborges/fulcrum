<?php
declare(strict_types=1);
namespace Fulcrum\Nucleo;
final class CofreMfa {
 private static function chave():string {
  $k=base64_decode(Ambiente::obter('MFA_CHAVE',''),true);
  if(!extension_loaded('sodium')||$k===false||strlen($k)!==32)throw new \RuntimeException('Cofre MFA indisponível.');
  return $k;
 }
 public static function cifrar(string $segredo,int $usuario):string {
  $n=random_bytes(SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES);
  return base64_encode($n.sodium_crypto_aead_xchacha20poly1305_ietf_encrypt($segredo,'fulcrum:mfa:'.$usuario,$n,self::chave()));
 }
 public static function decifrar(string $valor,int $usuario):string {
  $b=base64_decode($valor,true);if($b===false||strlen($b)<40)throw new \RuntimeException('Segredo inválido.');
  $n=substr($b,0,24);$s=sodium_crypto_aead_xchacha20poly1305_ietf_decrypt(substr($b,24),'fulcrum:mfa:'.$usuario,$n,self::chave());
  if($s===false)throw new \RuntimeException('Segredo inválido.');return $s;
 }
}
