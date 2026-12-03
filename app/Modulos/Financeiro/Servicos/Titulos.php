<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Financeiro\Servicos;
use PDO;
use DomainException;
use Fulcrum\Nucleo\Permissoes;
final class Titulos {
    public static function centavos(string $v):int {
        if(!preg_match('/^\d{1,13}(?:\.\d{1,2})?$/D',$v))throw new DomainException('Valor inválido.');
        $p=explode('.',$v);return (int)$p[0]*100+(int)str_pad($p[1]??'',2,'0');
    }
    public static function decimal(int $v):string{return intdiv($v,100).'.'.str_pad((string)($v%100),2,'0',STR_PAD_LEFT);}
    public static function observacoes(mixed $v):string {
        if(!is_string($v)||!mb_check_encoding($v,'UTF-8')||mb_strlen($v)>2000)throw new DomainException('Observações inválidas.');
        return trim($v);
    }
    private static function data(string $v):string {
        $d=\DateTimeImmutable::createFromFormat('!Y-m-d',$v);
        if(!$d||$d->format('Y-m-d')!==$v||$v<'1000-01-01')throw new DomainException('Data inválida.');
        return $v;
    }
    public static function criar(PDO $central,int $u,int $org,int $empresa,array $dados,array $parcelas,?array $anexo=null):int {
        [$db,$empresas]=CadastrosBasicos::contexto($central,$u,$org,'financeiro.editar');
        if(!in_array($empresa,array_map('intval',array_column($empresas,'id')),true))throw new DomainException('Empresa não autorizada.');
        $db->beginTransaction();
        try {
            $id=self::inserirNaTransacao($db,$u,$empresa,$dados,$parcelas);
            if($anexo!==null)Documentos::inserirNaTransacao($db,$u,$empresa,$id,$anexo);
            $db->commit();return $id;
        }catch(\Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    }
    // Uso interno: o chamador valida autorização e controla a transação.
    public static function inserirNaTransacao(PDO $db,int $u,int $empresa,array $dados,array $parcelas):int {
        if(!$db->inTransaction())throw new \LogicException('Transação obrigatória.');
        $natureza=$dados['natureza']??'';
        if(!in_array($natureza,['RECEITA','DESPESA'],true))throw new DomainException('Natureza inválida.');
        $descricao=trim((string)($dados['descricao']??''));
        if($descricao===''||mb_strlen($descricao)>250||!$parcelas||count($parcelas)>360)throw new DomainException('Título inválido.');
        $documento=trim((string)($dados['documento']??''));if(mb_strlen($documento)>100)throw new DomainException('Documento inválido.');
        $obs=self::observacoes($dados['observacoes']??'');
        $valor=self::centavos((string)($dados['valor']??''));
        $soma=0;$linhas=[];
        foreach($parcelas as $p){$v=self::centavos((string)$p['valor']);if($v<=0)throw new DomainException('Parcela inválida.');$soma+=$v;$linhas[]=[self::data((string)$p['vencimento']),self::decimal($v)];}
        if($valor<=0||$soma!==$valor)throw new DomainException('Soma das parcelas divergente.');
            $pessoa=(int)($dados['pessoa_id']??0);$categoria=(int)($dados['categoria_id']??0);$centro=(int)($dados['centro_custo_id']??0);
            $papel=$natureza==='RECEITA'?'cliente':'fornecedor';
            $s=$db->prepare("SELECT id FROM pessoas WHERE empresa_id=? AND id=? AND ativa=1 AND $papel=1 FOR UPDATE");$s->execute([$empresa,$pessoa]);if(!$s->fetchColumn())throw new DomainException('Pessoa inválida.');
            $s=$db->prepare('SELECT id FROM categorias_financeiras WHERE empresa_id=? AND id=? AND ativa=1 AND natureza=? FOR UPDATE');$s->execute([$empresa,$categoria,$natureza]);if(!$s->fetchColumn())throw new DomainException('Categoria inválida.');
            if($centro){$s=$db->prepare('SELECT id FROM centros_custo WHERE empresa_id=? AND id=? AND ativo=1 FOR UPDATE');$s->execute([$empresa,$centro]);if(!$s->fetchColumn())throw new DomainException('Centro inválido.');}
            $s=$db->prepare('INSERT INTO titulos_financeiros(empresa_id,pessoa_id,categoria_id,centro_custo_id,natureza,descricao,documento,observacoes,data_emissao,data_competencia,valor) VALUES(?,?,?,?,?,?,?,?,?,?,?)');
            $s->execute([$empresa,$pessoa,$categoria,$centro?:null,$natureza,$descricao,$documento===''?null:$documento,$obs===''?null:$obs,self::data((string)$dados['data_emissao']),self::data((string)$dados['data_competencia']),self::decimal($valor)]);
            $id=(int)$db->lastInsertId();
            $s=$db->prepare('INSERT INTO parcelas_financeiras(empresa_id,titulo_id,numero,vencimento,valor) VALUES(?,?,?,?,?)');
            foreach($linhas as $i=>$linha)$s->execute([$empresa,$id,$i+1,...$linha]);
            Permissoes::auditar($db,$u,'financeiro.titulo','empresa='.$empresa.' titulo='.$id);
            return $id;
    }
}
