<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Comercial\Servicos;
use PDO;
final class Indicadores {
    // Uso interno: o chamador deve validar identidade e acesso à empresa.
    public static function consultar(PDO $db,int $empresa,string $hoje):array {
        $d=CalendarioContratual::data($hoje);
        $mes=$d->format('Y-m-01');$limite=$d->modify('+30 days')->format('Y-m-d');
        $s=$db->prepare("SELECT COUNT(*) total,
        COALESCE(SUM(CASE WHEN c.situacao='ATIVO' AND c.inicio<=? AND (c.termino IS NULL OR c.termino>=?) THEN 1 ELSE 0 END),0) ativos,
        COALESCE(SUM(CASE WHEN c.situacao='SUSPENSO' THEN 1 ELSE 0 END),0) suspensos,
        COALESCE(SUM(CASE WHEN c.situacao IN ('ATIVO','SUSPENSO') AND c.termino BETWEEN ? AND ? THEN 1 ELSE 0 END),0) vencendo,
        COALESCE(SUM(CASE WHEN c.situacao='ATIVO' AND c.inicio<=? AND (c.termino IS NULL OR c.termino>=?) AND c.primeira_competencia<=? THEN COALESCE((SELECT v.valor FROM contratos_valores v WHERE v.empresa_id=c.empresa_id AND v.contrato_id=c.id AND v.competencia<=? ORDER BY v.competencia DESC LIMIT 1),0) ELSE 0 END),0) mrr
        FROM contratos c WHERE c.empresa_id=?");
        $s->execute([$hoje,$hoje,$hoje,$limite,$hoje,$hoje,$mes,$mes,$empresa]);$v=$s->fetch(PDO::FETCH_ASSOC);
        // Multiplicação decimal no banco evita conversão para ponto flutuante.
        $s=$db->prepare('SELECT CAST(CAST(? AS DECIMAL(40,2))*12 AS DECIMAL(42,2))');$s->execute([(string)$v['mrr']]);$arr=(string)$s->fetchColumn();
        return ['Contratos cadastrados'=>(string)$v['total'],'Ativos e vigentes'=>(string)$v['ativos'],'Suspensos (situação cadastrada)'=>(string)$v['suspensos'],'Término nos próximos 30 dias'=>(string)$v['vencendo'],'MRR nominal'=>self::moeda((string)$v['mrr']),'ARR nominal (MRR × 12)'=>self::moeda($arr)];
    }
    public static function moeda(string $v):string {
        [$i,$f]=array_pad(explode('.',$v,2),2,'00');
        return 'R$ '.preg_replace('/\B(?=(\d{3})+(?!\d))/','.',$i).','.str_pad($f,2,'0');
    }
}
