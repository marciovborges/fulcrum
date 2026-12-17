<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Financeiro\Servicos;
use PDO;
use DomainException;
use Fulcrum\Nucleo\Permissoes;
final class Documentos {
    private static function consulta(PDO $central,int $u,int $org,int $empresa):PDO {
        [$db,$empresas]=CadastrosBasicos::contexto($central,$u,$org,'financeiro.consultar');
        if(!in_array($empresa,array_map('intval',array_column($empresas,'id')),true))throw new DomainException('Empresa não autorizada.');
        return $db;
    }
    public static function anexar(PDO $central,int $u,int $org,int $empresa,int $titulo,array $arquivo,string $tipo,string $descricao,?int $parcela=null,?int $baixa=null):int {
        $db=Edicao::contexto($central,$u,$org,$empresa);
        $preparado=self::preparar($arquivo,$tipo,$descricao);
        $db->beginTransaction();
        try{
            $id=self::inserirNaTransacao($db,$u,$empresa,$titulo,$preparado,$parcela,$baixa);
            $db->commit();return $id;
        }catch(\Throwable $x){if($db->inTransaction())$db->rollBack();throw $x;}
    }
    public static function opcional(array $arquivo,array $dados):?array {
        if(!$arquivo||($arquivo['error']??null)===UPLOAD_ERR_NO_FILE)return null;
        return self::preparar($arquivo,(string)($dados['anexo_tipo']??'OUTRO'),(string)($dados['anexo_descricao']??''));
    }
    private static function preparar(array $arquivo,string $tipo,string $descricao):array {
        $descricao=trim($descricao);
        if(!in_array($tipo,['NOTA_FISCAL','FATURA','BOLETO','COMPROVANTE','COBRANCA','OUTRO'],true)||$descricao===''||mb_strlen($descricao)>180)throw new DomainException('Classificação inválida.');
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
    // Uso interno: autorização e transação sob responsabilidade do chamador.
    public static function inserirNaTransacao(PDO $db,int $u,int $empresa,int $titulo,array $preparado,?int $parcela=null,?int $baixa=null):int {
        if(!$db->inTransaction())throw new \LogicException('Transação obrigatória.');
        [$tipo,$descricao,$nome,$mime,$n,$bytes]=$preparado;
            $s=$db->prepare('SELECT id FROM titulos_financeiros WHERE empresa_id=? AND id=? FOR UPDATE');$s->execute([$empresa,$titulo]);if(!$s->fetchColumn())throw new DomainException('Título indisponível.');
            if($baixa!==null&&$parcela===null)throw new DomainException('Informe a parcela da baixa.');
            if($parcela!==null){$q=$db->prepare('SELECT id FROM parcelas_financeiras WHERE empresa_id=? AND titulo_id=? AND id=? FOR UPDATE');$q->execute([$empresa,$titulo,$parcela]);if(!$q->fetchColumn())throw new DomainException('Parcela inválida.');}
            if($baixa!==null){$q=$db->prepare('SELECT id FROM baixas_financeiras WHERE empresa_id=? AND parcela_id=? AND id=? FOR UPDATE');$q->execute([$empresa,$parcela,$baixa]);if(!$q->fetchColumn())throw new DomainException('Baixa inválida.');}
            $s=$db->prepare('INSERT INTO financeiro_documentos(empresa_id,titulo_id,parcela_id,baixa_id,tipo,descricao,nome_original,mime,tamanho,sha256,conteudo,usuario_id) VALUES(?,?,?,?,?,?,?,?,?,?,?,?)');
            $s->execute([$empresa,$titulo,$parcela,$baixa,$tipo,$descricao,$nome,$mime,$n,hash('sha256',$bytes),$bytes,$u]);
            $id=(int)$db->lastInsertId();
            Permissoes::auditar($db,$u,'financeiro.anexar_documento','empresa='.$empresa.' titulo='.$titulo.' documento='.$id);
        return $id;
    }
    public static function listar(PDO $central,int $u,int $org,int $empresa,int $titulo):array {
        $db=self::consulta($central,$u,$org,$empresa);
        $s=$db->prepare('SELECT id,parcela_id,baixa_id,tipo,descricao,nome_original,mime,tamanho,sha256,usuario_id,criado_em,arquivado_em FROM financeiro_documentos WHERE empresa_id=? AND titulo_id=? ORDER BY id DESC LIMIT 200');$s->execute([$empresa,$titulo]);return $s->fetchAll(PDO::FETCH_ASSOC);
    }
    public static function obter(PDO $central,int $u,int $org,int $empresa,int $titulo,int $id):array {
        $db=self::consulta($central,$u,$org,$empresa);
        $s=$db->prepare('SELECT nome_original,mime,tamanho,sha256,conteudo FROM financeiro_documentos WHERE empresa_id=? AND titulo_id=? AND id=?');$s->execute([$empresa,$titulo,$id]);$d=$s->fetch(PDO::FETCH_ASSOC);
        if(!$d||!hash_equals($d['sha256'],hash('sha256',$d['conteudo'])))throw new DomainException('Documento indisponível.');
        return $d;
    }

    public static function arquivar(PDO $central,int $u,int $org,int $empresa,int $titulo,int $id,bool $arquivar):void {
        $db=Edicao::contexto($central,$u,$org,$empresa);
        $db->beginTransaction();
        try{
            $q=$db->prepare('SELECT id,arquivado_em FROM financeiro_documentos WHERE empresa_id=? AND titulo_id=? AND id=? FOR UPDATE');
            $q->execute([$empresa,$titulo,$id]);$d=$q->fetch(PDO::FETCH_ASSOC);
            if(!$d)throw new DomainException('Documento indisponível.');
            if(($d['arquivado_em']!==null)!==$arquivar){
                $db->prepare('UPDATE financeiro_documentos SET arquivado_em='.($arquivar?'CURRENT_TIMESTAMP':'NULL').' WHERE empresa_id=? AND titulo_id=? AND id=?')->execute([$empresa,$titulo,$id]);
                Permissoes::auditar($db,$u,$arquivar?'financeiro.arquivar_documento':'financeiro.restaurar_documento','empresa='.$empresa.' titulo='.$titulo.' documento='.$id);
            }
            $db->commit();
        }catch(\Throwable $x){if($db->inTransaction())$db->rollBack();throw $x;}
    }
}
