<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Comercial\Servicos;

use PDO;
use DomainException;
use Fulcrum\Nucleo\Permissoes;

final class ManutencaoParcela
{
    public static function alterar(PDO $central,int $u,int $org,int $empresa,int $contrato,int $numero,string $vencimento,int $forma,string $motivo,?string $valor=null,?int $categoria=null,?int $centro=null):void
    {
        $db=Contratos::contexto($central,$u,$org,$empresa,'comercial.editar');
        Contratos::contexto($central,$u,$org,$empresa,'comercial.cobrar');
        Contratos::contexto($central,$u,$org,$empresa,'financeiro.editar');
        CalendarioContratual::data($vencimento);
        $motivo=trim($motivo);
        if($numero<1||$forma<1||$motivo===''||!mb_check_encoding($motivo,'UTF-8')||mb_strlen($motivo)>250)throw new DomainException('Dados da alteração inválidos.');
        $db->beginTransaction();
        try{
            $s=$db->prepare('SELECT id FROM empresas WHERE id=? AND ativa=1 FOR UPDATE');$s->execute([$empresa]);
            if(!$s->fetchColumn())throw new DomainException('Empresa indisponível.');
            $s=$db->prepare("SELECT id FROM contratos WHERE empresa_id=? AND id=? AND modalidade_cobranca='ANTECIPADA' AND situacao IN ('ATIVO','SUSPENSO') FOR UPDATE");
            $s->execute([$empresa,$contrato]);
            if(!$s->fetchColumn())throw new DomainException('Contrato indisponível.');
            $s=$db->prepare('SELECT cp.parcela_id,cp.forma_pagamento_id,p.titulo_id FROM contratos_parcelas cp JOIN parcelas_financeiras p ON p.empresa_id=cp.empresa_id AND p.id=cp.parcela_id WHERE cp.empresa_id=? AND cp.contrato_id=? AND cp.numero=?');
            $s->execute([$empresa,$contrato,$numero]);$v=$s->fetch(PDO::FETCH_ASSOC);
            if(!$v)throw new DomainException('Parcela indisponível.');
            $s=$db->prepare("SELECT id,valor,categoria_id,centro_custo_id FROM titulos_financeiros WHERE empresa_id=? AND id=? AND cancelado=0 AND natureza='RECEITA' FOR UPDATE");
            $s->execute([$empresa,$v['titulo_id']]);
            $t=$s->fetch(PDO::FETCH_ASSOC);if(!$t)throw new DomainException('Título indisponível.');
            $s=$db->prepare('SELECT id,vencimento,valor FROM parcelas_financeiras WHERE empresa_id=? AND titulo_id=? ORDER BY id FOR UPDATE');
            $s->execute([$empresa,$v['titulo_id']]);$ps=$s->fetchAll(PDO::FETCH_ASSOC);
            if(count($ps)!==1||(int)$ps[0]['id']!==(int)$v['parcela_id'])throw new DomainException('Composição financeira incompatível.');
            $s=$db->prepare('SELECT id FROM baixas_financeiras WHERE empresa_id=? AND parcela_id=? LIMIT 1 FOR UPDATE');
            $s->execute([$empresa,$v['parcela_id']]);
            if($s->fetchColumn())throw new DomainException('Parcela possui histórico de recebimento.');
            $s=$db->prepare('SELECT id FROM vendas_formas_pagamento WHERE empresa_id=? AND id=? AND ativo=1 FOR UPDATE');
            $s->execute([$empresa,$forma]);
            if(!$s->fetchColumn())throw new DomainException('Forma de pagamento inválida.');
            $novoValor=$valor===null?(string)$t['valor']:$valor;
            $centavos=\Fulcrum\Modulos\Financeiro\Servicos\Titulos::centavos($novoValor);
            if($centavos<=0)throw new DomainException('Valor da parcela inválido.');
            $novoValor=\Fulcrum\Modulos\Financeiro\Servicos\Titulos::decimal($centavos);
            if(\Fulcrum\Modulos\Financeiro\Servicos\Titulos::centavos((string)$ps[0]['valor'])!==\Fulcrum\Modulos\Financeiro\Servicos\Titulos::centavos((string)$t['valor']))throw new DomainException('Valores financeiros inconsistentes.');
            $novaCategoria=$categoria??(int)$t['categoria_id'];
            $novoCentro=$centro===null?$t['centro_custo_id']:($centro?:null);
            if($categoria!==null){
                $s=$db->prepare("SELECT id FROM categorias_financeiras WHERE empresa_id=? AND id=? AND ativa=1 AND natureza='RECEITA' FOR UPDATE");$s->execute([$empresa,$novaCategoria]);if(!$s->fetchColumn())throw new DomainException('Categoria inválida.');
            }
            if($centro!==null&&$novoCentro!==null){
                $s=$db->prepare('SELECT id FROM centros_custo WHERE empresa_id=? AND id=? AND ativo=1 FOR UPDATE');$s->execute([$empresa,$novoCentro]);if(!$s->fetchColumn())throw new DomainException('Centro de custo inválido.');
            }
            $db->prepare('UPDATE titulos_financeiros SET valor=?,categoria_id=?,centro_custo_id=? WHERE empresa_id=? AND id=?')->execute([$novoValor,$novaCategoria,$novoCentro,$empresa,$v['titulo_id']]);
            $db->prepare('UPDATE parcelas_financeiras SET vencimento=?,valor=? WHERE empresa_id=? AND id=?')->execute([$vencimento,$novoValor,$empresa,$v['parcela_id']]);
            $db->prepare('UPDATE contratos_parcelas SET forma_pagamento_id=? WHERE empresa_id=? AND contrato_id=? AND numero=?')->execute([$forma,$empresa,$contrato,$numero]);
            Permissoes::auditar($db,$u,'comercial.alterar_parcela',"empresa=$empresa contrato=$contrato parcela=$numero vencimento_anterior={$ps[0]['vencimento']} vencimento=$vencimento forma_anterior={$v['forma_pagamento_id']} forma=$forma valor_anterior={$t['valor']} valor=$novoValor categoria_anterior={$t['categoria_id']} categoria=$novaCategoria centro_anterior={$t['centro_custo_id']} centro=$novoCentro motivo=$motivo");
            $db->commit();
        }catch(\Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    }
    public static function cancelar(PDO $central,int $u,int $org,int $empresa,int $contrato,int $numero,string $motivo):void
    {
        $db=Contratos::contexto($central,$u,$org,$empresa,'comercial.editar');
        Contratos::contexto($central,$u,$org,$empresa,'comercial.cobrar');
        Contratos::contexto($central,$u,$org,$empresa,'financeiro.editar');
        $motivo=trim($motivo);
        if($numero<1||$motivo===''||!mb_check_encoding($motivo,'UTF-8')||mb_strlen($motivo)>250)throw new DomainException('Motivo ou parcela inválidos.');
        $db->beginTransaction();
        try{
            $s=$db->prepare('SELECT id FROM empresas WHERE id=? AND ativa=1 FOR UPDATE');$s->execute([$empresa]);
            if(!$s->fetchColumn())throw new DomainException('Empresa indisponível.');
            $s=$db->prepare("SELECT id FROM contratos WHERE empresa_id=? AND id=? AND modalidade_cobranca='ANTECIPADA' AND situacao IN ('ATIVO','SUSPENSO','ENCERRADO','CANCELADO') FOR UPDATE");
            $s->execute([$empresa,$contrato]);if(!$s->fetchColumn())throw new DomainException('Contrato indisponível.');
            $s=$db->prepare('SELECT cp.parcela_id,p.titulo_id FROM contratos_parcelas cp JOIN parcelas_financeiras p ON p.empresa_id=cp.empresa_id AND p.id=cp.parcela_id WHERE cp.empresa_id=? AND cp.contrato_id=? AND cp.numero=?');
            $s->execute([$empresa,$contrato,$numero]);$p=$s->fetch(PDO::FETCH_ASSOC);
            if(!$p)throw new DomainException('Parcela indisponível.');
            $s=$db->prepare("SELECT id FROM titulos_financeiros WHERE empresa_id=? AND id=? AND natureza='RECEITA' AND cancelado=0 FOR UPDATE");
            $s->execute([$empresa,$p['titulo_id']]);if(!$s->fetchColumn())throw new DomainException('Título indisponível.');
            $s=$db->prepare('SELECT id FROM parcelas_financeiras WHERE empresa_id=? AND titulo_id=? FOR UPDATE');
            $s->execute([$empresa,$p['titulo_id']]);$ids=$s->fetchAll(PDO::FETCH_COLUMN);
            if(count($ids)!==1||(int)$ids[0]!==(int)$p['parcela_id'])throw new DomainException('Composição financeira incompatível.');
            $s=$db->prepare('SELECT id FROM baixas_financeiras WHERE empresa_id=? AND parcela_id=? LIMIT 1 FOR UPDATE');
            $s->execute([$empresa,$p['parcela_id']]);if($s->fetchColumn())throw new DomainException('Parcela possui histórico de recebimento.');
            $db->prepare('UPDATE titulos_financeiros SET cancelado=1 WHERE empresa_id=? AND id=?')->execute([$empresa,$p['titulo_id']]);
            Permissoes::auditar($db,$u,'comercial.cancelar_parcela',"empresa=$empresa contrato=$contrato parcela=$numero titulo={$p['titulo_id']} motivo=$motivo");
            $db->commit();
        }catch(\Throwable $x){if($db->inTransaction())$db->rollBack();throw $x;}
    }

}
