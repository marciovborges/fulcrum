<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Financeiro\Servicos;
use PDO;
final class ConsultasFinanceiras {
    public static function parcelas(PDO $central,int $u,int $org,string $natureza):array {
        if(!in_array($natureza,['RECEITA','DESPESA'],true))throw new \DomainException('Natureza inválida.');
        [$db,$empresas]=CadastrosBasicos::contexto($central,$u,$org,'financeiro.consultar');
        if(!$empresas)return [];
        $ids=array_map('intval',array_column($empresas,'id'));
        $marcas=implode(',',array_fill(0,count($ids),'?'));
        $s=$db->prepare("SELECT p.id,p.titulo_id,p.empresa_id,p.numero,p.vencimento,p.valor,t.descricao,t.cancelado,pe.nome AS pessoa,p.valor-COALESCE(b.liquidado,0) AS saldo FROM parcelas_financeiras p JOIN titulos_financeiros t ON t.id=p.titulo_id AND t.empresa_id=p.empresa_id JOIN pessoas pe ON pe.id=t.pessoa_id AND pe.empresa_id=t.empresa_id LEFT JOIN (SELECT empresa_id,parcela_id,SUM(CASE WHEN estorno_de IS NULL THEN principal ELSE -principal END) liquidado FROM baixas_financeiras WHERE empresa_id IN ($marcas) GROUP BY empresa_id,parcela_id) b ON b.empresa_id=p.empresa_id AND b.parcela_id=p.id WHERE p.empresa_id IN ($marcas) AND t.natureza=? ORDER BY p.vencimento,p.id LIMIT 200");
        $s->execute([...$ids,...$ids,$natureza]);return $s->fetchAll(PDO::FETCH_ASSOC);
    }
}
