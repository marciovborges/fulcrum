<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Estoque\Servicos;
use PDO;
use DomainException;
use Fulcrum\Nucleo\Permissoes;
use Fulcrum\Modulos\Financeiro\Servicos\CadastrosBasicos;
final class Produtos {
    private static function contexto(PDO $central,int $u,int $org,int $empresa,string $permissao): PDO {
        [$db,$empresas]=CadastrosBasicos::contexto($central,$u,$org,$permissao);
        if(!in_array($empresa,array_map('intval',array_column($empresas,'id')),true))throw new DomainException('Empresa não autorizada.');
        return $db;
    }
    public static function listar(PDO $central,int $u,int $org,int $empresa,int $apos=0,string $busca=''): array {
        $db=self::contexto($central,$u,$org,$empresa,'estoque.consultar');
        $busca=trim($busca);
        if($apos<0||mb_strlen($busca)>180)throw new DomainException('Busca inválida.');
        $filtro=$busca!==''?' AND (p.nome LIKE ? ESCAPE \'!\' OR p.codigo_referencia LIKE ? ESCAPE \'!\' OR p.codigo_barras LIKE ? ESCAPE \'!\' OR CAST(p.id AS CHAR)=?)':'';
        $s=$db->prepare('SELECT p.*,v.empresa_id,v.preco_varejo,v.estoque_minimo,v.estoque_maximo,v.custo_aquisicao,v.despesas_acessorias,v.outras_despesas,v.comissao FROM estoque_produtos p JOIN estoque_produtos_empresas v ON v.produto_id=p.id WHERE v.empresa_id=? AND p.id>?'.$filtro.' ORDER BY p.id LIMIT 200');
        $param=[$empresa,$apos];
        if($busca!==''){$termo='%'.strtr($busca,['!'=>'!!','%'=>'!%','_'=>'!_']).'%';array_push($param,$termo,$termo,$termo,$busca);}
        $s->execute($param);return $s->fetchAll(PDO::FETCH_ASSOC);
    }
    public static function detalhes(array $dados): array {
        $r=[];
        foreach(['ativo','movimenta_estoque','habilita_fiscal','vendido_separadamente','comercializavel_pdv'] as $c){
            if(!array_key_exists($c,$dados))continue;
            if(!in_array($dados[$c],[0,1,'0','1',false,true],true))throw new DomainException('Indicador inválido: '.$c);
            $r[$c]=(int)$dados[$c];
        }
        foreach(['peso_liquido','peso_bruto','largura','altura','comprimento'] as $c){
            if(!array_key_exists($c,$dados))continue;
            $v=$dados[$c];
            if($v===null||$v===''){$r[$c]=null;continue;}
            if(!is_string($v)||!preg_match('/^[0-9]{1,8}(?:\.[0-9]{1,4})?$/D',$v))throw new DomainException('Medida inválida: '.$c);
            $r[$c]=PoliticaSaldo::decimal(PoliticaSaldo::unidades($v));
        }
        foreach(['ncm'=>8,'cest'=>7] as $c=>$n){
            if(!array_key_exists($c,$dados))continue;
            $v=$dados[$c];
            if($v===null||$v===''){$r[$c]=null;continue;}
            if(!is_string($v)||!preg_match('/^[0-9]{'.$n.'}$/D',$v))throw new DomainException('Código fiscal inválido: '.$c);
            $r[$c]=$v;
        }
        return $r;
    }
    public static function salvar(PDO $central,int $u,int $org,int $empresa,int $id,array $dados): int {
        $db=self::contexto($central,$u,$org,$empresa,'estoque.editar');
        if(!Permissoes::organizacao($central,$u,$org))throw new DomainException('Cadastro compartilhado exige administração da organização.');
        $nome=$dados['nome']??'';
        if(!is_string($nome))throw new DomainException('Nome inválido.');
        $nome=trim($nome);
        $tipo=$dados['tipo']??'';
        $unidade=filter_var($dados['unidade_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        $grupo=filter_var($dados['grupo_id']??0,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
        if($id<0||$nome===''||mb_strlen($nome)>180||!in_array($tipo,['REVENDA','CONSUMO','USO_INTERNO'],true)||!$unidade||$grupo===false)throw new DomainException('Dados do produto inválidos.');
        $campos=['nome'=>$nome,'tipo'=>$tipo,'unidade_id'=>$unidade,'grupo_id'=>$grupo?:null];
        foreach(['codigo_referencia'=>80,'codigo_barras'=>50,'marca'=>100,'modelo'=>100,'descricao'=>16000,'observacoes'=>16000] as $campo=>$limite){
            $v=$dados[$campo]??'';if(!is_string($v)||mb_strlen($v)>$limite)throw new DomainException('Campo inválido: '.$campo);
            $v=trim($v);$campos[$campo]=$v===''?null:$v;
        }
        $campos+=self::detalhes($dados);
        $db->beginTransaction();
        try {
            foreach(['estoque_unidades'=>$unidade,'estoque_grupos'=>$grupo] as $t=>$ref){
                if(!$ref)continue;
                $s=$db->prepare("SELECT id FROM $t WHERE id=? AND ativo=1 FOR UPDATE");$s->execute([$ref]);
                if(!$s->fetchColumn())throw new DomainException('Grupo ou unidade indisponível.');
            }
            if($id){
                $s=$db->prepare('SELECT * FROM estoque_produtos WHERE id=? FOR UPDATE');$s->execute([$id]);
                $anterior=$s->fetch(PDO::FETCH_ASSOC);
                if(!$anterior)throw new DomainException('Produto inexistente.');
                if((int)$anterior['unidade_id']!==$unidade||((int)$anterior['movimenta_estoque']===1&&($campos['movimenta_estoque']??1)===0)){
                    $s=$db->prepare('SELECT id FROM estoque_movimentos WHERE produto_id=? LIMIT 1');$s->execute([$id]);
                    if($s->fetchColumn())throw new DomainException('Produto com histórico não permite alterar unidade ou desabilitar movimentação.');
                }
                $db->prepare('UPDATE estoque_produtos SET '.implode('=?,',array_keys($campos)).'=? WHERE id=?')->execute([...array_values($campos),$id]);
            }else{
                $db->prepare('INSERT INTO estoque_produtos('.implode(',',array_keys($campos)).') VALUES('.implode(',',array_fill(0,count($campos),'?')).')')->execute(array_values($campos));
                $id=(int)$db->lastInsertId();
                $db->prepare('INSERT INTO estoque_produtos_empresas(empresa_id,produto_id) VALUES(?,?)')->execute([$empresa,$id]);
            }
            $s=$db->prepare('SELECT peso_liquido,peso_bruto FROM estoque_produtos WHERE id=?');$s->execute([$id]);$pesos=$s->fetch(PDO::FETCH_ASSOC);
            if($pesos['peso_liquido']!==null&&$pesos['peso_bruto']!==null&&PoliticaSaldo::unidades($pesos['peso_bruto'])<PoliticaSaldo::unidades($pesos['peso_liquido']))throw new DomainException('Peso bruto inferior ao líquido.');
            Permissoes::auditar($db,$u,'estoque.produto.salvar','produto='.$id.' empresa='.$empresa);
            $db->commit();return $id;
        }catch(\Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    }
    public static function vincular(PDO $central,int $u,int $org,int $empresa,int $produto): void {
        $db=self::contexto($central,$u,$org,$empresa,'estoque.editar');
        if(!Permissoes::organizacao($central,$u,$org))throw new DomainException('Vínculo exige administração da organização.');
        $db->beginTransaction();
        try{
            $s=$db->prepare('SELECT id FROM estoque_produtos WHERE id=? AND ativo=1 FOR UPDATE');$s->execute([$produto]);
            if(!$s->fetchColumn())throw new DomainException('Produto indisponível.');
            $db->prepare('INSERT INTO estoque_produtos_empresas(empresa_id,produto_id) VALUES(?,?) ON DUPLICATE KEY UPDATE produto_id=VALUES(produto_id)')->execute([$empresa,$produto]);
            Permissoes::auditar($db,$u,'estoque.produto.vincular','produto='.$produto.' empresa='.$empresa);
            $db->commit();
        }catch(\Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    }
}
