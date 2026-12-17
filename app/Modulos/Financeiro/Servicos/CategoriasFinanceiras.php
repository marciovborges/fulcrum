<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Financeiro\Servicos;
use PDO;
use DomainException;
use Fulcrum\Nucleo\Permissoes;

final class CategoriasFinanceiras {
    public const ANALITICA = "tipo_categoria='ANALITICA'";
    public static function arvore(PDO $db,array $ids):array {
        if(!$ids)return [];
        $s=$db->prepare('SELECT id,empresa_id,nome,natureza,tipo_categoria,categoria_pai_id,ativa FROM categorias_financeiras WHERE empresa_id IN ('.implode(',',array_fill(0,count($ids),'?')).')');
        $s->execute($ids);
        return self::organizar($s->fetchAll(PDO::FETCH_ASSOC));
    }
    // Retorna caminhos e ancestrais, inclusive inativos para preservar a leitura historica.
    public static function organizar(array $rows):array {
        $map=array_column($rows,null,'id');$resultado=[];
        foreach($rows as $r){
            $asc=[];$nomes=[$r['nome']];$p=$r['categoria_pai_id'];$vistos=[(int)$r['id']=>true];
            while($p!==null){
                $pai=$map[$p]??null;
                if(isset($vistos[$p])||!$pai||(int)$pai['empresa_id']!==(int)$r['empresa_id']||$pai['natureza']!==$r['natureza']||$pai['tipo_categoria']!=='SINTETICA')throw new DomainException('Hierarquia de categorias inconsistente.');
                $vistos[$p]=true;$asc[]=(int)$p;$nomes[]=$pai['nome'];$p=$pai['categoria_pai_id'];
            }
            $r['ancestrais']=$asc;$r['nivel']=count($asc);$r['caminho']=implode(' / ',array_reverse($nomes));$resultado[]=$r;
        }
        usort($resultado,static fn($a,$b)=>((int)$a['empresa_id']<=>(int)$b['empresa_id'])?:strcmp($a['natureza'],$b['natureza'])?:strnatcasecmp($a['caminho'],$b['caminho'])?:((int)$a['id']<=>(int)$b['id']));
        return $resultado;
    }
    public static function opcoes(PDO $db,int $empresa,string $natureza,?int $atual=null):array {
        $r=[];
        foreach(self::arvore($db,[$empresa]) as $c){
            if($c['natureza']!==$natureza||$c['tipo_categoria']!=='ANALITICA'||(!(int)$c['ativa']&&(int)$c['id']!==$atual))continue;
            $r[]=['id'=>$c['id'],'nome'=>$c['caminho'].(!(int)$c['ativa']?' (inativa)':'')];
        }
        return $r;
    }
    public static function paginar(PDO $db,array $empresas,array $filtros):array {
        $ids=array_map('intval',array_column($empresas,'id'));
        $empresa=$filtros['empresa']??'';$busca=$filtros['busca']??'';$situacao=$filtros['situacao']??'';$natureza=$filtros['natureza']??'';$tipo=$filtros['tipo_categoria']??'';
        $pagina=filter_var($filtros['pagina']??1,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>100000]]);
        if($pagina===false||!is_string($busca)||!mb_check_encoding($busca,'UTF-8')||mb_strlen($busca)>180||!is_string($empresa)||!in_array($situacao,['','0','1'],true)||!in_array($natureza,['','RECEITA','DESPESA'],true)||!in_array($tipo,['','SINTETICA','ANALITICA'],true))throw new DomainException('Filtro inválido.');
        if($empresa!==''&&!in_array(filter_var($empresa,FILTER_VALIDATE_INT),$ids,true))throw new DomainException('Empresa não autorizada.');
        $arvore=self::arvore($db,$ids);
        $termo=trim($busca);
        $registros=array_values(array_filter($arvore,static fn($r)=>
            ($empresa===''||(int)$r['empresa_id']===(int)$empresa)
            &&($situacao===''||(string)$r['ativa']===$situacao)
            &&($natureza===''||$r['natureza']===$natureza)
            &&($tipo===''||$r['tipo_categoria']===$tipo)
            &&($termo===''||mb_stripos($r['caminho'],$termo)!==false)));
        $total=count($registros);$pagina=min($pagina,max(1,(int)ceil($total/50)));
        return ['registros'=>array_slice($registros,($pagina-1)*50,50),'arvore'=>$arvore,'total'=>$total,'pagina'=>$pagina,'limite'=>50];
    }
    private static function temVinculos(PDO $db,int $empresa,int $id):bool {
        // Bloqueios de leitura atual: criacao/edicao de titulos, contratos e PDV
        // também bloqueia a categoria antes de gravar essas referências.
        foreach(['titulos_financeiros','contratos','vendas_pdv_parametros','vendas_finalizacoes'] as $t){
            $q=$db->prepare("SELECT categoria_id FROM $t WHERE empresa_id=? AND categoria_id=? LIMIT 1 FOR UPDATE");$q->execute([$empresa,$id]);
            if($q->fetchColumn()!==false)return true;
        }
        return false;
    }
    // Chamador valida a permissao da empresa; a operacao inteira e auditada.
    public static function salvar(PDO $db,int $u,int $empresa,int $id,array $dados):void {
        $db->beginTransaction();
        try{
            // Serializa alteracoes estruturais e impede ciclos concorrentes.
            $q=$db->prepare('SELECT id,empresa_id,nome,natureza,tipo_categoria,categoria_pai_id,ativa FROM categorias_financeiras WHERE empresa_id=? ORDER BY id FOR UPDATE');
            $q->execute([$empresa]);$map=array_column($q->fetchAll(PDO::FETCH_ASSOC),null,'id');
            $anterior=$id?($map[$id]??null):null;
            if($id&&!$anterior)throw new DomainException('Categoria não autorizada.');
            $acao=$dados['operacao']??'salvar';
            $filhas=array_filter($map,static fn($r)=>$r['categoria_pai_id']!==null&&(int)$r['categoria_pai_id']===$id);
            if($acao==='estado'&&$id){
                $v=$dados['ativo']??null;if(!in_array($v,['0','1'],true))throw new DomainException('Estado inválido.');
                if($v==='0'&&array_filter($filhas,static fn($r)=>(int)$r['ativa']))throw new DomainException('Inative primeiro as subcategorias ativas.');
                if($v==='1'&&$anterior['categoria_pai_id']!==null&&!(int)$map[$anterior['categoria_pai_id']]['ativa'])throw new DomainException('Reative primeiro a categoria superior.');
                $db->prepare('UPDATE categorias_financeiras SET ativa=? WHERE empresa_id=? AND id=?')->execute([(int)$v,$empresa,$id]);
            }elseif($acao==='salvar'){
                $nome=$dados['nome']??null;$natureza=$dados['natureza']??null;$tipo=$dados['tipo_categoria']??'ANALITICA';$pai=$dados['categoria_pai_id']??'';
                if(!is_string($nome)||!mb_check_encoding($nome,'UTF-8')||trim($nome)===''||mb_strlen(trim($nome))>150||!in_array($natureza,['RECEITA','DESPESA'],true)||!in_array($tipo,['SINTETICA','ANALITICA'],true))throw new DomainException('Categoria inválida.');
                $pai=$pai===''||$pai===null?null:filter_var($pai,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
                if($pai===false)throw new DomainException('Categoria superior inválida.');
                if($pai!==null){
                    $p=$map[$pai]??null;
                    if(!$p||$p['natureza']!==$natureza||$p['tipo_categoria']!=='SINTETICA'||(!(int)$p['ativa']&&(!$anterior||(int)$anterior['ativa'])))throw new DomainException('Selecione uma categoria superior sintética da mesma natureza e empresa, ativa para categorias ativas.');
                    $vistos=[];
                    while($p){
                        $pid=(int)$p['id'];
                        if($pid===$id||isset($vistos[$pid]))throw new DomainException('A categoria não pode ser subordinada a si mesma ou às suas descendentes.');
                        $vistos[$pid]=true;$p=$p['categoria_pai_id']===null?null:($map[$p['categoria_pai_id']]??null);
                    }
                }
                if($filhas&&($tipo!=='SINTETICA'||$natureza!==$anterior['natureza']))throw new DomainException('Uma categoria com subcategorias deve permanecer sintética e manter a natureza.');
                if($anterior&&($tipo==='SINTETICA'&&$anterior['tipo_categoria']==='ANALITICA'||$natureza!==$anterior['natureza'])&&self::temVinculos($db,$empresa,$id))throw new DomainException('Categoria com vínculos financeiros ou comerciais não pode mudar de natureza nem tornar-se sintética.');
                if($id){
                    $db->prepare('UPDATE categorias_financeiras SET nome=?,natureza=?,tipo_categoria=?,categoria_pai_id=? WHERE empresa_id=? AND id=?')->execute([trim($nome),$natureza,$tipo,$pai,$empresa,$id]);
                }else{
                    $db->prepare('INSERT INTO categorias_financeiras(empresa_id,nome,natureza,tipo_categoria,categoria_pai_id) VALUES(?,?,?,?,?)')->execute([$empresa,trim($nome),$natureza,$tipo,$pai]);$id=(int)$db->lastInsertId();
                }
            }else throw new DomainException('Operação inválida.');
            Permissoes::auditar($db,$u,'cadastros.'.$acao,'categorias_financeiras empresa='.$empresa.' registro='.$id);
            $db->commit();
        }catch(\Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    }
}
