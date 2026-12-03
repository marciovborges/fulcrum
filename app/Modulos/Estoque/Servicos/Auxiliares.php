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
    public static function listar(PDO $central,int $u,int $org,int $empresa,string $tipo,int $apos=0,string $busca=''): array {
        $t=self::tabela($tipo);
        $db=self::contexto($central,$u,$org,$empresa,'estoque.consultar');
        $local=$tipo==='locais';
        $sql="SELECT * FROM $t ".($local?"WHERE empresa_id=? AND id>?":"WHERE id>?");
        $args=$local?[$empresa,$apos]:[$apos];
        $busca=trim($busca);
        if(!mb_check_encoding($busca,'UTF-8')||mb_strlen($busca)>180)throw new DomainException('Pesquisa inválida.');
        if($busca!==''){
            $padrao='%'.strtr($busca,['!'=>'!!','%'=>'!%','_'=>'!_']).'%';
            $sql.=" AND (CONVERT(nome USING utf8mb4) COLLATE utf8mb4_unicode_ci LIKE CONVERT(? USING utf8mb4) COLLATE utf8mb4_unicode_ci ESCAPE '!'";
            $args[]=$padrao;
            if($tipo==='unidades'){
                $sql.=" OR CONVERT(sigla USING utf8mb4) COLLATE utf8mb4_unicode_ci LIKE CONVERT(? USING utf8mb4) COLLATE utf8mb4_unicode_ci ESCAPE '!'";
                $args[]=$padrao;
            }
            $sql.=")";
        }
        $s=$db->prepare($sql." ORDER BY id LIMIT 200");
        $s->execute($args);return $s->fetchAll(PDO::FETCH_ASSOC);
    }
    public static function salvar(PDO $central,int $u,int $org,int $empresa,string $tipo,int $id,string $nome,string $sigla=''): int {
        $t=self::tabela($tipo);
        $nome=trim($nome);$sigla=mb_strtoupper(trim($sigla),'UTF-8');
        if($id<0||$nome===''||mb_strlen($nome)>($tipo==='unidades'?100:150))throw new DomainException('Nome ou registro inválido.');
        if($tipo==='unidades'&&($sigla===''||mb_strlen($sigla)>12))throw new DomainException('Sigla inválida.');
        $db=self::contexto($central,$u,$org,$empresa,'estoque.editar');
        $local=$tipo==='locais';
        if(!$local&&!Permissoes::organizacao($central,$u,$org))throw new DomainException('Cadastro compartilhado exige administração da organização.');
        $db->beginTransaction();
        try {
            if($id){
                $s=$db->prepare("SELECT id FROM $t WHERE ".($local?"empresa_id=? AND ":"")."id=? FOR UPDATE");
                $s->execute($local?[$empresa,$id]:[$id]);if(!$s->fetchColumn())throw new DomainException('Registro não autorizado.');
                if($tipo==='unidades')$db->prepare("UPDATE $t SET nome=?,sigla=? WHERE id=?")->execute([$nome,$sigla,$id]);
                else $db->prepare("UPDATE $t SET nome=? WHERE ".($local?"empresa_id=? AND ":"")."id=?")->execute($local?[$nome,$empresa,$id]:[$nome,$id]);
            }else{
                if($tipo==='unidades')$db->prepare("INSERT INTO $t(nome,sigla) VALUES(?,?)")->execute([$nome,$sigla]);
                elseif($local) $db->prepare("INSERT INTO $t(empresa_id,nome) VALUES(?,?)")->execute([$empresa,$nome]);
                else $db->prepare("INSERT INTO $t(nome) VALUES(?)")->execute([$nome]);
                $id=(int)$db->lastInsertId();
            }
            Permissoes::auditar($db,$u,'estoque.auxiliar.salvar',$tipo.' empresa='.$empresa.' registro='.$id);
            $db->commit();return $id;
        }catch(\Throwable $e){if($db->inTransaction())$db->rollBack();if($e instanceof \PDOException&&($e->errorInfo[1]??0)===1062)throw new DomainException('Cadastro duplicado.');throw $e;}
    }
}
