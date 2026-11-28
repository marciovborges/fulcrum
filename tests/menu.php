<?php
declare(strict_types=1);
require __DIR__.'/../bootstrap/iniciar.php';
use Fulcrum\Nucleo\Menu;
$g=Menu::grupos(false,false,false,true);
$h=Menu::html($g,'/financeiro',['natureza'=>'RECEITA']);
if(isset($g['Administração'])||isset($g['Plataforma SaaS'])||!str_contains($h,'<details class="menu-modulo" open>')||!str_contains($h,'href="/financeiro?natureza=RECEITA" aria-current="page"')||substr_count($h,'aria-current="page"')!==1||Menu::secaoAdmin('editar_empresa')!=='empresas'||Menu::secaoSaas('estado_plano')!=='planos')throw new RuntimeException('Falha no menu');
echo "OK: navegação hierárquica\n";
