<?php
declare(strict_types=1);
require dirname(__DIR__) . '/bootstrap/iniciar.php';
use Fulcrum\Nucleo\ProtecaoCsrf;
use Fulcrum\Nucleo\Roteador;
use Fulcrum\Nucleo\Sessao;
Sessao::iniciar();
function verificar(bool $ok,string $mensagem): void {
    if (!$ok) throw new RuntimeException('Falhou: '.$mensagem);
    echo 'OK: '.$mensagem.PHP_EOL;
}
verificar(class_exists(Roteador::class),'Autoload');
$token=ProtecaoCsrf::token();
verificar(ProtecaoCsrf::validar($token),'CSRF válido');
verificar(!ProtecaoCsrf::validar('invalido'),'CSRF inválido rejeitado');
$r=new Roteador();
$r->adicionar('GET','/teste',static fn()=>print('funcionando'));
ob_start();$r->executar('GET','/teste?q=1');
verificar(ob_get_clean()==='funcionando','Roteador');
