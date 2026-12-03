<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Estoque\Servicos;
use PDO;
use DomainException;
use Fulcrum\Nucleo\Permissoes;
use Fulcrum\Modulos\Financeiro\Servicos\CadastrosBasicos;
final class TabelasPrecos {
    private static function contexto(PDO $central,int $u,int $org,int $empresa,string $permissao): PDO {
        [$db,$empresas]=CadastrosBasicos::contexto($central,$u,$org,$permissao);
        if(!in_array($empresa,array_map('intval',array_column($empresas,'id')),true))throw new DomainException('Empresa não autorizada.');
        return $db;
    }
    public static function listar(PDO $central,int $u,int $org,int $empresa,int $apos=0,string $busca=''): array {
        $db=self::contexto($central,$u,$org,$empresa,'estoque.consultar');
        $sql='SELECT * FROM estoque_tabelas_precos WHERE empresa_id=? AND id>?';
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
    public static function salvar(PDO $central,int $u,int $org,int $empresa,int $id,string $nome,bool $ativo=true): int {
        $nome=trim($nome);
        if($id<0||$nome===''||mb_strlen($nome)>150)throw new DomainException('Tabela inválida.');
        $db=self::contexto($central,$u,$org,$empresa,'estoque.editar');
        $db->beginTransaction();
        try{
            if($id){
                $s=$db->prepare('SELECT id FROM estoque_tabelas_precos WHERE empresa_id=? AND id=? FOR UPDATE');$s->execute([$empresa,$id]);
                if(!$s->fetchColumn())throw new DomainException('Tabela inexistente.');
                $db->prepare('UPDATE estoque_tabelas_precos SET nome=?,ativo=? WHERE empresa_id=? AND id=?')->execute([$nome,(int)$ativo,$empresa,$id]);
            }else{
                $db->prepare('INSERT INTO estoque_tabelas_precos(empresa_id,nome,ativo) VALUES(?,?,?)')->execute([$empresa,$nome,(int)$ativo]);$id=(int)$db->lastInsertId();
            }
            Permissoes::auditar($db,$u,'estoque.tabela.salvar',json_encode([$empresa,$id,$nome,$ativo],JSON_THROW_ON_ERROR));
            $db->commit();return $id;
        }catch(\Throwable $e){if($db->inTransaction())$db->rollBack();if($e instanceof \PDOException&&(int)($e->errorInfo[1]??0)===1062)throw new DomainException('Nome de tabela duplicado.');throw $e;}
    }
    public static function definir(PDO $central,int $u,int $org,int $empresa,int $tabela,int $produto,?string $preco): void {
        if($preco!==null&&!preg_match('/^[0-9]{1,13}(?:\.[0-9]{1,2})?$/D',$preco))throw new DomainException('Preço inválido.');
        $db=self::contexto($central,$u,$org,$empresa,'estoque.editar');
        $db->beginTransaction();
        try{
            $s=$db->prepare('SELECT id FROM estoque_tabelas_precos WHERE empresa_id=? AND id=? AND ativo=1 FOR UPDATE');$s->execute([$empresa,$tabela]);if(!$s->fetchColumn())throw new DomainException('Tabela indisponível.');
            $s=$db->prepare('SELECT produto_id FROM estoque_produtos_empresas WHERE empresa_id=? AND produto_id=? FOR UPDATE');$s->execute([$empresa,$produto]);if(!$s->fetchColumn())throw new DomainException('Produto não vinculado.');
            $chave=[$empresa,$tabela,$produto];
            $s=$db->prepare('SELECT preco FROM estoque_precos WHERE empresa_id=? AND tabela_id=? AND produto_id=? FOR UPDATE');$s->execute($chave);$anterior=$s->fetchColumn();
            if($preco===null)$db->prepare('DELETE FROM estoque_precos WHERE empresa_id=? AND tabela_id=? AND produto_id=?')->execute($chave);
            else $db->prepare('INSERT INTO estoque_precos(empresa_id,tabela_id,produto_id,preco) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE preco=VALUES(preco)')->execute([...$chave,$preco]);
            Permissoes::auditar($db,$u,'estoque.preco.definir',json_encode(['chave'=>$chave,'anterior'=>$anterior===false?null:$anterior,'novo'=>$preco],JSON_THROW_ON_ERROR));
            $db->commit();
        }catch(\Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    }
    public static function consultar(PDO $central,int $u,int $org,int $empresa,int $produto,?int $tabela=null): string {
        $db=self::contexto($central,$u,$org,$empresa,'estoque.consultar');
        if($tabela===null){
            $s=$db->prepare('SELECT v.preco_varejo FROM estoque_produtos_empresas v JOIN estoque_produtos p ON p.id=v.produto_id AND p.ativo=1 WHERE v.empresa_id=? AND v.produto_id=?');$s->execute([$empresa,$produto]);
        }else{
            $s=$db->prepare('SELECT COALESCE(x.preco,v.preco_varejo) FROM estoque_produtos_empresas v JOIN estoque_produtos p ON p.id=v.produto_id AND p.ativo=1 JOIN estoque_tabelas_precos t ON t.empresa_id=v.empresa_id AND t.id=? AND t.ativo=1 LEFT JOIN estoque_precos x ON x.empresa_id=v.empresa_id AND x.tabela_id=t.id AND x.produto_id=v.produto_id WHERE v.empresa_id=? AND v.produto_id=?');$s->execute([$tabela,$empresa,$produto]);
        }
        $preco=$s->fetchColumn();if($preco===false)throw new DomainException('Produto ou tabela indisponível.');return (string)$preco;
    }
}
