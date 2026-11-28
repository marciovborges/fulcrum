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
 public static function grupos(bool $plataforma,bool $admin,bool $cad,bool $fin): array {
  $g=[];
  foreach(self::ADMIN as $k=>$v)if(in_array($k,['usuarios','organizacoes','vinculos_organizacoes'],true)?$plataforma:$admin)$g['Administração'][$v[0]]='/administracao?secao='.$k;
  if($cad)foreach(CadastrosBasicos::TIPOS as $k=>$v)$g['Cadastros'][$v[0]]='/cadastros?tipo='.$k;
  if($fin){
   $g['Financeiro']=['Contas a pagar'=>'/financeiro?natureza=DESPESA','Contas a receber'=>'/financeiro?natureza=RECEITA','Disponibilidades'=>'/financeiro/disponibilidades','Fluxo de caixa'=>'/financeiro/fluxo','Extrato financeiro'=>'/financeiro/extrato','Conciliação bancária'=>'/financeiro/conciliacao'];
   $g['Relatórios']=['Resultado por competência'=>'/relatorios'];
  }
  if($plataforma){
   foreach(self::SAAS as $k=>$v)$g['Plataforma SaaS'][$v]='/plataforma?secao='.$k;
   $g['Plataforma SaaS']+=['Provisionamento'=>'/plataforma/provisionamento','Auditoria'=>'/plataforma/auditoria'];
  }
  return $g;
 }
 public static function ativo(string $url,string $path,array $query): bool {
  if(parse_url($url,PHP_URL_PATH)!==$path)return false;
  parse_str((string)parse_url($url,PHP_URL_QUERY),$q);
  foreach($q as $k=>$v)if(($query[$k]??($k==='natureza'?'DESPESA':null))!==$v)return false;
  return true;
 }
 public static function renderizar(): string {
  $p=$a=$c=$f=false;
  try{
   $db=BancoDados::central();$u=(int)$_SESSION['usuario_id'];$o=(int)($_SESSION['organizacao_id']??0);
   $p=Permissoes::plataforma($db,$u);$a=Permissoes::organizacao($db,$u,$o);
   if($o){
    try{[, $emp]=CadastrosBasicos::contexto($db,$u,$o,'cadastros.consultar');$c=(bool)$emp;}catch(\Throwable $e){}
    try{[, $emp]=CadastrosBasicos::contexto($db,$u,$o,'financeiro.consultar');$f=(bool)$emp;}catch(\Throwable $e){}
   }
  }catch(\Throwable $e){error_log('[Fulcrum] Falha ao montar menu');}
  $path=(string)parse_url($_SERVER['REQUEST_URI']??'/',PHP_URL_PATH);
  $esc=static fn($s)=>htmlspecialchars($s,ENT_QUOTES,'UTF-8');
  $h='<a href="/"'.($path==='/'?' aria-current="page"':'').'>Visão geral</a>';
  foreach(self::grupos($p,$a,$c,$f) as $nome=>$links){
   $open=false;$sub='';
   foreach($links as $rotulo=>$url){$at=self::ativo($url,$path,$_GET);$open=$open||$at;$sub.='<a href="'.$esc($url).'"'.($at?' aria-current="page"':'').'>'.$esc($rotulo).'</a>';}
   $h.='<details class="menu-modulo"'.($open?' open':'').'><summary>'.$esc($nome).'</summary><div class="menu-subitens">'.$sub.'</div></details>';
  }
  return $h;
 }
}
