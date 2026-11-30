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
    public static function listar(PDO $central,int $u,int $org,int $empresa,int $apos=0,bool $pdv=false): array {
        $db=self::contexto($central,$u,$org,$empresa,'estoque.consultar');
        $s=$db->prepare('SELECT * FROM estoque_servicos WHERE empresa_id=? AND id>?'.($pdv?' AND ativo=1 AND comercializavel_pdv=1':'').' ORDER BY id LIMIT 200');
        $s->execute([$empresa,$apos]);return $s->fetchAll(PDO::FETCH_ASSOC);
    }
    public static function salvar(PDO $central,int $u,int $org,int $empresa,int $id,string $nome,string $descricao,string $preco,string $custo,string $comissao,bool $ativo=true,bool $pdv=true): int {
        $nome=trim($nome);$descricao=trim($descricao);
        if($id<0||$nome===''||mb_strlen($nome)>180||mb_strlen($descricao)>16000||!preg_match('/^[0-9]{1,13}(?:\.[0-9]{1,2})?$/D',$preco)||!preg_match('/^[0-9]{1,12}(?:\.[0-9]{1,6})?$/D',$custo)||!preg_match('/^[0-9]{1,3}(?:\.[0-9]{1,4})?$/D',$comissao)||PoliticaSaldo::unidades($comissao)>1000000)throw new DomainException('Dados do serviço inválidos.');
        $db=self::contexto($central,$u,$org,$empresa,'estoque.editar');
        $db->beginTransaction();
        try{
            $v=[$nome,$descricao===''?null:$descricao,$preco,$custo,$comissao,(int)$ativo,(int)$pdv];
            $anterior=null;
            if($id){
                $s=$db->prepare('SELECT * FROM estoque_servicos WHERE empresa_id=? AND id=? FOR UPDATE');$s->execute([$empresa,$id]);$anterior=$s->fetch(PDO::FETCH_ASSOC);
                if(!$anterior)throw new DomainException('Serviço inexistente.');
                $db->prepare('UPDATE estoque_servicos SET nome=?,descricao=?,preco=?,custo=?,comissao=?,ativo=?,comercializavel_pdv=? WHERE empresa_id=? AND id=?')->execute([...$v,$empresa,$id]);
            }else{
                $db->prepare('INSERT INTO estoque_servicos(nome,descricao,preco,custo,comissao,ativo,comercializavel_pdv,empresa_id) VALUES(?,?,?,?,?,?,?,?)')->execute([...$v,$empresa]);$id=(int)$db->lastInsertId();
            }
            // Descrição extensa não é duplicada no registro de auditoria.
            unset($anterior['descricao']);
            Permissoes::auditar($db,$u,'estoque.servico.salvar',json_encode(['empresa'=>$empresa,'id'=>$id,'anterior'=>$anterior,'novo'=>[$nome,$preco,$custo,$comissao,$ativo,$pdv]],JSON_THROW_ON_ERROR));
            $db->commit();return $id;
        }catch(\Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    }
}
