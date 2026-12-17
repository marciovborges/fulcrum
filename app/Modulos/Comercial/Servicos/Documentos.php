<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Comercial\Servicos;
use PDO;
use DomainException;
use Fulcrum\Nucleo\Permissoes;
final class Documentos {
    public static function anexar(PDO $central,int $u,int $org,int $empresa,int $contrato,array $arquivo,string $tipo,string $descricao):int {
        $db=Contratos::contexto($central,$u,$org,$empresa,'comercial.editar');
        $preparado=self::preparar($arquivo,$tipo,$descricao);
        $db->beginTransaction();
        try{
            $id=self::inserirNaTransacao($db,$u,$empresa,$contrato,$preparado);
            $db->commit();return $id;
        }catch(\Throwable $x){if($db->inTransaction())$db->rollBack();throw $x;}
    }
    public static function opcional(array $arquivo,array $dados):?array {
        if(!$arquivo||($arquivo['error']??null)===UPLOAD_ERR_NO_FILE)return null;
        return self::preparar($arquivo,(string)($dados['anexo_tipo']??'CONTRATO'),(string)($dados['anexo_descricao']??''));
    }
    private static function preparar(array $arquivo,string $tipo,string $descricao):array {
        $descricao=trim($descricao);
        if(!in_array($tipo,['CONTRATO','ADITIVO','PROPOSTA','RENOVACAO','DISTRATO','OUTRO'],true)||$descricao===''||mb_strlen($descricao)>180)throw new DomainException('Classificação inválida.');
        $tmp=$arquivo['tmp_name']??'';
        if(($arquivo['error']??null)!==UPLOAD_ERR_OK||!is_string($tmp)||!is_uploaded_file($tmp))throw new DomainException('Upload inválido.');
        $n=filesize($tmp);
        if(!$n||$n>10485760)throw new DomainException('Limite de 10 MiB por documento.');
        $nome=basename(str_replace('\\','/',(string)($arquivo['name']??'')));
        if(!mb_check_encoding($nome,'UTF-8')||$nome===''||mb_strlen($nome)>255||preg_match('/[\x00-\x1f\x7f]/',$nome))throw new DomainException('Nome inválido.');
        $mime=(new \finfo(FILEINFO_MIME_TYPE))->file($tmp);
        $ext=strtolower(pathinfo($nome,PATHINFO_EXTENSION));
        if(!in_array([$ext,$mime],[['pdf','application/pdf'],['jpg','image/jpeg'],['jpeg','image/jpeg'],['png','image/png']],true))throw new DomainException('Formato não permitido.');
        $bytes=file_get_contents($tmp);
        if($bytes===false||strlen($bytes)!==$n)throw new DomainException('Falha na leitura.');
        return [$tipo,$descricao,$nome,$mime,$n,$bytes];
    }
    public static function inserirNaTransacao(PDO $db,int $u,int $empresa,int $contrato,array $preparado):int {
        if(!$db->inTransaction())throw new \LogicException('Transação obrigatória.');
        [$tipo,$descricao,$nome,$mime,$n,$bytes]=$preparado;
            $s=$db->prepare('SELECT id FROM contratos WHERE empresa_id=? AND id=? FOR UPDATE');$s->execute([$empresa,$contrato]);if(!$s->fetchColumn())throw new DomainException('Contrato indisponível.');
            $s=$db->prepare('INSERT INTO contratos_documentos(empresa_id,contrato_id,tipo,descricao,nome_original,mime,tamanho,sha256,conteudo,usuario_id) VALUES(?,?,?,?,?,?,?,?,?,?)');
            $s->execute([$empresa,$contrato,$tipo,$descricao,$nome,$mime,$n,hash('sha256',$bytes),$bytes,$u]);
            $id=(int)$db->lastInsertId();
            Permissoes::auditar($db,$u,'comercial.anexar_documento','empresa='.$empresa.' contrato='.$contrato.' documento='.$id);
        return $id;
    }
    public static function listar(PDO $central,int $u,int $org,int $empresa,int $contrato):array {
        $db=Contratos::contexto($central,$u,$org,$empresa,'comercial.consultar');
        $s=$db->prepare('SELECT id,tipo,descricao,nome_original,mime,tamanho,sha256,usuario_id,criado_em,arquivado_em FROM contratos_documentos WHERE empresa_id=? AND contrato_id=? ORDER BY id DESC LIMIT 200');$s->execute([$empresa,$contrato]);return $s->fetchAll(PDO::FETCH_ASSOC);
    }
    public static function obter(PDO $central,int $u,int $org,int $empresa,int $contrato,int $id):array {
        $db=Contratos::contexto($central,$u,$org,$empresa,'comercial.consultar');
        $s=$db->prepare('SELECT nome_original,mime,tamanho,sha256,conteudo FROM contratos_documentos WHERE empresa_id=? AND contrato_id=? AND id=?');$s->execute([$empresa,$contrato,$id]);$d=$s->fetch(PDO::FETCH_ASSOC);
        if(!$d||!hash_equals($d['sha256'],hash('sha256',$d['conteudo'])))throw new DomainException('Documento indisponível.');
        return $d;
    }

    public static function arquivar(PDO $central,int $u,int $org,int $empresa,int $contrato,int $id,bool $arquivar):void {
        $db=Contratos::contexto($central,$u,$org,$empresa,'comercial.editar');
        $db->beginTransaction();
        try{
            $q=$db->prepare('SELECT id,arquivado_em FROM contratos_documentos WHERE empresa_id=? AND contrato_id=? AND id=? FOR UPDATE');
            $q->execute([$empresa,$contrato,$id]);$d=$q->fetch(PDO::FETCH_ASSOC);
            if(!$d)throw new DomainException('Documento indisponível.');
            if(($d['arquivado_em']!==null)!==$arquivar){
                $db->prepare('UPDATE contratos_documentos SET arquivado_em='.($arquivar?'CURRENT_TIMESTAMP':'NULL').' WHERE empresa_id=? AND contrato_id=? AND id=?')->execute([$empresa,$contrato,$id]);
                Permissoes::auditar($db,$u,$arquivar?'comercial.arquivar_documento':'comercial.restaurar_documento','empresa='.$empresa.' contrato='.$contrato.' documento='.$id);
            }
            $db->commit();
        }catch(\Throwable $x){if($db->inTransaction())$db->rollBack();throw $x;}
    }
}
