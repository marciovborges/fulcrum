<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Administracao\Servicos;
use PDO;
use DomainException;
use Fulcrum\Nucleo\{ContextoEmpresa,Permissoes};
final class AuditoriaAdministrativa {
 public const ACOES=['perfil.operacional.salvar','permissoes.individual','usuario.operacional.vincular','usuario.operacional.desvincular'];
 public static function consultar(PDO $c,int $u,int $o,string $acao='',int $autor=0,string $inicio='',string $fim='',int $antes=0,int $empresa=0,int $alvo=0):array {
  if(!Permissoes::organizacao($c,$u,$o))throw new DomainException('Acesso negado.');
  if($autor<0||$antes<0||$empresa<0||$alvo<0||($acao!==''&&!in_array($acao,self::ACOES,true)))throw new DomainException('Filtro inválido.');
  foreach([$inicio,$fim] as $d)if($d!==''&&(!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$d)||!checkdate((int)substr($d,5,2),(int)substr($d,8,2),(int)substr($d,0,4))))throw new DomainException('Data inválida.');
  if($inicio!==''&&$fim!==''&&$inicio>$fim)throw new DomainException('Período inválido.');
  $db=ContextoEmpresa::banco($c,$u,$o);
  $sql='SELECT id,usuario_id,acao,detalhes,criado_em FROM auditoria WHERE acao IN (?,?,?,?)';$args=self::ACOES;
  foreach([[$acao,'acao=?'],[$autor,'usuario_id=?'],[$inicio,'criado_em>=?'],[$fim,'criado_em<=?'],[$antes,'id<?']] as [$v,$cond])if($v!==''&&$v!==0){$sql.=' AND '.$cond;$args[]=$cond==='criado_em<=?'?$v.' 23:59:59':$v;}
  // Registros históricos podem conter objetos, listas ou texto não JSON.
  foreach([[$empresa,'empresa',1],[$alvo,'usuario',0]] as [$id,$campo,$indice]){
   if($id===0)continue;
   $json="CASE WHEN JSON_VALID(detalhes) THEN detalhes ELSE '{}' END";
   $sql.=" AND (JSON_UNQUOTE(JSON_EXTRACT($json, '$.".$campo."'))=? OR (acao='usuario.operacional.vincular' AND JSON_UNQUOTE(JSON_EXTRACT($json, '$[".$indice."]'))=?))";
   $args[]=(string)$id;$args[]=(string)$id;
  }
  $q=$db->prepare($sql.' ORDER BY id DESC LIMIT 100');$q->execute($args);return $q->fetchAll(PDO::FETCH_ASSOC);
 }
}
