<?php
declare(strict_types=1);
namespace Fulcrum\Nucleo;
final class Incidentes {
 private static string $id='';
 public static function iniciar():void {
  self::$id=bin2hex(random_bytes(12));
  if(!headers_sent())header('X-Request-ID: '.self::$id);
  set_exception_handler(static function(\Throwable $e):void{
   self::registrar('excecao.nao_tratada',$e);
   if(!headers_sent()){http_response_code(503);header('Content-Type: text/plain; charset=UTF-8');header('Cache-Control: no-store');}
   echo 'Serviço indisponível. Referência: '.self::$id;
  });
  register_shutdown_function(static function():void{
   $e=error_get_last();
   if($e&&in_array($e['type'],[E_ERROR,E_PARSE,E_CORE_ERROR,E_COMPILE_ERROR],true)){
    self::registrar('erro.fatal');
    if(!headers_sent()){http_response_code(503);header('Content-Type: text/plain; charset=UTF-8');header('Cache-Control: no-store');echo 'Serviço indisponível. Referência: '.self::$id;}
   }
  });
 }
 public static function registrar(string $evento,?\Throwable $e=null):void {
  if(self::$id==='')self::$id=bin2hex(random_bytes(12));
  $dados=['utc'=>gmdate('c'),'referencia'=>self::$id,'evento'=>$evento,'classe'=>$e?get_class($e):null];
  error_log('[Fulcrum] '.json_encode($dados,JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE));
 }
}
