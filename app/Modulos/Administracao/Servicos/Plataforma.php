<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Administracao\Servicos;
use PDO;
use DomainException;
use Fulcrum\Nucleo\Permissoes;
final class Plataforma {
 public static function consultar(PDO $db,int $u):array {
  if(!Permissoes::plataforma($db,$u))throw new DomainException('Acesso restrito à administração da plataforma.');
  return ['organizacoes'=>$db->query('SELECT id,nome,nome_exibicao,identificador,ativa FROM organizacoes ORDER BY nome,id')->fetchAll(PDO::FETCH_ASSOC),'planos'=>$db->query('SELECT id,nome,limite_empresas,limite_usuarios,mensalidade,ativo FROM planos ORDER BY nome,id')->fetchAll(PDO::FETCH_ASSOC),'assinaturas'=>$db->query('SELECT a.id,o.nome organizacao,p.nome plano,a.inicio,a.fim,a.estado FROM assinaturas a JOIN organizacoes o ON o.id=a.organizacao_id JOIN planos p ON p.id=a.plano_id ORDER BY a.id DESC LIMIT 200')->fetchAll(PDO::FETCH_ASSOC)];
 }

 public static function salvar(PDO $db,int $u,array $d):void {
  if(!Permissoes::plataforma($db,$u))throw new DomainException('Acesso restrito.');
  $inteiro=static function($v,int $min=1):int{$i=filter_var($v,FILTER_VALIDATE_INT,['options'=>['min_range'=>$min,'max_range'=>2147483647]]);if($i===false)throw new DomainException('Identificador ou limite inválido.');return $i;};
  $data=static function($v):string{if(!is_string($v))throw new DomainException('Data inválida.');$dt=\DateTimeImmutable::createFromFormat('!Y-m-d',$v);if(!$dt||$dt->format('Y-m-d')!==$v||$v<'1000-01-01')throw new DomainException('Data inválida.');return $v;};
  $acao=$d['acao']??'';$db->beginTransaction();
  try{
   if($acao==='plano'){
    $nome=is_string($d['nome']??null)?trim($d['nome']):'';$valor=$d['mensalidade']??null;
    if($nome===''||mb_strlen($nome)>120||!is_string($valor)||!preg_match('/^\d{1,13}(?:\.\d{1,2})?$/D',$valor))throw new DomainException('Nome ou mensalidade inválida.');
    $e=$inteiro($d['limite_empresas']??null);$us=$inteiro($d['limite_usuarios']??null);
    $db->prepare('INSERT INTO planos(nome,limite_empresas,limite_usuarios,mensalidade) VALUES(?,?,?,?)')->execute([$nome,$e,$us,$valor]);$id=(int)$db->lastInsertId();
   }elseif($acao==='personalizar_organizacao'){
    $id=$inteiro($d['id']??null);$nome=$d['nome_exibicao']??null;if(!is_string($nome)||mb_strlen(trim($nome))>120)throw new DomainException('Nome de exibição inválido.');
    $q=$db->prepare('SELECT id FROM organizacoes WHERE id=? FOR UPDATE');$q->execute([$id]);if(!$q->fetchColumn())throw new DomainException('Organização inexistente.');
    $db->prepare('UPDATE organizacoes SET nome_exibicao=? WHERE id=?')->execute([trim($nome)===''?null:trim($nome),$id]);
   }elseif($acao==='estado_organizacao'){
    $id=$inteiro($d['id']??null);$estado=$d['ativo']??null;if(!in_array($estado,['0','1'],true))throw new DomainException('Estado inválido.');
    $q=$db->prepare('SELECT id FROM organizacoes WHERE id=? FOR UPDATE');$q->execute([$id]);if(!$q->fetchColumn())throw new DomainException('Organização inexistente.');
    $db->prepare('UPDATE organizacoes SET ativa=? WHERE id=?')->execute([$estado,$id]);
   }elseif($acao==='estado_plano'){
    $id=$inteiro($d['id']??null);$estado=$d['ativo']??null;if(!in_array($estado,['0','1'],true))throw new DomainException('Estado inválido.');
    $q=$db->prepare('SELECT id FROM planos WHERE id=? FOR UPDATE');$q->execute([$id]);if(!$q->fetchColumn())throw new DomainException('Plano inexistente.');
    $db->prepare('UPDATE planos SET ativo=? WHERE id=?')->execute([$estado,$id]);
   }elseif($acao==='assinatura'){
    $org=$inteiro($d['organizacao_id']??null);$plano=$inteiro($d['plano_id']??null);$inicio=$data($d['inicio']??null);$fim=($d['fim']??'')===''?null:$data($d['fim']);
    if($fim!==null&&$fim<$inicio)throw new DomainException('Vigência inválida.');
    $q=$db->prepare('SELECT id FROM organizacoes WHERE id=? FOR UPDATE');$q->execute([$org]);if(!$q->fetchColumn())throw new DomainException('Organização inexistente.');
    $q=$db->prepare('SELECT id FROM planos WHERE id=? AND ativo=1 FOR UPDATE');$q->execute([$plano]);if(!$q->fetchColumn())throw new DomainException('Plano indisponível.');
    $q=$db->prepare("SELECT id FROM assinaturas WHERE organizacao_id=? AND estado IN ('ATIVA','SUSPENSA') AND inicio<=? AND (fim IS NULL OR fim>=?)");$q->execute([$org,$fim??'9999-12-31',$inicio]);if($q->fetchColumn())throw new DomainException('Existe assinatura com vigência sobreposta.');
    $db->prepare('INSERT INTO assinaturas(organizacao_id,plano_id,inicio,fim) VALUES(?,?,?,?)')->execute([$org,$plano,$inicio,$fim]);$id=(int)$db->lastInsertId();
   }elseif($acao==='estado_assinatura'){
    $id=$inteiro($d['id']??null);$estado=$d['estado']??null;if(!in_array($estado,['ATIVA','SUSPENSA','ENCERRADA'],true))throw new DomainException('Estado inválido.');
    $q=$db->prepare('SELECT estado FROM assinaturas WHERE id=? FOR UPDATE');$q->execute([$id]);$anterior=$q->fetchColumn();if(!$anterior||$anterior==='ENCERRADA')throw new DomainException('Assinatura inexistente ou encerrada.');
    $db->prepare('UPDATE assinaturas SET estado=? WHERE id=?')->execute([$estado,$id]);
   }else throw new DomainException('Operação inválida.');
   Permissoes::auditar($db,$u,'plataforma.'.$acao,'id='.$id);$db->commit();
  }catch(\Throwable $x){if($db->inTransaction())$db->rollBack();throw $x;}
 }
}
