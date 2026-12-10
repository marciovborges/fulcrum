<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Comercial\Servicos;

use PDO;
use DomainException;
use Fulcrum\Nucleo\Permissoes;

final class ManutencaoParcela
{
    // Alterações de valor ficam reservadas ao reajuste contratual.
    public static function alterar(PDO $central,int $u,int $org,int $empresa,int $contrato,int $numero,string $vencimento,int $forma,string $motivo):void
    {
        $db=Contratos::contexto($central,$u,$org,$empresa,'comercial.editar');
        Contratos::contexto($central,$u,$org,$empresa,'comercial.cobrar');
        Contratos::contexto($central,$u,$org,$empresa,'financeiro.editar');
        CalendarioContratual::data($vencimento);
        $motivo=trim($motivo);
        if($numero<1||$forma<1||$motivo===''||!mb_check_encoding($motivo,'UTF-8')||mb_strlen($motivo)>250)throw new DomainException('Dados da alteração inválidos.');
        $db->beginTransaction();
        try{
            $s=$db->prepare("SELECT id FROM contratos WHERE empresa_id=? AND id=? AND modalidade_cobranca='ANTECIPADA' AND situacao IN ('ATIVO','SUSPENSO') FOR UPDATE");
            $s->execute([$empresa,$contrato]);
            if(!$s->fetchColumn())throw new DomainException('Contrato indisponível.');
            $s=$db->prepare('SELECT cp.parcela_id,cp.forma_pagamento_id,p.titulo_id FROM contratos_parcelas cp JOIN parcelas_financeiras p ON p.empresa_id=cp.empresa_id AND p.id=cp.parcela_id WHERE cp.empresa_id=? AND cp.contrato_id=? AND cp.numero=?');
            $s->execute([$empresa,$contrato,$numero]);$v=$s->fetch(PDO::FETCH_ASSOC);
            if(!$v)throw new DomainException('Parcela indisponível.');
            $s=$db->prepare("SELECT id FROM titulos_financeiros WHERE empresa_id=? AND id=? AND cancelado=0 AND natureza='RECEITA' FOR UPDATE");
            $s->execute([$empresa,$v['titulo_id']]);
            if(!$s->fetchColumn())throw new DomainException('Título indisponível.');
            $s=$db->prepare('SELECT id,vencimento FROM parcelas_financeiras WHERE empresa_id=? AND titulo_id=? ORDER BY id FOR UPDATE');
            $s->execute([$empresa,$v['titulo_id']]);$ps=$s->fetchAll(PDO::FETCH_ASSOC);
            if(count($ps)!==1||(int)$ps[0]['id']!==(int)$v['parcela_id'])throw new DomainException('Composição financeira incompatível.');
            $s=$db->prepare('SELECT id FROM baixas_financeiras WHERE empresa_id=? AND parcela_id=? LIMIT 1 FOR UPDATE');
            $s->execute([$empresa,$v['parcela_id']]);
            if($s->fetchColumn())throw new DomainException('Parcela possui histórico de recebimento.');
            $s=$db->prepare('SELECT id FROM vendas_formas_pagamento WHERE empresa_id=? AND id=? AND ativo=1 FOR UPDATE');
            $s->execute([$empresa,$forma]);
            if(!$s->fetchColumn())throw new DomainException('Forma de pagamento inválida.');
            $db->prepare('UPDATE parcelas_financeiras SET vencimento=? WHERE empresa_id=? AND id=?')->execute([$vencimento,$empresa,$v['parcela_id']]);
            $db->prepare('UPDATE contratos_parcelas SET forma_pagamento_id=? WHERE empresa_id=? AND contrato_id=? AND numero=?')->execute([$forma,$empresa,$contrato,$numero]);
            Permissoes::auditar($db,$u,'comercial.alterar_parcela',"empresa=$empresa contrato=$contrato parcela=$numero vencimento_anterior={$ps[0]['vencimento']} vencimento=$vencimento forma_anterior={$v['forma_pagamento_id']} forma=$forma motivo=$motivo");
            $db->commit();
        }catch(\Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    }
}
