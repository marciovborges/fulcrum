<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Comercial\Visoes;

final class CarteiraContratos
{
    /** Mesmo padrão visual do cadastro de pessoas e do Financeiro. */
    public static function cliente(array $contrato): string
    {
        return \Fulcrum\Nucleo\IdentificacaoPessoa::renderizar(
            $contrato['cliente'] ?? null, $contrato['nome_fantasia'] ?? null, $contrato['apelido'] ?? null
        );
    }

    /** Os vínculos são o histórico de geração, não o estado de pagamento ou a previsão futura. */
    public static function parcelas(array $contrato): string
    {
        $parcelas = (int)($contrato['parcelas_geradas'] ?? 0);
        $cobrancas = (int)($contrato['cobrancas_geradas'] ?? 0);
        $recorrente = ($contrato['modalidade_cobranca'] ?? '') === 'RECORRENTE';
        $detalhes = [];
        if ($parcelas > 0) {
            $detalhes[] = $parcelas.($parcelas === 1 ? ' parcela' : ' parcelas');
        }
        if ($cobrancas > 0) {
            $detalhes[] = $cobrancas.($cobrancas === 1 ? ' cobrança' : ' cobranças');
        }
        if ($parcelas > 0) {
            $classe = 'quitado';
            $rotulo = 'Geradas';
        } elseif ($cobrancas > 0) {
            $classe = 'aberto';
            $rotulo = 'Cobranças emitidas';
        } else {
            $classe = $recorrente ? 'cancelado' : 'parcial';
            $rotulo = $recorrente ? 'Sem cobranças' : 'Não geradas';
        }
        return '<span class="situacao-financeira '.$classe.'">'.$rotulo.'</span>'
            .($detalhes ? '<br><small>'.implode(' / ', $detalhes).'</small>' : '')
            .($recorrente ? '<br><small>Recorrente</small>' : '');
    }
}
