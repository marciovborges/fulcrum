<?php
declare(strict_types=1);
namespace Fulcrum\Nucleo;
use Fulcrum\Modulos\Financeiro\Servicos\CadastrosBasicos;
final class Menu {
 public const ADMIN=[
 'usuarios'=>['Usuários',['usuario','editar_usuario'],['Usuários']],
 'organizacoes'=>['Organizações',['organizacao','editar_organizacao'],['Organizações']],
 'vinculos_organizacoes'=>['Vínculos de organizações',['vinculo_organizacao'],['Vínculos de organizações']],
 'empresas'=>['Empresas',['empresa','editar_empresa','estado_empresa'],['Empresas']],
 'perfis'=>['Perfis e permissões',['perfil','editar_perfil','permissao'],['Perfis','Permissões']],
 'vinculos_empresas'=>['Vínculos de empresas',['vinculo_empresa','vinculo_perfil'],['Vínculos de empresas','Vínculos de perfis']]
 ];
 public const SAAS=['organizacoes'=>'Organizações','planos'=>'Planos comerciais','assinaturas'=>'Assinaturas'];
 public static function secaoAdmin(string $acao): string {
  foreach(self::ADMIN as $k=>$v)if(in_array($acao,$v[1],true))return $k;
  return '';
 }
 public static function secaoSaas(string $acao): string {
  return match($acao){'plano','estado_plano'=>'planos','assinatura','estado_assinatura'=>'assinaturas','estado_organizacao','personalizar_organizacao'=>'organizacoes',default=>''};
 }
 public static function grupos(bool $plataforma,bool $admin,bool $cad,bool $fin,bool $comercial=false,bool $comercialEditar=false,bool $comercialFinanceiro=false,bool $estoque=false,bool $vendas=false,bool $formas=false,bool $caixas=false,bool $movimentar=false): array {
  $g=[];
  if(Ambiente::obter('PROVENTUS_HABILITADO','false')!=='true')foreach(self::ADMIN as $k=>$v)if(in_array($k,['usuarios','organizacoes','vinculos_organizacoes'],true)?$plataforma:$admin)$g['Administração'][$v[0]]='/administracao?secao='.$k;
  if($admin){$g['Cadastros']['Usuários']='/cadastros/usuarios';$g['Configurações']['Modelos de perfis']='/cadastros/usuarios?modelos=0';$g['Configurações']['Auditoria administrativa']='/cadastros/usuarios?auditoria=1';}
  if($cad)foreach(CadastrosBasicos::TIPOS as $k=>$v)$g['Cadastros'][$v[0]]='/cadastros?tipo='.$k;
  if($fin){
   $g['Financeiro']=['Contas a pagar'=>'/financeiro?natureza=DESPESA','Contas a receber'=>'/financeiro?natureza=RECEITA','Disponibilidades'=>'/financeiro/disponibilidades','Fluxo de caixa'=>'/financeiro/fluxo','Extrato financeiro'=>'/financeiro/extrato','Conciliação bancária'=>'/financeiro/conciliacao','Fechamento contábil'=>'/financeiro/fechamento','Transferências financeiras'=>'/financeiro/transferencias'];
   $g['Relatórios']=['Resultado por competência'=>'/relatorios'];
  }
  if($comercial){
   $g['Cadastros']['Feriados']='/comercial/contratos?secao=feriados';
   $g['Contratos']=['Consultar contratos'=>'/comercial/contratos?secao=consulta','Indicadores comerciais'=>'/comercial/contratos?secao=comerciais'];

   if($comercialFinanceiro)$g['Contratos']['Indicadores financeiros']='/comercial/contratos?secao=financeiros';
  }
  if($formas)$g['Cadastros']['Formas de pagamento']='/cadastros/formas-pagamento';
  if($vendas)$g['Vendas']=['Consultar e criar vendas'=>'/vendas?secao=consulta','PDV'=>'/vendas?secao=pdv','Vendas realizadas'=>'/vendas?secao=realizadas','Vendas em andamento'=>'/vendas?secao=rascunhos','Vendas canceladas'=>'/vendas?secao=canceladas'];
  if($vendas&&$caixas)$g['Vendas']['Gestão de caixa']='/vendas/caixas';
  if($estoque){
   foreach(['Produtos'=>'produtos','Serviços'=>'servicos','Grupos de produtos'=>'grupos','Grupos de serviços'=>'grupos_servicos','Unidades de medida'=>'unidades','Tabelas de preços'=>'tabelas_precos'] as $rotulo=>$secao)$g['Cadastros'][$rotulo]='/estoque/consulta?secao='.$secao;
   $g['Estoque']=['Locais de estoque'=>'/estoque/consulta?secao=locais','Posição de estoque'=>'/estoque/consulta?secao=posicao'];
   if($movimentar)foreach(['Ajustes de estoque'=>'ajustes','Inventários'=>'inventarios','Movimentações'=>'movimentacoes','Transferências'=>'transferencias'] as $rotulo=>$secao)$g['Estoque'][$rotulo]='/estoque/consulta?secao='.$secao;
  }
  if($plataforma&&!PlataformaExterna::habilitada()){
   foreach(self::SAAS as $k=>$v)$g['Plataforma SaaS'][$v]='/plataforma?secao='.$k;
   $g['Plataforma SaaS']+=['Provisionamento'=>'/plataforma/provisionamento','Auditoria'=>'/plataforma/auditoria'];
  }
  return self::ordenar($g);
 }
 private static function ordenar(array $grupos): array {
  $comparar=static function(string $a,string $b):int {
   $normalizar=static fn(string $v):string=>strtr(mb_strtolower($v,'UTF-8'),['á'=>'a','à'=>'a','â'=>'a','ã'=>'a','ä'=>'a','é'=>'e','ê'=>'e','è'=>'e','í'=>'i','ì'=>'i','ó'=>'o','ô'=>'o','õ'=>'o','ò'=>'o','ú'=>'u','ü'=>'u','ù'=>'u','ç'=>'c']);
   return strnatcmp($normalizar($a),$normalizar($b))?:strcmp($a,$b);
  };
  uksort($grupos,$comparar);
  foreach($grupos as &$links)uksort($links,$comparar);
  unset($links);
  return $grupos;
 }
 public static function ativo(string $url,string $path,array $query): bool {
  if(parse_url($url,PHP_URL_PATH)!==$path)return false;
  parse_str((string)parse_url($url,PHP_URL_QUERY),$q);
  if($path==='/cadastros/usuarios'){
   if(isset($q['modelos']))return isset($query['modelos'])&&!isset($query['auditoria']);
   if(isset($q['auditoria']))return isset($query['auditoria']);
   return !isset($query['modelos'])&&!isset($query['auditoria']);
  }
  foreach($q as $k=>$v)if(($query[$k]??($k==='natureza'?'DESPESA':($k==='secao'&&in_array($path,['/comercial/contratos','/vendas'],true)?'consulta':null)))!==$v)return false;
  return true;
 }
 private static function icone(string $nome): string {
  $path=match($nome){
   'Visão geral'=>'<path d="M3 10l9-7 9 7v10H3z"/><path d="M9 20v-7h6v7"/>',
   'Administração'=>'<circle cx="12" cy="8" r="3"/><path d="M5 21v-3a7 7 0 0114 0v3"/>',
   'Configurações'=>'<circle cx="12" cy="12" r="3"/><path d="M12 2v4m0 12v4M2 12h4m12 0h4M5 5l3 3m8 8l3 3M19 5l-3 3m-8 8l-3 3"/>',
   'Cadastros'=>'<path d="M3 7h7l2 2h9v11H3z"/>',
   'Financeiro'=>'<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M21 10h-6v4h6"/>',
   'Contratos'=>'<rect x="3" y="7" width="18" height="14" rx="2"/><path d="M8 7V3h8v4"/>',
   'Relatórios'=>'<path d="M4 20V10m5 10V4m5 16v-7m5 7V7"/>',
   default=>'<rect x="3" y="3" width="18" height="7" rx="2"/><rect x="3" y="14" width="18" height="7" rx="2"/><path d="M7 6.5h1m-1 11h1"/>'
  };
  return '<svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">'.$path.'</svg>';
 }
 public static function renderizar(): string {
  $p=$a=$c=$f=$com=$ce=$cf=$est=$ven=$formas=$caixas=$movimentar=false;$comIds=$finIds=[];
  try{
   $db=BancoDados::central();$u=(int)$_SESSION['usuario_id'];$o=(int)($_SESSION['organizacao_id']??0);
   $p=Permissoes::plataforma($db,$u);$a=Permissoes::organizacao($db,$u,$o);
   if($o){
    if(Ambiente::obter('VENDAS_HABILITADAS','false')==='true')try{[, $emp]=CadastrosBasicos::contexto($db,$u,$o,'vendas.editar');$ven=(bool)$emp;foreach($emp as $x)if(Permissoes::empresa($db,$u,$o,(int)$x['id'],'financeiro.editar')){$caixas=true;break;}}catch(\Throwable $e){}
    if(Ambiente::obter('VENDAS_HABILITADAS','false')==='true')try{[, $emp]=CadastrosBasicos::contexto($db,$u,$o,'cadastros.editar');foreach($emp as $x)if(Permissoes::empresa($db,$u,$o,(int)$x['id'],'financeiro.editar')){$formas=true;break;}}catch(\Throwable $e){}
    if(Ambiente::obter('ESTOQUE_HABILITADO','false')==='true')try{[, $emp]=CadastrosBasicos::contexto($db,$u,$o,'estoque.consultar');$est=(bool)$emp;foreach($emp as $x)if(Permissoes::empresa($db,$u,$o,(int)$x['id'],'estoque.movimentar')||$a){$movimentar=true;break;}}catch(\Throwable $e){}
    try{[, $emp]=CadastrosBasicos::contexto($db,$u,$o,'comercial.consultar');$com=(bool)$emp;$comIds=array_column($emp,'id');}catch(\Throwable $e){}
    try{[, $emp]=CadastrosBasicos::contexto($db,$u,$o,'cadastros.consultar');$c=(bool)$emp;}catch(\Throwable $e){}
    try{[, $emp]=CadastrosBasicos::contexto($db,$u,$o,'financeiro.consultar');$f=(bool)$emp;$finIds=array_column($emp,'id');}catch(\Throwable $e){}
    try{[, $emp]=CadastrosBasicos::contexto($db,$u,$o,'comercial.editar');$ce=(bool)array_intersect($comIds,array_column($emp,'id'));}catch(\Throwable $e){}
    $cf=(bool)array_intersect($comIds,$finIds);
   }
  }catch(\Throwable $e){error_log('[Fulcrum] Falha ao montar menu');}
  $path=(string)parse_url($_SERVER['REQUEST_URI']??'/',PHP_URL_PATH);
  $esc=static fn($s)=>htmlspecialchars($s,ENT_QUOTES,'UTF-8');
  return self::html(self::grupos($p,$a,$c,$f,$com,$ce,$cf,$est,$ven,$formas,$caixas,$movimentar),$path,$_GET);
 }
 public static function html(array $grupos,string $path,array $query): string {
  $esc=static fn($s)=>htmlspecialchars($s,ENT_QUOTES,'UTF-8');
  $h='<a class="menu-raiz" href="/"'.($path==='/'?' aria-current="page"':'').'>'.self::icone('Visão geral').'<span class="menu-texto">Visão geral</span></a>';
  foreach(self::ordenar($grupos) as $nome=>$links){
   $open=false;$sub='';
   foreach($links as $rotulo=>$url){$at=self::ativo($url,$path,$query);$open=$open||$at;$sub.='<a href="'.$esc($url).'"'.($at?' aria-current="page"':'').'>'.$esc($rotulo).'</a>';}
   $h.='<details class="menu-modulo"'.($open?' open':'').'><summary>'.self::icone($nome).'<span class="menu-texto">'.$esc($nome).'</span></summary><div class="menu-subitens">'.$sub.'</div></details>';
  }
  return $h;
 }
}
