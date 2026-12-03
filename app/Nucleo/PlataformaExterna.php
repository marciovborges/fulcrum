<?php
declare(strict_types=1);
namespace Fulcrum\Nucleo;
final class PlataformaExterna {
 public const URL='https://proventus.mxminformatica.com.br/';
 public static function habilitada():bool{return Ambiente::obter('PROVENTUS_HABILITADO','false')==='true';}
}
