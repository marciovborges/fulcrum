<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Estoque\Servicos;
use PDO;
use DomainException;
use Fulcrum\Nucleo\Permissoes;
use Fulcrum\Modulos\Financeiro\Servicos\CadastrosBasicos;
final class Auxiliares {
    private const TABELAS=['grupos'=>'estoque_grupos','unidades'=>'estoque_unidades','locais'=>'estoque_locais'];
    private static function tabela(string $tipo): string {
        return self::TABELAS[$tipo]??throw new DomainException('Cadastro inválido.');
    }
    private static function contexto(PDO $central,int $u,int $org,int $empresa,string $permissao): PDO {
        [$db,$empresas]=CadastrosBasicos::contexto($central,$u,$org,$permissao);
        if(!in_array($empresa,array_map('intval',array_column($empresas,'id')),true))throw new DomainException('Empresa não autorizada.');
        return $db;
    }
    public static function listar(PDO $central,int $u,int $org,int $empresa,string $tipo): array {
        $t=self::tabela($tipo);
        $db=self::contexto($central,$u,$org,$empresa,'estoque.consultar');
        $s=$db->prepare("SELECT * FROM $t WHERE empresa_id=? ORDER BY nome,id LIMIT 200");
        $s->execute([$empresa]);return $s->fetchAll(PDO::FETCH_ASSOC);
    }
    public static function salvar(PDO $central,int $u,int $org,int $empresa,string $tipo,int $id,string $nome,string $sigla=''): int {
        $t=self::tabela($tipo);
        $nome=trim($nome);$sigla=mb_strtoupper(trim($sigla),'UTF-8');
        if($id<0||$nome===''||mb_strlen($nome)>($tipo==='unidades'?100:150))throw new DomainException('Nome ou registro inválido.');
        if($tipo==='unidades'&&($sigla===''||mb_strlen($sigla)>12))throw new DomainException('Sigla inválida.');
        $db=self::contexto($central,$u,$org,$empresa,'estoque.editar');
        $db->beginTransaction();
        try {
            if($id){
                $s=$db->prepare("SELECT id FROM $t WHERE empresa_id=? AND id=? FOR UPDATE");
                $s->execute([$empresa,$id]);if(!$s->fetchColumn())throw new DomainException('Registro não autorizado.');
                if($tipo==='unidades')$db->prepare("UPDATE $t SET nome=?,sigla=? WHERE empresa_id=? AND id=?")->execute([$nome,$sigla,$empresa,$id]);
                else $db->prepare("UPDATE $t SET nome=? WHERE empresa_id=? AND id=?")->execute([$nome,$empresa,$id]);
            }else{
                if($tipo==='unidades')$db->prepare("INSERT INTO $t(empresa_id,nome,sigla) VALUES(?,?,?)")->execute([$empresa,$nome,$sigla]);
                else $db->prepare("INSERT INTO $t(empresa_id,nome) VALUES(?,?)")->execute([$empresa,$nome]);
                $id=(int)$db->lastInsertId();
            }
            Permissoes::auditar($db,$u,'estoque.auxiliar.salvar',$tipo.' empresa='.$empresa.' registro='.$id);
            $db->commit();return $id;
        }catch(\Throwable $e){if($db->inTransaction())$db->rollBack();if($e instanceof \PDOException&&($e->errorInfo[1]??0)===1062)throw new DomainException('Cadastro duplicado.');throw $e;}
    }
}
