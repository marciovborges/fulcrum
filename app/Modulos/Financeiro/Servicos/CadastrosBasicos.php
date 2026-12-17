<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Financeiro\Servicos;
use PDO;
use DomainException;
use Fulcrum\Nucleo\ContextoEmpresa;
use Fulcrum\Nucleo\Permissoes;
final class CadastrosBasicos {
    public const TIPOS=[
        'pessoas'=>['Pessoas','ativa',['nome','apelido','tipo','documento','email','telefone','nome_fantasia','cep','logradouro','numero','complemento','bairro','municipio','uf','inscricao_estadual','inscricao_municipal','cliente','fornecedor','funcionario','socio']],
        'contas_financeiras'=>['Contas financeiras','ativa',['nome','tipo']],
        'categorias_financeiras'=>['Categorias financeiras','ativa',['nome','natureza','tipo_categoria','categoria_pai_id']],
        'centros_custo'=>['Centros de custo','ativo',['nome']]
    ];
    public static function contexto(PDO $central,int $u,int $org,string $permissao): array {
        $db=ContextoEmpresa::banco($central,$u,$org);
        $ids=ContextoEmpresa::atuais($db,$u);
        $admin=Permissoes::organizacao($central,$u,$org);
        $empresas=array_filter(ContextoEmpresa::listar($db,$u),static fn($e)=>in_array((int)$e['id'],$ids,true)&&($admin||Permissoes::empresa($central,$u,$org,(int)$e['id'],$permissao)));
        return [$db,array_values($empresas)];
    }
    public static function listar(PDO $db,string $tipo,array $empresas): array {
        if(!isset(self::TIPOS[$tipo]))throw new DomainException('Cadastro inválido.');
        if(!$empresas)return [];
        if($tipo==='categorias_financeiras')return CategoriasFinanceiras::arvore($db,array_map('intval',array_column($empresas,'id')));
        $ids=array_map('intval',array_column($empresas,'id'));
        $campos=implode(',',self::TIPOS[$tipo][2]);
        $estado=self::TIPOS[$tipo][1];
        $s=$db->prepare("SELECT id,empresa_id,$campos,$estado FROM $tipo WHERE empresa_id IN (".implode(',',array_fill(0,count($ids),'?')).") ORDER BY nome,id LIMIT 200");
        $s->execute($ids);return $s->fetchAll(PDO::FETCH_ASSOC);
    }
    public static function paginar(PDO $db,string $tipo,array $empresas,array $filtros): array {
        if(!isset(self::TIPOS[$tipo]))throw new DomainException('Cadastro inválido.');
        if($tipo==='categorias_financeiras')return CategoriasFinanceiras::paginar($db,$empresas,$filtros);
        $busca=$filtros['busca']??'';$situacao=$filtros['situacao']??'';$empresa=$filtros['empresa']??'';
        $pagina=filter_var($filtros['pagina']??1,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>100000]]);
        if($pagina===false||!is_string($busca)||!mb_check_encoding($busca,'UTF-8')||mb_strlen($busca)>180||!in_array($situacao,['','1','0'],true)||!is_string($empresa))throw new DomainException('Filtro inválido.');
        $ids=array_map('intval',array_column($empresas,'id'));
        if($empresa!==''){
            $id=filter_var($empresa,FILTER_VALIDATE_INT);
            if(!$id||!in_array($id,$ids,true))throw new DomainException('Empresa não autorizada.');
            $ids=[$id];
        }
        if(!$ids)return ['registros'=>[],'total'=>0,'pagina'=>1,'limite'=>50];
        $estado=self::TIPOS[$tipo][1];$campos=implode(',',self::TIPOS[$tipo][2]);
        $where=' WHERE empresa_id IN ('.implode(',',array_fill(0,count($ids),'?')).')';$args=$ids;
        if(trim($busca)!==''){
            $termo=trim($busca);
            $condicoes=['CONVERT(nome USING utf8mb4) COLLATE utf8mb4_unicode_ci LIKE CONCAT(CHAR(37),REPLACE(REPLACE(REPLACE(CONVERT(? USING utf8mb4),CHAR(33),CHAR(33,33)),CHAR(37),CHAR(33,37)),CHAR(95),CHAR(33,95)),CHAR(37)) COLLATE utf8mb4_unicode_ci ESCAPE CHAR(33)'];$args[]=$termo;
            if($tipo==='pessoas'){
                $condicoes[]='CONVERT(nome_fantasia USING utf8mb4) COLLATE utf8mb4_unicode_ci LIKE CONCAT(CHAR(37),REPLACE(REPLACE(REPLACE(CONVERT(? USING utf8mb4),CHAR(33),CHAR(33,33)),CHAR(37),CHAR(33,37)),CHAR(95),CHAR(33,95)),CHAR(37)) COLLATE utf8mb4_unicode_ci ESCAPE CHAR(33)';$args[]=$termo;
                $condicoes[]='CONVERT(apelido USING utf8mb4) COLLATE utf8mb4_unicode_ci LIKE CONCAT(CHAR(37),REPLACE(REPLACE(REPLACE(CONVERT(? USING utf8mb4),CHAR(33),CHAR(33,33)),CHAR(37),CHAR(33,37)),CHAR(95),CHAR(33,95)),CHAR(37)) COLLATE utf8mb4_unicode_ci ESCAPE CHAR(33)';$args[]=$termo;
                $doc=DocumentosPessoa::normalizar($termo);
                if(preg_match('/^[A-Z0-9]{1,14}$/D',$doc)){
                    $condicoes[]="CONVERT(documento USING utf8mb4) COLLATE utf8mb4_unicode_ci LIKE CONVERT(? USING utf8mb4) COLLATE utf8mb4_unicode_ci";
                    $args[]='%'.$doc.'%';
                }
            }
            $where.=' AND ('.implode(' OR ',$condicoes).')';
        }
        if($situacao!==''){$where.=" AND $estado=?";$args[]=(int)$situacao;}
        $s=$db->prepare("SELECT COUNT(*) FROM $tipo".$where);$s->execute($args);$total=(int)$s->fetchColumn();
        $pagina=min($pagina,max(1,(int)ceil($total/50)));$offset=($pagina-1)*50;
        $s=$db->prepare("SELECT id,empresa_id,$campos,$estado FROM $tipo".$where." ORDER BY nome,id,empresa_id LIMIT 50 OFFSET ".$offset);
        $s->execute($args);
        return ['registros'=>$s->fetchAll(PDO::FETCH_ASSOC),'total'=>$total,'pagina'=>$pagina,'limite'=>50];
    }
    public static function salvar(PDO $central,int $u,int $org,array $dados): void {
        $tipo=$dados['tipo_cadastro']??null;
        if(!is_string($tipo)||!isset(self::TIPOS[$tipo]))throw new DomainException('Cadastro inválido.');
        [$db,$empresas]=self::contexto($central,$u,$org,'cadastros.editar');
        $empresa=filter_var($dados['empresa_id']??null,FILTER_VALIDATE_INT);
        if(!$empresa||!in_array($empresa,array_map('intval',array_column($empresas,'id')),true))throw new DomainException('Empresa não autorizada.');
        $id=filter_var($dados['id']??0,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
        if($id===false)throw new DomainException('Registro inválido.');
        if($tipo==='categorias_financeiras'){CategoriasFinanceiras::salvar($db,$u,$empresa,$id,$dados);return;}
        $acao=$dados['operacao']??'salvar';
        $estado=self::TIPOS[$tipo][1];
        $db->beginTransaction();
        try{
            if($id){
                $s=$db->prepare("SELECT * FROM $tipo WHERE id=? AND empresa_id=? FOR UPDATE");
                $s->execute([$id,$empresa]);$anterior=$s->fetch(PDO::FETCH_ASSOC);if(!$anterior)throw new DomainException('Registro não autorizado.');
            }
            if($acao==='estado'&&$id){
                $v=$dados['ativo']??null;if(!in_array($v,['0','1'],true))throw new DomainException('Estado inválido.');
                $db->prepare("UPDATE $tipo SET $estado=? WHERE id=? AND empresa_id=?")->execute([(int)$v,$id,$empresa]);
            }elseif($acao==='salvar'){
                $campos=self::TIPOS[$tipo][2];$valores=[];
                foreach($campos as $campo){
                    if($id&&$tipo==='pessoas'&&!array_key_exists($campo,$dados)){$valores[]=$anterior[$campo];continue;}
                    $v=$dados[$campo]??'';
                    if(!is_string($v))throw new DomainException('Campo inválido.');
                    $v=trim($v);
                    if(in_array($campo,['cliente','fornecedor','funcionario','socio'],true)){if(!in_array($v,['','0','1'],true))throw new DomainException('Classificação inválida.');if($campo==='funcionario'&&$v==='1'&&($dados['tipo']??$anterior['tipo']??null)!=='FISICA')throw new DomainException('Funcionário deve ser pessoa física.');$valores[]=$v==='1'?1:0;continue;}
                    if($campo==='nome'&&($v===''||mb_strlen($v)>($tipo==='pessoas'?180:150)))throw new DomainException('Nome inválido.');
                    if($campo==='tipo'&&!in_array($v,$tipo==='pessoas'?['FISICA','JURIDICA']:['CAIXA','BANCO','CARTEIRA'],true))throw new DomainException('Tipo inválido.');
                    if($campo==='natureza'&&!in_array($v,['RECEITA','DESPESA'],true))throw new DomainException('Natureza inválida.');
                    if($campo==='documento'){$v=DocumentosPessoa::normalizar($v);}
                    if($campo==='email'&&$v!==''&&(!filter_var($v,FILTER_VALIDATE_EMAIL)||mb_strlen($v)>190))throw new DomainException('E-mail inválido.');
                    if($campo==='telefone'&&mb_strlen($v)>40)throw new DomainException('Telefone inválido.');
                    $limites=['apelido'=>120,'nome_fantasia'=>180,'logradouro'=>180,'numero'=>30,'complemento'=>120,'bairro'=>120,'municipio'=>120,'inscricao_estadual'=>30,'inscricao_municipal'=>30];
                    if(isset($limites[$campo])&&(!mb_check_encoding($v,'UTF-8')||mb_strlen($v)>$limites[$campo]))throw new DomainException('Campo inválido: '.$campo);
                    if($campo==='cep'){$v=str_replace('-','',$v);if($v!==''&&!preg_match('/^\d{8}$/D',$v))throw new DomainException('CEP inválido.');}
                    if($campo==='uf'){$v=strtoupper($v);if($v!==''&&!in_array($v,explode(' ','AC AL AP AM BA CE DF ES GO MA MT MS MG PA PB PR PE PI RJ RN RS RO RR SC SP SE TO'),true))throw new DomainException('UF inválida.');}
                    $valores[]=$v===''?null:$v;
                }
                if($tipo==='pessoas'){
                    $registro=array_combine($campos,$valores);
                    if((int)$registro['funcionario']===1&&$registro['tipo']!=='FISICA')throw new DomainException('Funcionário deve ser pessoa física.');
                    $doc=$registro['documento'];
                    if($doc!==null&&(!$id||$doc!==$anterior['documento']||$registro['tipo']!==$anterior['tipo'])){
                        if(!DocumentosPessoa::valido($doc,$registro['tipo']))throw new DomainException('CPF/CNPJ inválido para o tipo de pessoa.');
                    }
                }
                if($id){$sql="UPDATE $tipo SET ".implode('=?,',$campos)."=? WHERE id=? AND empresa_id=?";$valores[]=$id;$valores[]=$empresa;}
                else{$sql="INSERT INTO $tipo (empresa_id,".implode(',',$campos).") VALUES (".implode(',',array_fill(0,count($campos)+1,'?')).")";array_unshift($valores,$empresa);}
                try{$db->prepare($sql)->execute($valores);}
                catch(\PDOException $e){
                    if($tipo==='pessoas'&&(int)($e->errorInfo[1]??0)===1062&&str_contains((string)($e->errorInfo[2]??''),'uq_pessoa_documento')){
                        throw new DomainException('CPF/CNPJ já cadastrado nesta empresa, inclusive em registros inativos.',0,$e);
                    }
                    throw $e;
                }
                if(!$id)$id=(int)$db->lastInsertId();
            }else throw new DomainException('Operação inválida.');
            Permissoes::auditar($db,$u,'cadastros.'.$acao,$tipo.' empresa='.$empresa.' registro='.$id);
            $db->commit();
        }catch(\Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    }
}
