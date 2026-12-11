<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Comercial\Servicos;
use PDO;
final class Indicadores {
    // Uso interno: o chamador deve validar identidade e acesso à empresa.
    public static function consultar(PDO $db,int|array $empresa,string $hoje):array {
        $d=CalendarioContratual::data($hoje);
        $ids=is_array($empresa)?$empresa:[$empresa];
        if(!$ids||array_filter($ids,static fn($id)=>!is_int($id)||$id<1))throw new \DomainException('Empresas inválidas.');
        $ids=array_values(array_unique($ids));$marcas=implode(',',array_fill(0,count($ids),'?'));
        $mes=$d->format('Y-m-01');$limite=$d->modify('+30 days')->format('Y-m-d');
        $s=$db->prepare("SELECT COUNT(*) total,
        COALESCE(SUM(CASE WHEN c.situacao='ATIVO' AND c.inicio<=? AND (c.termino IS NULL OR c.termino>=?) THEN 1 ELSE 0 END),0) ativos,
        COALESCE(SUM(CASE WHEN c.situacao='SUSPENSO' THEN 1 ELSE 0 END),0) suspensos,
        COALESCE(SUM(CASE WHEN c.situacao IN ('ATIVO','SUSPENSO') AND c.termino BETWEEN ? AND ? THEN 1 ELSE 0 END),0) vencendo,
        COALESCE(SUM(CASE WHEN c.situacao='ATIVO' AND c.inicio<=? AND (c.termino IS NULL OR c.termino>=?) AND c.primeira_competencia<=? THEN COALESCE((SELECT v.valor FROM contratos_valores v WHERE v.empresa_id=c.empresa_id AND v.contrato_id=c.id AND v.competencia<=? ORDER BY v.competencia DESC LIMIT 1),0) ELSE 0 END),0) mrr
        FROM contratos c WHERE c.empresa_id IN ($marcas)");
        $s->execute([$hoje,$hoje,$hoje,$limite,$hoje,$hoje,$mes,$mes,...$ids]);$v=$s->fetch(PDO::FETCH_ASSOC);
        // Multiplicação decimal no banco evita conversão para ponto flutuante.
        $s=$db->prepare('SELECT CAST(CAST(? AS DECIMAL(40,2))*12 AS DECIMAL(42,2))');$s->execute([(string)$v['mrr']]);$arr=(string)$s->fetchColumn();
        return ['Contratos cadastrados'=>(string)$v['total'],'Ativos e vigentes'=>(string)$v['ativos'],'Suspensos (situação cadastrada)'=>(string)$v['suspensos'],'Término nos próximos 30 dias'=>(string)$v['vencendo'],'MRR nominal'=>self::moeda((string)$v['mrr']),'ARR nominal (MRR × 12)'=>self::moeda($arr)];
    }
    public static function financeiros(PDO $db,int|array $empresa,string $hoje):array {
        $ids=is_array($empresa)?$empresa:[$empresa];
        if(!$ids||array_filter($ids,static fn($id)=>!is_int($id)||$id<1))throw new \DomainException('Empresas inválidas.');
        $ids=array_values(array_unique($ids));$marcas=implode(',',array_fill(0,count($ids),'?'));
        $mes=CalendarioContratual::data($hoje)->format('Y-m-01');
        $s=$db->prepare("SELECT COALESCE(SUM(GREATEST(saldo,0)),0) aberto,
        COALESCE(SUM(CASE WHEN vencimento<? THEN GREATEST(saldo,0) ELSE 0 END),0) vencido,
        COALESCE(SUM(CASE WHEN vencimento<? AND saldo>0 THEN 1 ELSE 0 END),0) parcelas_vencidas
        FROM (SELECT p.vencimento,p.valor-COALESCE((SELECT SUM(CASE WHEN b.estorno_de IS NULL THEN b.principal ELSE -b.principal END) FROM baixas_financeiras b WHERE b.empresa_id=p.empresa_id AND b.parcela_id=p.id AND b.data_baixa<=?),0) saldo
        FROM contratos_cobrancas cc JOIN titulos_financeiros t ON t.empresa_id=cc.empresa_id AND t.id=cc.titulo_id JOIN parcelas_financeiras p ON p.empresa_id=t.empresa_id AND p.titulo_id=t.id WHERE cc.empresa_id IN ($marcas) AND t.cancelado=0) x");
        $s->execute([$hoje,$hoje,$hoje,...$ids]);$v=$s->fetch(PDO::FETCH_ASSOC);
        $s=$db->prepare("SELECT cc.competencia,COUNT(*) quantidade,SUM(t.valor) total FROM contratos_cobrancas cc JOIN titulos_financeiros t ON t.empresa_id=cc.empresa_id AND t.id=cc.titulo_id WHERE cc.empresa_id IN ($marcas) AND t.cancelado=0 AND cc.competencia BETWEEN ? AND ? GROUP BY cc.competencia ORDER BY cc.competencia");
        $inicio=CalendarioContratual::data($mes)->modify('-11 months');
        $s->execute([...$ids,$inicio->format('Y-m-d'),$mes]);$dados=array_column($s->fetchAll(PDO::FETCH_ASSOC),null,'competencia');
        $historico=[];
        for($n=0;$n<12;$n++){
            $m=$inicio->modify('+'.$n.' months')->format('Y-m-d');
            $historico[]=['competencia'=>$m,'quantidade'=>(int)($dados[$m]['quantidade']??0),'total'=>self::moeda((string)($dados[$m]['total']??'0.00'))];
        }
        return ['resumo'=>['Saldo contratual em aberto'=>self::moeda((string)$v['aberto']),'Principal vencido'=>self::moeda((string)$v['vencido']),'Parcelas vencidas em aberto'=>(string)$v['parcelas_vencidas']],'historico'=>$historico];
    }
    public static function moeda(string $v):string {
        [$i,$f]=array_pad(explode('.',$v,2),2,'00');
        return 'R$ '.preg_replace('/\B(?=(\d{3})+(?!\d))/','.',$i).','.str_pad($f,2,'0');
    }
}
