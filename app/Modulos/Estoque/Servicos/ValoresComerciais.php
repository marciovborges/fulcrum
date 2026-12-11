<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Estoque\Servicos;
use PDO;
use DomainException;
use Fulcrum\Nucleo\Permissoes;
use Fulcrum\Modulos\Financeiro\Servicos\CadastrosBasicos;
final class ValoresComerciais {
    private const CAMPOS=['estoque_minimo'=>[14,4],'estoque_maximo'=>[14,4],'custo_aquisicao'=>[12,6],'despesas_acessorias'=>[12,6],'outras_despesas'=>[12,6],'preco_varejo'=>[13,2],'comissao'=>[3,4]];
    public static function validar(array $dados): array {
        $r=[];
        foreach(self::CAMPOS as $campo=>[$inteiros,$escala]){
            $v=$dados[$campo]??null;
            if($campo==='estoque_maximo'&&($v===null||$v==='')){$r[$campo]=null;continue;}
            if(!is_string($v)||!preg_match('/^[0-9]{1,'.$inteiros.'}(?:\.[0-9]{1,'.$escala.'})?$/D',$v))throw new DomainException('Valor inválido: '.$campo);
            [$a,$b]=array_pad(explode('.',$v,2),2,'');
            $r[$campo]=(ltrim($a,'0')?:'0').'.'.str_pad($b,$escala,'0');
        }
        if($r['estoque_maximo']!==null&&PoliticaSaldo::unidades($r['estoque_maximo'])<PoliticaSaldo::unidades($r['estoque_minimo']))throw new DomainException('Estoque máximo inferior ao mínimo.');
        if(PoliticaSaldo::unidades($r['comissao'])>1000000)throw new DomainException('Comissão superior a 100%.');
        return $r;
    }
    public static function custoFinal(array $dados): string {
        $v=self::validar($dados);$total=0;
        foreach(['custo_aquisicao','despesas_acessorias','outras_despesas'] as $c)$total+=(int)str_replace('.','',$v[$c]);
        return intdiv($total,1000000).'.'.str_pad((string)($total%1000000),6,'0',STR_PAD_LEFT);
    }
    // Indicadores informativos: não representam lucro líquido nem custo contábil.
    public static function indicadores(array $dados): array {
        $v=self::validar($dados);
        $custo=self::custoFinal($v);
        $c=(float)$custo;$preco=(float)$v['preco_varejo'];
        $percentual=static fn(float $n):string=>number_format($n,4,'.','');
        return [
            'custo_final'=>$custo,
            'markup_fator'=>$c>0?$percentual($preco/$c):null,
            'markup_percentual'=>$c>0?$percentual(($preco-$c)/$c*100):null,
            'margem_bruta_percentual'=>$preco>0?$percentual(($preco-$c)/$preco*100):null,
            'margem_apos_comissao_percentual'=>$preco>0?$percentual(($preco-$c)/$preco*100-(float)$v['comissao']):null,
        ];
    }
    public static function salvar(PDO $central,int $u,int $org,int $empresa,int $produto,array $dados): void {
        $v=self::validar($dados);
        [$db,$empresas]=CadastrosBasicos::contexto($central,$u,$org,'estoque.editar');
        if(!in_array($empresa,array_map('intval',array_column($empresas,'id')),true))throw new DomainException('Empresa não autorizada.');
        $db->beginTransaction();
        try{
            $s=$db->prepare('SELECT '.implode(',',array_keys(self::CAMPOS)).' FROM estoque_produtos_empresas WHERE empresa_id=? AND produto_id=? FOR UPDATE');
            $s->execute([$empresa,$produto]);$anterior=$s->fetch(PDO::FETCH_ASSOC);
            if(!$anterior)throw new DomainException('Produto não vinculado à empresa.');
            $db->prepare('UPDATE estoque_produtos_empresas SET '.implode('=?,',array_keys($v)).'=? WHERE empresa_id=? AND produto_id=?')->execute([...array_values($v),$empresa,$produto]);
            Permissoes::auditar($db,$u,'estoque.valores.salvar',json_encode(['empresa'=>$empresa,'produto'=>$produto,'anterior'=>$anterior,'novo'=>$v],JSON_THROW_ON_ERROR));
            $db->commit();
        }catch(\Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    }
}
