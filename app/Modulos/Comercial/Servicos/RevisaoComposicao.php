<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Comercial\Servicos;

use PDO;
use DomainException;
use Fulcrum\Modulos\Financeiro\Servicos\Titulos;

final class RevisaoComposicao {
    /** Prepara a composição sem alterar contratos ou cobranças. */
    public static function preparar(PDO $db,int $empresa,array $dados):array {
        $itens=$dados['itens']??null;
        if(!is_array($itens))throw new DomainException('Informe os serviços contratados.');
        $composicao=ItensContratuais::preparar($db,$empresa,$itens);
        $ajustes=[];
        foreach(['acrescimo','desconto'] as $tipo){
            $valor=$dados[$tipo.'_global']??'0';
            $taxa=$dados[$tipo.'_percentual']??null;
            if(!is_string($valor)||($taxa!==null&&!is_string($taxa)))throw new DomainException('Ajuste contratual inválido.');
            if($taxa==='')$taxa=null;
            if($taxa!==null){
                if(Titulos::centavos($valor)!==0)throw new DomainException('Informe apenas um tipo de '.$tipo.'.');
                $valor=ValoresContratuais::percentual($composicao['total'],$taxa);
            }
            $ajustes[$tipo]=Titulos::decimal(Titulos::centavos($valor));
            $ajustes[$tipo.'_percentual']=$taxa;
        }
        $total=ValoresContratuais::ajustar($composicao['total'],$ajustes['acrescimo'],$ajustes['desconto']);
        if(Titulos::centavos($total)<=0)throw new DomainException('Valor contratual deve ser positivo.');
        return ['itens'=>$composicao['itens'],'subtotal'=>$composicao['total'],'total'=>$total,...$ajustes];
    }

    /** Registra snapshots completos na mesma transação da revisão. */
    public static function registrar(PDO $db,int $empresa,int $contrato,int $usuario,string $competencia,array $anterior,array $nova,?string $motivo=null):void {
        if(!$db->inTransaction())throw new \LogicException('Transação obrigatória.');
        $data=CalendarioContratual::data($competencia);
        if($data->format('d')!=='01')throw new DomainException('Competência inválida.');
        if($motivo!==null && (!mb_check_encoding($motivo,'UTF-8')||mb_strlen($motivo)>250))throw new DomainException('Motivo inválido.');
        $s=$db->prepare('INSERT INTO contratos_revisoes_composicao(empresa_id,contrato_id,usuario_id,competencia,anterior,nova,motivo) VALUES(?,?,?,?,?,?,?)');
        $s->execute([$empresa,$contrato,$usuario,$data->format('Y-m-d'),json_encode($anterior,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),json_encode($nova,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),$motivo]);
    }

    /** Revisão inicial: somente contratos sem emissão e sem reajustes posteriores. */
    public static function salvarInicial(PDO $central,int $usuario,int $org,int $empresa,int $contrato,array $dados):void {
        $db=Contratos::contexto($central,$usuario,$org,$empresa,'comercial.editar');
        $db->beginTransaction();
        try {
            $q=$db->prepare('SELECT id FROM empresas WHERE id=? AND ativa=1 FOR UPDATE');
            $q->execute([$empresa]);if(!$q->fetchColumn())throw new DomainException('Empresa indisponível.');
            $q=$db->prepare('SELECT * FROM contratos WHERE empresa_id=? AND id=? FOR UPDATE');
            $q->execute([$empresa,$contrato]);$c=$q->fetch(PDO::FETCH_ASSOC);
            if(!$c||!in_array($c['situacao'],['ATIVO','SUSPENSO'],true)||$c['modalidade_cobranca']!=='RECORRENTE')throw new DomainException('Contrato indisponível para revisão inicial.');
            foreach(['contratos_cobrancas','contratos_parcelas'] as $t){
                $q=$db->prepare("SELECT COUNT(*) FROM $t WHERE empresa_id=? AND contrato_id=?");
                $q->execute([$empresa,$contrato]);if((int)$q->fetchColumn()>0)throw new DomainException('Contrato possui cobranças emitidas; exige revisão por competência.');
            }
            $q=$db->prepare('SELECT competencia,valor FROM contratos_valores WHERE empresa_id=? AND contrato_id=? FOR UPDATE');
            $q->execute([$empresa,$contrato]);$valores=$q->fetchAll(PDO::FETCH_ASSOC);
            if(count($valores)!==1||$valores[0]['competencia']!==$c['primeira_competencia'])throw new DomainException('Contrato possui histórico de valores; exige revisão por competência.');
            $q=$db->prepare('SELECT * FROM contratos_itens WHERE empresa_id=? AND contrato_id=? ORDER BY id FOR UPDATE');
            $q->execute([$empresa,$contrato]);$itens=$q->fetchAll(PDO::FETCH_ASSOC);
            $anterior=['itens'=>$itens,'total'=>$valores[0]['valor'],'acrescimo'=>$c['acrescimo_original'],'desconto'=>$c['desconto_original'],'acrescimo_percentual'=>$c['acrescimo_percentual_original'],'desconto_percentual'=>$c['desconto_percentual_original']];
            $nova=self::preparar($db,$empresa,$dados);
            $motivo=$dados['motivo']??null;
            if($motivo!==null&&!is_string($motivo))throw new DomainException('Motivo inválido.');
            self::registrar($db,$empresa,$contrato,$usuario,$c['primeira_competencia'],$anterior,$nova,$motivo);
            $db->prepare('DELETE FROM contratos_itens WHERE empresa_id=? AND contrato_id=?')->execute([$empresa,$contrato]);
            ItensContratuais::inserir($db,$empresa,$contrato,$nova['itens']);
            $db->prepare('UPDATE contratos SET acrescimo_original=?,desconto_original=?,acrescimo_percentual_original=?,desconto_percentual_original=? WHERE empresa_id=? AND id=?')->execute([$nova['acrescimo'],$nova['desconto'],$nova['acrescimo_percentual'],$nova['desconto_percentual'],$empresa,$contrato]);
            $db->prepare('UPDATE contratos_valores SET valor=? WHERE empresa_id=? AND contrato_id=? AND competencia=?')->execute([$nova['total'],$empresa,$contrato,$c['primeira_competencia']]);
            \Fulcrum\Nucleo\Permissoes::auditar($db,$usuario,'comercial.revisar_composicao','empresa='.$empresa.' contrato='.$contrato.' valor='.$nova['total']);
            $db->commit();
        } catch(\Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    }
}
