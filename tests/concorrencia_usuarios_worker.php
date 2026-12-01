<?php
declare(strict_types=1);
if(getenv('FULCRUM_CI')!=='1'||getenv('GITHUB_ACTIONS')!=='true')throw new RuntimeException('Exclusivo da CI isolada.');
require dirname(__DIR__).'/vendor/autoload.php';
$db=new PDO('mysql:host=127.0.0.1;port=3306;dbname=fulcrum_ci_central;charset=utf8mb4','root','fulcrum_ci_local',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$n=$argv[1]??'';
if(!in_array($n,['1','2'],true))throw new RuntimeException('Worker inválido.');
try{
 \Fulcrum\Modulos\Administracao\Servicos\UsuariosMaster::criar($db,99,2,'Concorrente '.$n,'concorrente'.$n.'@example.invalid','SenhaTeste123!');
 echo "CADASTRADO\n";
}catch(DomainException $e){
 if($e->getMessage()!=='Limite de usuários atingido.')throw $e;
 echo "LIMITE\n";
}
