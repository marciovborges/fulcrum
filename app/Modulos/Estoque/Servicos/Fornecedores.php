<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Estoque\Servicos;
use PDO;
use DomainException;
use Fulcrum\Nucleo\Permissoes;
use Fulcrum\Modulos\Financeiro\Servicos\CadastrosBasicos;
final class Fornecedores {
    private static function contexto(PDO $central,int $u,int $org,int $empresa,string $permissao): PDO {
        [$db,$empresas]=CadastrosBasicos::contexto($central,$u,$org,$permissao);
        if(!in_array($empresa,array_map('intval',array_column($empresas,'id')),true))throw new DomainException('Empresa não autorizada.');
        return $db;
    }
    public static function listar(PDO $central,int $u,int $org,int $empresa,int $produto,int $apos=0): array {
        $db=self::contexto($central,$u,$org,$empresa,'estoque.consultar');
        $s=$db->prepare('SELECT f.*,p.nome,p.ativa AS pessoa_ativa,p.fornecedor FROM estoque_fornecedores f JOIN pessoas p ON p.id=f.pessoa_id AND p.empresa_id=f.empresa_id WHERE f.empresa_id=? AND f.produto_id=? AND f.pessoa_id>? ORDER BY f.pessoa_id LIMIT 200');
        $s->execute([$empresa,$produto,$apos]);return $s->fetchAll(PDO::FETCH_ASSOC);
    }
    public static function salvar(PDO $central,int $u,int $org,int $empresa,int $produto,int $pessoa,string $referencia,?string $custo,?int $prazo,bool $ativo=true): void {
        $referencia=trim($referencia);
        if(mb_strlen($referencia)>80||($custo!==null&&!preg_match('/^[0-9]{1,12}(?:\.[0-9]{1,6})?$/D',$custo))||($prazo!==null&&($prazo<0||$prazo>65535)))throw new DomainException('Dados do fornecedor inválidos.');
        $db=self::contexto($central,$u,$org,$empresa,'estoque.editar');
        $db->beginTransaction();
        try{
            $s=$db->prepare('SELECT produto_id FROM estoque_produtos_empresas WHERE empresa_id=? AND produto_id=? FOR UPDATE');$s->execute([$empresa,$produto]);
            if(!$s->fetchColumn())throw new DomainException('Produto não vinculado.');
            $s=$db->prepare('SELECT id,ativa,fornecedor FROM pessoas WHERE empresa_id=? AND id=? FOR UPDATE');$s->execute([$empresa,$pessoa]);$p=$s->fetch(PDO::FETCH_ASSOC);
            if(!$p||($ativo&&(!(int)$p['ativa']||!(int)$p['fornecedor'])))throw new DomainException('Fornecedor indisponível.');
            $s=$db->prepare('SELECT * FROM estoque_fornecedores WHERE empresa_id=? AND produto_id=? AND pessoa_id=? FOR UPDATE');$s->execute([$empresa,$produto,$pessoa]);$anterior=$s->fetch(PDO::FETCH_ASSOC);
            if(!$ativo&&!$anterior)throw new DomainException('Vínculo inexistente.');
            $db->prepare('INSERT INTO estoque_fornecedores(empresa_id,produto_id,pessoa_id,referencia,ultimo_custo,prazo_dias,ativo) VALUES(?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE referencia=VALUES(referencia),ultimo_custo=VALUES(ultimo_custo),prazo_dias=VALUES(prazo_dias),ativo=VALUES(ativo)')->execute([$empresa,$produto,$pessoa,$referencia===''?null:$referencia,$custo,$prazo,(int)$ativo]);
            Permissoes::auditar($db,$u,'estoque.fornecedor.salvar',json_encode(['empresa'=>$empresa,'produto'=>$produto,'pessoa'=>$pessoa,'anterior'=>$anterior,'novo'=>[$referencia,$custo,$prazo,$ativo]],JSON_THROW_ON_ERROR));
            $db->commit();
        }catch(\Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    }
}
