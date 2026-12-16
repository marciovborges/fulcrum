<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Comercial\Visoes;

final class CarteiraContratos
{
    private static function escapar(string $valor): string
    {
        return htmlspecialchars($valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /** Apelido em destaque; nome/razão social e nome fantasia como identificação complementar. */
    public static function cliente(array $contrato): string
    {
        $nomes = [];
        $vistos = [];
        foreach (['apelido', 'cliente', 'nome_fantasia'] as $campo) {
            $nome = trim((string)($contrato[$campo] ?? ''));
            $chave = mb_strtolower($nome, 'UTF-8');
            if ($nome === '' || isset($vistos[$chave])) {
                continue;
            }
            $vistos[$chave] = true;
            $nomes[] = self::escapar($nome);
        }
        if ($nomes === []) {
            return '—';
        }
        $html = '<strong>'.array_shift($nomes).'</strong>';
        foreach ($nomes as $nome) {
            $html .= '<br><small>'.$nome.'</small>';
        }
        return $html;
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
