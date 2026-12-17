<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Administracao\Servicos;
use PDO;
use DomainException;
use Fulcrum\Nucleo\{Ambiente,ContextoEmpresa,Permissoes};
final class PermissoesIndividuais {
 public const CATALOGO=[
  'Cadastros'=>['cadastros.consultar'=>'Consultar cadastros','cadastros.editar'=>'Editar cadastros'],
  'Contratos'=>['comercial.consultar'=>'Consultar contratos','comercial.editar'=>'Editar contratos','comercial.cobrar'=>'Gerar cobranças contratuais'],
  'Estoque'=>['estoque.consultar'=>'Consultar estoque','estoque.editar'=>'Editar cadastros de estoque','estoque.movimentar'=>'Movimentar estoque','estoque.configurar'=>'Configurar estoque'],
  'Financeiro'=>['financeiro.consultar'=>'Consultar financeiro','financeiro.editar'=>'Editar financeiro'],
  'Vendas'=>['vendas.editar'=>'Gerenciar vendas','vendas.descontar'=>'Conceder descontos']
 ];
 private static function contexto(PDO $c,int $u,int $o,int $alvo,int $e):PDO {
  if(Ambiente::obter('PERMISSOES_INDIVIDUAIS_HABILITADAS','false')!=='true'||!Permissoes::organizacao($c,$u,$o))throw new DomainException('Acesso indisponível.');
  if(Permissoes::organizacao($c,$alvo,$o))throw new DomainException('Administrador de organização não pode ser restringido por esta matriz.');
  $q=$c->prepare('SELECT 1 FROM usuarios_organizacoes v JOIN usuarios u ON u.id=v.usuario_id WHERE v.organizacao_id=? AND v.usuario_id=? AND v.ativo=1 AND v.administrador=0 AND u.ativo=1');$q->execute([$o,$alvo]);if(!$q->fetchColumn())throw new DomainException('Usuário operacional indisponível.');
  $db=ContextoEmpresa::banco($c,$u,$o);
  $s=$db->prepare('SELECT 1 FROM usuarios_empresas v JOIN empresas e ON e.id=v.empresa_id WHERE v.usuario_id=? AND v.empresa_id=? AND v.ativo=1 AND e.ativa=1');$s->execute([$alvo,$e]);
  if(!$s->fetchColumn())throw new DomainException('Vínculo indisponível.');
  return $db;
 }
 public static function consultar(PDO $c,int $u,int $o,int $alvo,int $e):array {
  $db=self::contexto($c,$u,$o,$alvo,$e);
  $s=$db->prepare('SELECT permissao,permitir FROM usuarios_empresas_permissoes WHERE usuario_id=? AND empresa_id=?');$s->execute([$alvo,$e]);$individual=$s->fetchAll(PDO::FETCH_KEY_PAIR);
  $s=$db->prepare('SELECT DISTINCT pp.permissao FROM usuarios_empresas_perfis p JOIN perfis_permissoes pp ON pp.perfil_id=p.perfil_id WHERE p.usuario_id=? AND p.empresa_id=?');$s->execute([$alvo,$e]);$herdadas=$s->fetchAll(PDO::FETCH_COLUMN);
  $r=[];foreach(self::CATALOGO as $grupo=>$acoes)foreach($acoes as $p=>$nome){$estado=array_key_exists($p,$individual)?((int)$individual[$p]===1?'PERMITIR':'NEGAR'):'HERDAR';$r[$grupo][$p]=['nome'=>$nome,'estado'=>$estado,'efetiva'=>$estado==='PERMITIR'||($estado==='HERDAR'&&in_array($p,$herdadas,true))];}return $r;
 }
 public static function salvar(PDO $c,int $u,int $o,int $alvo,int $e,array $estados):void {
  $validas=[];foreach(self::CATALOGO as $acoes)$validas+=$acoes;
  foreach($estados as $p=>$estado)if(!isset($validas[$p])||!in_array($estado,['HERDAR','PERMITIR','NEGAR'],true))throw new DomainException('Permissão inválida.');
  $db=null;$c->beginTransaction();
  try{
   Limites::bloquear($c,$o);
   $db=self::contexto($c,$u,$o,$alvo,$e);$db->beginTransaction();
   $s=$db->prepare('SELECT v.ativo FROM usuarios_empresas v JOIN empresas e ON e.id=v.empresa_id WHERE v.usuario_id=? AND v.empresa_id=? AND e.ativa=1 FOR UPDATE');$s->execute([$alvo,$e]);if((int)$s->fetchColumn()!==1)throw new DomainException('Vínculo indisponível.');
   $q=$db->prepare('SELECT permissao,permitir FROM usuarios_empresas_permissoes WHERE usuario_id=? AND empresa_id=?');$q->execute([$alvo,$e]);$anteriores=$q->fetchAll(PDO::FETCH_KEY_PAIR);
   foreach($estados as $p=>$estado){
    $antes=array_key_exists($p,$anteriores)?((int)$anteriores[$p]===1?'PERMITIR':'NEGAR'):'HERDAR';
    if($antes===$estado)continue;
    if($estado==='HERDAR')$db->prepare('DELETE FROM usuarios_empresas_permissoes WHERE usuario_id=? AND empresa_id=? AND permissao=?')->execute([$alvo,$e,$p]);
    else $db->prepare('INSERT INTO usuarios_empresas_permissoes(usuario_id,empresa_id,permissao,permitir) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE permitir=VALUES(permitir)')->execute([$alvo,$e,$p,(int)($estado==='PERMITIR')]);
    Permissoes::auditar($db,$u,'permissoes.individual',json_encode(['usuario'=>$alvo,'empresa'=>$e,'permissao'=>$p,'antes'=>$antes,'depois'=>$estado],JSON_THROW_ON_ERROR));
   }
   $db->commit();$c->commit();
  }catch(\Throwable $x){if($db!==null&&$db->inTransaction())$db->rollBack();if($c->inTransaction())$c->rollBack();throw $x;}
 }
}
