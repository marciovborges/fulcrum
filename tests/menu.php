<?php
declare(strict_types=1);
require __DIR__.'/../bootstrap/iniciar.php';
use Fulcrum\Nucleo\Menu;
$g=Menu::grupos(false,false,false,true);
$h=Menu::html($g,'/financeiro',['natureza'=>'RECEITA']);
if(isset($g['Administração'])||isset($g['Plataforma SaaS'])||!str_contains($h,'<details class="menu-modulo" open>')||!str_contains($h,'href="/financeiro?natureza=RECEITA" aria-current="page"')||substr_count($h,'aria-current="page"')!==1||Menu::secaoAdmin('editar_empresa')!=='empresas'||Menu::secaoSaas('estado_plano')!=='planos')throw new RuntimeException('Falha no menu');
echo "OK: navegação hierárquica\n";
$g=Menu::grupos(false,false,false,true,true,false,false);
if(isset($g['Comercial'])||isset($g['Contratos']['Novo contrato'])||isset($g['Contratos']['Indicadores financeiros'])||!isset($g['Cadastros']['Feriados']))throw new RuntimeException('Permissões do menu de contratos');
$g=Menu::grupos(false,false,false,true,true,true,true);
if(isset($g['Contratos']['Novo contrato'])||!isset($g['Contratos']['Indicadores financeiros'])||!Menu::ativo('/comercial/contratos?secao=consulta','/comercial/contratos',[]))throw new RuntimeException('Navegação de contratos');
echo "OK: menu de contratos e permissões\n";

putenv('PROVENTUS_HABILITADO=false');
if(!isset(Menu::grupos(true,false,false,false)['Plataforma SaaS']['Planos comerciais']))throw new RuntimeException('Menu legado indisponivel');
putenv('PROVENTUS_HABILITADO=true');
$g=Menu::grupos(true,false,false,false);
if(isset($g['Plataforma SaaS'])||isset(Menu::grupos(false,false,false,false)['Plataforma SaaS']))throw new RuntimeException('Menu externo incorreto');
putenv('PROVENTUS_HABILITADO');

foreach(['','TRUE','1','sim','false'] as $valor){putenv('PROVENTUS_HABILITADO='.$valor);if(\Fulcrum\Nucleo\PlataformaExterna::habilitada())throw new RuntimeException('Ativacao implicita indevida');}
putenv('PROVENTUS_HABILITADO=true');
if(!\Fulcrum\Nucleo\PlataformaExterna::habilitada())throw new RuntimeException('Ativacao explicita falhou');
$h=Menu::html(Menu::grupos(true,false,false,false),'/',[]);
if(str_contains($h,'Plataforma SaaS')||str_contains($h,'Acessar Proventus')||str_contains($h,'proventus.mxminformatica.com.br')||str_contains($h,'href="/plataforma'))throw new RuntimeException('Links SaaS legados expostos');
putenv('PROVENTUS_HABILITADO=false');
if(\Fulcrum\Nucleo\PlataformaExterna::habilitada()||!isset(Menu::grupos(true,false,false,false)['Plataforma SaaS']['Planos comerciais'])||isset(Menu::grupos(false,false,false,false)['Plataforma SaaS']))throw new RuntimeException('Reversao falhou');
putenv('PROVENTUS_HABILITADO');
echo "OK: ativacao explicita e reversao SaaS\n";

$g=Menu::grupos(false,false,false,false,false,false,false,true);
if(isset($g['Itens'])||!isset($g['Cadastros']['Produtos'],$g['Cadastros']['Serviços'],$g['Cadastros']['Grupos de produtos'],$g['Cadastros']['Grupos de serviços'],$g['Cadastros']['Unidades de medida'],$g['Cadastros']['Tabelas de preços'],$g['Estoque']['Locais de estoque'],$g['Estoque']['Posição de estoque']))throw new RuntimeException('Navegação de estoque incompleta');
$g=Menu::grupos(false,false,false,false);
if(isset($g['Estoque'])||isset($g['Cadastros']['Produtos']))throw new RuntimeException('Estoque sem autorização');
echo "OK: reorganização de estoque e cadastros\n";

$g=Menu::grupos(false,false,false,false,false,false,false,false,true);
if(($g['Vendas']['PDV']??null)!=='/vendas?secao=pdv'||isset($g['Vendas']['Gestão de caixa']))throw new RuntimeException('Menu PDV incorreto');
foreach([[],['secao'=>'pdv']] as $query){$h=Menu::html($g,'/vendas',$query);if(substr_count($h,'aria-current="page"')!==1)throw new RuntimeException('Seleção de vendas ambígua');}
if(isset(Menu::grupos(false,false,false,false)['Vendas']))throw new RuntimeException('Vendas sem autorização');
echo "OK: menu PDV e seleção ativa\n";

$g=Menu::grupos(false,false,false,false,false,false,false,true,false,false,false,true);
foreach(['Ajustes de estoque'=>'ajustes','Inventários'=>'inventarios','Movimentações'=>'movimentacoes','Transferências'=>'transferencias'] as $rotulo=>$secao){
 if(($g['Estoque'][$rotulo]??null)!=='/estoque/consulta?secao='.$secao)throw new RuntimeException('Operação de estoque ausente');
 if(substr_count(Menu::html($g,'/estoque/consulta',['secao'=>$secao]),'aria-current="page"')!==1)throw new RuntimeException('Seleção de estoque ambígua');
 if(isset(Menu::grupos(false,false,false,false,false,false,false,true)['Estoque'][$rotulo]))throw new RuntimeException('Operação sem autorização');
}
echo "OK: submenus operacionais de estoque\n";

$g=Menu::grupos(true,true,true,true,true,true,true,true,true,true,true,true);
$normalizar=static fn(string $s):string=>strtr(mb_strtolower($s,'UTF-8'),['á'=>'a','ã'=>'a','â'=>'a','é'=>'e','ê'=>'e','í'=>'i','ó'=>'o','ô'=>'o','õ'=>'o','ú'=>'u','ç'=>'c']);
foreach(array_merge([array_keys($g)],array_map('array_keys',array_values($g))) as $nomes){
 $ordenados=$nomes;usort($ordenados,static fn($a,$b)=>strnatcmp($normalizar($a),$normalizar($b))?:strcmp($a,$b));
 if($nomes!==$ordenados)throw new RuntimeException('Ordem alfabetica incorreta');
}
foreach($g as $links)foreach($links as $url){
 parse_str((string)parse_url($url,PHP_URL_QUERY),$query);
 if(substr_count(Menu::html($g,(string)parse_url($url,PHP_URL_PATH),$query),'aria-current="page"')!==1)throw new RuntimeException('Selecao ambigua: '.$url);
}
echo "OK: ordenacao e selecao exclusiva de todos os menus\n";
