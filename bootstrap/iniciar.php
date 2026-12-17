<?php
declare(strict_types=1);
$vendor=dirname(__DIR__).'/vendor/autoload.php';
if(is_file($vendor))require_once $vendor;
spl_autoload_register(static function (string $classe): void {
    $prefixo = 'Fulcrum\\';
    if (!str_starts_with($classe, $prefixo)) return;
    $arquivo = dirname(__DIR__) . '/app/' . str_replace('\\', '/', substr($classe, strlen($prefixo))) . '.php';
    if (is_file($arquivo)) require $arquivo;
});
\Fulcrum\Nucleo\Ambiente::carregar(dirname(__DIR__) . '/.env');
date_default_timezone_set(\Fulcrum\Nucleo\Ambiente::obter('APP_TIMEZONE', 'America/Bahia'));
