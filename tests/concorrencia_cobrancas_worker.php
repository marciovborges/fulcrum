<?php
declare(strict_types=1);
if(getenv('FULCRUM_CI')!=='1'||getenv('GITHUB_ACTIONS')!=='true')exit(2);
require dirname(__DIR__).'/vendor/autoload.php';
$db=new PDO('mysql:host=127.0.0.1;port=3306;dbname=fulcrum_ci_organizacao;charset=utf8mb4','root','fulcrum_ci_local',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false]);
$id=\Fulcrum\Modulos\Comercial\Servicos\Cobrancas::processar($db,1,1,1,'2026-02-01','2026-02-20',true);
echo $id===null?'IGNORADA':'EMITIDA';
