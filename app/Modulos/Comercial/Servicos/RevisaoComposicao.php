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
}
