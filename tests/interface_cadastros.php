<?php
declare(strict_types=1);
require dirname(__DIR__).'/bootstrap/iniciar.php';
use Fulcrum\Modulos\Administracao\Visoes\Tabelas;
use Fulcrum\Modulos\Financeiro\Visoes\Cadastros;
$_SESSION=[];
function exigirInterface(bool $ok,string $mensagem):void{if(!$ok)throw new RuntimeException($mensagem);}
$lista=['Empresas'=>[['id'=>7,'nome'=>'A & B','ativa'=>1]]];
$h=Tabelas::renderizar($lista,['editar_empresa'=>['id','nome'],'estado_empresa'=>['id','ativo']]);
exigirInterface(str_contains($h,'data-janela="admin-editar_empresa-7"'),'Edição administrativa ausente');
exigirInterface(str_contains($h,'data-janela="admin-estado-7"'),'Alteração de situação ausente');
exigirInterface(str_contains($h,'name="ativo" value="0"'),'Inativação incorreta');
exigirInterface(str_contains($h,'A &amp; B'),'Escape incorreto');
exigirInterface(!str_contains(Tabelas::renderizar($lista),'data-janela='),'Ação sem autorização');
$emp=[['id'=>7,'nome'=>'Empresa']];
$cad=['centros_custo'=>[['id'=>3,'empresa_id'=>7,'nome'=>'Centro','ativo'=>0]]];
$h=Cadastros::renderizar($cad,$emp,$emp);
exigirInterface(str_contains($h,'data-janela="cad-centros_custo-7-3-estado"'),'Janela de cadastro ausente');
exigirInterface(str_contains($h,'name="ativo" value="1"'),'Reativação incorreta');
exigirInterface(!str_contains(Cadastros::renderizar($cad,$emp,[]),'data-janela='),'Cadastro sem autorização');
echo "Interface de cadastros OK\n";

$entrada=file_get_contents(dirname(__DIR__).'/public/index.php');
preg_match_all('~<title>(.*?)</title>~s',$entrada,$titulos);
exigirInterface(count($titulos[1])===2&&array_unique($titulos[1])===['Fulcrum'],'Título da aba deve permanecer Fulcrum');

exigirInterface(substr_count($entrada,'rel="icon"')===2&&is_file(dirname(__DIR__).'/public/assets/favicon.svg'),'Favicon ausente');
