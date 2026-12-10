<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Comercial\Servicos;

use DomainException;
use PDO;
use Fulcrum\Modulos\Financeiro\Servicos\Titulos;
use Fulcrum\Nucleo\Permissoes;

final class ReajusteAntecipado
{
    /** Regra compartilhada para proteger parcelas com movimentação ou vencidas. */
    public static function elegivel(array $titulo,array $parcelas,int $parcela,string $competencia,string $hoje,bool $possuiBaixa):bool
    {
        return !$titulo['cancelado'] && $titulo['data_competencia'] >= $competencia
            && count($parcelas) === 1 && (int)$parcelas[0]['id'] === $parcela
            && Titulos::centavos((string)$parcelas[0]['valor']) === Titulos::centavos((string)$titulo['valor'])
            && $parcelas[0]['vencimento'] > $hoje && !$possuiBaixa;
    }

    public static function executar(PDO $central, int $usuario, int $org, int $empresa, int $contrato,
        string $competencia, string $taxa, string $motivo, ?string $confirmacao = null): array
    {
        $db = Contratos::contexto($central, $usuario, $org, $empresa, 'comercial.editar');
        Contratos::contexto($central, $usuario, $org, $empresa, 'comercial.cobrar');
        Contratos::contexto($central, $usuario, $org, $empresa, 'financeiro.editar');
        $motivo = trim($motivo);
        if ($motivo === '' || !mb_check_encoding($motivo, 'UTF-8') || mb_strlen($motivo) > 250) {
            throw new DomainException('Informe o motivo do reajuste, até 250 caracteres.');
        }
        if (CalendarioContratual::data($competencia)->format('d') !== '01') {
            throw new DomainException('Informe o primeiro dia da competência.');
        }
        ValoresContratuais::percentual('0', $taxa);
        if (Titulos::centavos($taxa) === 0) throw new DomainException('Informe um percentual positivo.');
        $taxa = Titulos::decimal(Titulos::centavos($taxa));
        $hoje = date('Y-m-d');

        $db->beginTransaction();
        try {
            $s = $db->prepare('SELECT id FROM empresas WHERE id=? AND ativa=1 FOR UPDATE');
            $s->execute([$empresa]);
            if (!$s->fetchColumn()) throw new DomainException('Empresa indisponível.');
            $s = $db->prepare("SELECT id FROM contratos WHERE empresa_id=? AND id=? AND modalidade_cobranca='ANTECIPADA'
                AND situacao IN ('ATIVO','SUSPENSO') FOR UPDATE");
            $s->execute([$empresa, $contrato]);
            if (!$s->fetchColumn()) throw new DomainException('Contrato indisponível para reajuste.');

            $s = $db->prepare('SELECT cp.numero, cp.parcela_id, p.titulo_id
                FROM contratos_parcelas cp JOIN parcelas_financeiras p ON p.empresa_id=cp.empresa_id AND p.id=cp.parcela_id
                WHERE cp.empresa_id=? AND cp.contrato_id=? ORDER BY p.titulo_id,cp.numero');
            $s->execute([$empresa, $contrato]);
            $candidatas = $s->fetchAll(PDO::FETCH_ASSOC);
            $titulo = $db->prepare('SELECT data_competencia,valor,cancelado FROM titulos_financeiros WHERE empresa_id=? AND id=? FOR UPDATE');
            $parcelas = $db->prepare('SELECT id,valor,vencimento FROM parcelas_financeiras WHERE empresa_id=? AND titulo_id=? ORDER BY id FOR UPDATE');
            $baixas = $db->prepare('SELECT id FROM baixas_financeiras WHERE empresa_id=? AND parcela_id=? LIMIT 1 FOR UPDATE');
            $linhas = [];
            $impacto = 0;
            foreach ($candidatas as $candidata) {
                $titulo->execute([$empresa, $candidata['titulo_id']]);
                $t = $titulo->fetch(PDO::FETCH_ASSOC);
                if (!$t || $t['cancelado'] || $t['data_competencia'] < $competencia) continue;
                $parcelas->execute([$empresa, $candidata['titulo_id']]);
                $ps = $parcelas->fetchAll(PDO::FETCH_ASSOC);
                $baixas->execute([$empresa, $candidata['parcela_id']]);
                if (!self::elegivel($t,$ps,(int)$candidata['parcela_id'],$competencia,$hoje,(bool)$baixas->fetchColumn())) continue;

                $antes = Titulos::centavos($t['valor']);
                $aumento = Titulos::centavos(ValoresContratuais::percentual($t['valor'], $taxa));
                if ($aumento === 0) continue;
                if ($antes + $aumento > 999999999999999) throw new DomainException('O reajuste excede o limite de valor de uma parcela.');
                $linhas[] = $candidata + ['competencia'=>$t['data_competencia'], 'vencimento'=>$ps[0]['vencimento'],
                    'antes'=>$t['valor'], 'depois'=>Titulos::decimal($antes + $aumento)];
                $impacto += $aumento;
            }
            $chave = hash('sha256', serialize([$empresa, $contrato, $usuario, $competencia, $taxa, $motivo, $linhas]));
            if ($confirmacao !== null) {
                if (!$linhas || !hash_equals($chave, $confirmacao)) {
                    throw new DomainException('A prévia mudou ou já foi aplicada. Confira uma nova prévia.');
                }
                $registro = "empresa=$empresa contrato=$contrato chave=$chave";
                $s = $db->prepare("SELECT id FROM auditoria WHERE acao='comercial.reajuste_antecipado' AND detalhes=? LIMIT 1");
                $s->execute([$registro]);
                if ($s->fetchColumn()) throw new DomainException('Este reajuste já foi aplicado.');

                $atualizarTitulo = $db->prepare('UPDATE titulos_financeiros SET valor=? WHERE empresa_id=? AND id=?');
                $atualizarParcela = $db->prepare('UPDATE parcelas_financeiras SET valor=? WHERE empresa_id=? AND id=?');
                foreach ($linhas as $linha) {
                    $atualizarTitulo->execute([$linha['depois'], $empresa, $linha['titulo_id']]);
                    $atualizarParcela->execute([$linha['depois'], $empresa, $linha['parcela_id']]);
                    Permissoes::auditar($db, $usuario, 'comercial.reajuste_parcela',
                        "$registro parcela={$linha['parcela_id']} titulo={$linha['titulo_id']} antes={$linha['antes']} depois={$linha['depois']}");
                }
                Permissoes::auditar($db, $usuario, 'comercial.reajuste_antecipado', $registro);
                Permissoes::auditar($db, $usuario, 'comercial.reajuste_motivo', "$registro competencia=$competencia percentual=$taxa motivo=$motivo");
            }
            $db->commit();
            return ['chave'=>$chave, 'linhas'=>$linhas, 'impacto'=>Titulos::decimal($impacto), 'taxa'=>$taxa, 'motivo'=>$motivo];
        } catch (\Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            throw $e;
        }
    }
}
