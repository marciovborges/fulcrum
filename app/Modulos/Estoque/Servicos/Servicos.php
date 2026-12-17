<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Estoque\Servicos;
use PDO;
use DomainException;
use Fulcrum\Nucleo\Permissoes;
use Fulcrum\Modulos\Financeiro\Servicos\CadastrosBasicos;
final class Servicos {
    private static function contexto(PDO $central,int $u,int $org,int $empresa,string $permissao): PDO {
        [$db,$empresas]=CadastrosBasicos::contexto($central,$u,$org,$permissao);
        if(!in_array($empresa,array_map('intval',array_column($empresas,'id')),true))throw new DomainException('Empresa não autorizada.');
        return $db;
    }
    public static function listar(PDO $central,int $u,int $org,int $empresa,int $apos=0,bool $pdv=false,string $busca=''): array {
        $db=self::contexto($central,$u,$org,$empresa,'estoque.consultar');
        $sql='SELECT * FROM estoque_servicos WHERE empresa_id=? AND id>?'.($pdv?' AND ativo=1 AND comercializavel_pdv=1':'');
        $args=[$empresa,$apos];
        $busca=trim($busca);
        if(!mb_check_encoding($busca,'UTF-8')||mb_strlen($busca)>180)throw new DomainException('Pesquisa inválida.');
        if($busca!==''){
            $sql.=" AND (CONVERT(nome USING utf8mb4) COLLATE utf8mb4_unicode_ci LIKE CONVERT(? USING utf8mb4) COLLATE utf8mb4_unicode_ci ESCAPE '!' OR CONVERT(codigo_interno USING utf8mb4) COLLATE utf8mb4_unicode_ci LIKE CONVERT(? USING utf8mb4) COLLATE utf8mb4_unicode_ci ESCAPE '!')";
            $padrao='%'.strtr($busca,['!'=>'!!','%'=>'!%','_'=>'!_']).'%';
            $args[]=$padrao;$args[]=$padrao;
        }
        $s=$db->prepare($sql.' ORDER BY id LIMIT 200');$s->execute($args);return $s->fetchAll(PDO::FETCH_ASSOC);
    }
    // Catálogo contratual: não depende da habilitação do serviço no PDV.
    public static function pesquisarParaContrato(PDO $central,int $u,int $org,int $empresa,string $termo='',int $apos=0): array {
        $db=self::contexto($central,$u,$org,$empresa,'comercial.editar');
        $termo=trim($termo);
        if($apos<0||!mb_check_encoding($termo,'UTF-8')||mb_strlen($termo)>180)throw new DomainException('Pesquisa inválida.');
        $sql="SELECT id,nome,descricao,preco,grupo_id,codigo_interno,unidade_cobranca FROM estoque_servicos WHERE empresa_id=? AND ativo=1 AND id>?";
        $args=[$empresa,$apos];
        // Pesquisa vazia não precisa de comparações textuais. Para pesquisa
        // preenchida, normalizar ambos os operandos evita conflito de collation.
        if($termo!==''){
            $sql.=" AND (CONVERT(nome USING utf8mb4) COLLATE utf8mb4_unicode_ci LIKE CONVERT(? USING utf8mb4) COLLATE utf8mb4_unicode_ci ESCAPE '!' OR CONVERT(codigo_interno USING utf8mb4) COLLATE utf8mb4_unicode_ci LIKE CONVERT(? USING utf8mb4) COLLATE utf8mb4_unicode_ci ESCAPE '!')";
            $padrao='%'.strtr($termo,['!'=>'!!','%'=>'!%','_'=>'!_']).'%';
            $args[]=$padrao;$args[]=$padrao;
        }
        $s=$db->prepare($sql." ORDER BY id LIMIT 100");
        $s->execute($args);
        return $s->fetchAll(PDO::FETCH_ASSOC);
    }
    public static function obter(PDO $central,int $u,int $org,int $empresa,int $id): array {
        $db=self::contexto($central,$u,$org,$empresa,'estoque.consultar');
        $q=$db->prepare('SELECT * FROM estoque_servicos WHERE empresa_id=? AND id=?');
        $q->execute([$empresa,$id]);$linha=$q->fetch(PDO::FETCH_ASSOC);
        if(!$linha)throw new DomainException('Serviço inexistente.');
        return $linha;
    }
    public static function salvar(PDO $central,int $u,int $org,int $empresa,int $id,string $nome,string $descricao,string $preco,string $custo,string $comissao,bool $ativo=true,bool $pdv=true,?int $grupo=null,?string $codigo=null,?string $unidade=null): int {
        $nome=trim($nome);$descricao=trim($descricao);
        if($id<0||$nome===''||mb_strlen($nome)>180||mb_strlen($descricao)>16000||!preg_match('/^[0-9]{1,13}(?:\.[0-9]{1,2})?$/D',$preco)||!preg_match('/^[0-9]{1,12}(?:\.[0-9]{1,6})?$/D',$custo)||!preg_match('/^[0-9]{1,3}(?:\.[0-9]{1,4})?$/D',$comissao)||PoliticaSaldo::unidades($comissao)>1000000)throw new DomainException('Dados do serviço inválidos.');
        $db=self::contexto($central,$u,$org,$empresa,'estoque.editar');
        $db->beginTransaction();
        try{
            if($grupo!==null){
                $s=$db->prepare('SELECT id FROM estoque_grupos_servicos WHERE empresa_id=? AND id=? AND ativo=1 FOR UPDATE');$s->execute([$empresa,$grupo]);if(!$s->fetchColumn())throw new DomainException('Grupo indisponível.');
            }
            $v=[$nome,$descricao===''?null:$descricao,$preco,$custo,$comissao,(int)$ativo,(int)$pdv,$grupo];
            $anterior=null;
            if($id){
                $s=$db->prepare('SELECT * FROM estoque_servicos WHERE empresa_id=? AND id=? FOR UPDATE');$s->execute([$empresa,$id]);$anterior=$s->fetch(PDO::FETCH_ASSOC);
                if(!$anterior)throw new DomainException('Serviço inexistente.');
                $db->prepare('UPDATE estoque_servicos SET nome=?,descricao=?,preco=?,custo=?,comissao=?,ativo=?,comercializavel_pdv=?,grupo_id=? WHERE empresa_id=? AND id=?')->execute([...$v,$empresa,$id]);
            }else{
                $db->prepare('INSERT INTO estoque_servicos(nome,descricao,preco,custo,comissao,ativo,comercializavel_pdv,grupo_id,empresa_id) VALUES(?,?,?,?,?,?,?,?,?)')->execute([...$v,$empresa]);$id=(int)$db->lastInsertId();
            }
            if($unidade!==null){
                $codigo=trim($codigo??'');$unidade=trim($unidade);
                if(!mb_check_encoding($codigo.$unidade,'UTF-8')||mb_strlen($codigo)>80||$unidade===''||mb_strlen($unidade)>40)throw new DomainException('Identificação inválida.');
                if($codigo==='')$codigo=$anterior['codigo_interno']??('SRV-'.bin2hex(random_bytes(12)));
                $db->prepare('UPDATE estoque_servicos SET codigo_interno=?,unidade_cobranca=? WHERE empresa_id=? AND id=?')->execute([$codigo,$unidade,$empresa,$id]);
            }
            // Descrição extensa não é duplicada no registro de auditoria.
            unset($anterior['descricao']);
            Permissoes::auditar($db,$u,'estoque.servico.salvar',json_encode(['empresa'=>$empresa,'id'=>$id,'anterior'=>$anterior,'novo'=>[$nome,$preco,$custo,$comissao,$ativo,$pdv,$grupo,$codigo,$unidade]],JSON_THROW_ON_ERROR));
            $db->commit();return $id;
        }catch(\Throwable $e){if($db->inTransaction())$db->rollBack();if($e instanceof \PDOException&&(int)($e->errorInfo[1]??0)===1062)throw new DomainException('Código de serviço já utilizado.');throw $e;}
    }
    public static function salvarIdentificacao(PDO $central,int $u,int $org,int $empresa,int $id,?string $codigo,string $unidade):void {
        $db=self::contexto($central,$u,$org,$empresa,'estoque.editar');
        $codigo=trim($codigo??'');$unidade=trim($unidade);
        if($id<1||!mb_check_encoding($codigo.$unidade,'UTF-8')||mb_strlen($codigo)>80||$unidade===''||mb_strlen($unidade)>40)throw new DomainException('Identificação inválida.');
        $db->beginTransaction();
        try{
            $s=$db->prepare('SELECT codigo_interno,unidade_cobranca FROM estoque_servicos WHERE empresa_id=? AND id=? FOR UPDATE');$s->execute([$empresa,$id]);$anterior=$s->fetch(PDO::FETCH_ASSOC);
            if(!$anterior)throw new DomainException('Serviço inexistente.');
            if($codigo==='')$codigo=$anterior['codigo_interno']??('SRV-'.bin2hex(random_bytes(12)));
            $db->prepare('UPDATE estoque_servicos SET codigo_interno=?,unidade_cobranca=? WHERE empresa_id=? AND id=?')->execute([$codigo,$unidade,$empresa,$id]);
            Permissoes::auditar($db,$u,'estoque.servico.identificacao',json_encode(['empresa'=>$empresa,'id'=>$id,'anterior'=>$anterior,'codigo'=>$codigo,'unidade'=>$unidade],JSON_THROW_ON_ERROR));
            $db->commit();
        }catch(\Throwable $e){if($db->inTransaction())$db->rollBack();if($e instanceof \PDOException&&(int)($e->errorInfo[1]??0)===1062)throw new DomainException('Código de serviço já utilizado.');throw $e;}
    }
    public static function grupos(PDO $central,int $u,int $org,int $empresa,int $apos=0,string $busca=''): array {
        $db=self::contexto($central,$u,$org,$empresa,'estoque.consultar');
        $sql='SELECT * FROM estoque_grupos_servicos WHERE empresa_id=? AND id>?';
        $args=[$empresa,$apos];
        $busca=trim($busca);
        if(!mb_check_encoding($busca,'UTF-8')||mb_strlen($busca)>180)throw new DomainException('Pesquisa inválida.');
        if($busca!==''){
            $sql.=" AND (CONVERT(nome USING utf8mb4) COLLATE utf8mb4_unicode_ci LIKE CONVERT(? USING utf8mb4) COLLATE utf8mb4_unicode_ci ESCAPE '!')";
            $padrao='%'.strtr($busca,['!'=>'!!','%'=>'!%','_'=>'!_']).'%';
            $args[]=$padrao;
        }
        $s=$db->prepare($sql.' ORDER BY id LIMIT 200');$s->execute($args);return $s->fetchAll(PDO::FETCH_ASSOC);
    }
    public static function salvarGrupo(PDO $central,int $u,int $org,int $empresa,int $id,string $nome,bool $ativo=true): int {
        $nome=trim($nome);
        if($id<0||$nome===''||mb_strlen($nome)>150)throw new DomainException('Grupo inválido.');
        $db=self::contexto($central,$u,$org,$empresa,'estoque.editar');
        $db->beginTransaction();
        try{
            if($id){
                $s=$db->prepare('SELECT id FROM estoque_grupos_servicos WHERE empresa_id=? AND id=? FOR UPDATE');$s->execute([$empresa,$id]);if(!$s->fetchColumn())throw new DomainException('Grupo inexistente.');
                $db->prepare('UPDATE estoque_grupos_servicos SET nome=?,ativo=? WHERE empresa_id=? AND id=?')->execute([$nome,(int)$ativo,$empresa,$id]);
            }else{
                $db->prepare('INSERT INTO estoque_grupos_servicos(empresa_id,nome,ativo) VALUES(?,?,?)')->execute([$empresa,$nome,(int)$ativo]);$id=(int)$db->lastInsertId();
            }
            Permissoes::auditar($db,$u,'estoque.grupo_servico.salvar',json_encode([$empresa,$id,$nome,$ativo],JSON_THROW_ON_ERROR));
            $db->commit();return $id;
        }catch(\Throwable $e){if($db->inTransaction())$db->rollBack();if($e instanceof \PDOException&&(int)($e->errorInfo[1]??0)===1062)throw new DomainException('Grupo duplicado.');throw $e;}
    }

}
