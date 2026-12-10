<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Financeiro\Servicos;
use PDO;
use DomainException;
use Fulcrum\Nucleo\Permissoes;
final class Movimentacoes {
    public static function cancelar(PDO $central,int $u,int $org,int $empresa,int $titulo):void {
        [$db,$emp]=CadastrosBasicos::contexto($central,$u,$org,'financeiro.editar');
        if(!in_array($empresa,array_map('intval',array_column($emp,'id')),true))throw new DomainException('Empresa não autorizada.');
        $db->beginTransaction();
        try {
            $s=$db->prepare('SELECT id FROM empresas WHERE id=? AND ativa=1 FOR UPDATE');$s->execute([$empresa]);
            if(!$s->fetchColumn())throw new DomainException('Empresa indisponível.');
            $s=$db->prepare('SELECT cancelado FROM titulos_financeiros WHERE empresa_id=? AND id=? FOR UPDATE');$s->execute([$empresa,$titulo]);$v=$s->fetchColumn();
            if($v===false||(int)$v!==0)throw new DomainException('Título indisponível.');
            Edicao::protegerOrigemContratual($db,$empresa,$titulo);
            $s=$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='vendas_finalizacoes'");
            if((int)$s->fetchColumn()>0){
                $s=$db->prepare('SELECT venda_id FROM vendas_finalizacoes WHERE empresa_id=? AND titulo_id=?');$s->execute([$empresa,$titulo]);
                if($s->fetchColumn())throw new DomainException('Cancele o título pela operação comercial.');
            }
            $s=$db->prepare('SELECT id FROM parcelas_financeiras WHERE empresa_id=? AND titulo_id=? ORDER BY id FOR UPDATE');$s->execute([$empresa,$titulo]);$s->fetchAll();
            $s=$db->prepare('SELECT b.id FROM baixas_financeiras b JOIN parcelas_financeiras p ON p.empresa_id=b.empresa_id AND p.id=b.parcela_id WHERE p.empresa_id=? AND p.titulo_id=? AND b.estorno_de IS NULL AND NOT EXISTS(SELECT 1 FROM baixas_financeiras x WHERE x.estorno_de=b.id) LIMIT 1');$s->execute([$empresa,$titulo]);
            if($s->fetchColumn())throw new DomainException('Estorne as baixas antes de cancelar.');
            $db->prepare('UPDATE titulos_financeiros SET cancelado=1 WHERE empresa_id=? AND id=?')->execute([$empresa,$titulo]);
            Permissoes::auditar($db,$u,'financeiro.cancelamento','empresa='.$empresa.' titulo='.$titulo);
            $db->commit();
        }catch(\Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    }
    public static function extrato(PDO $central,int $u,int $org,string $inicio,string $fim):array {
        foreach([$inicio,$fim] as $d){$dt=\DateTimeImmutable::createFromFormat('!Y-m-d',$d);if(!$dt||$dt->format('Y-m-d')!==$d)throw new DomainException('Data inválida.');}
        if($inicio>$fim)throw new DomainException('Período inválido.');
        [$db,$emp]=CadastrosBasicos::contexto($central,$u,$org,'financeiro.consultar');
        if(!$emp)return [];
        $ids=array_map('intval',array_column($emp,'id'));$m=implode(',',array_fill(0,count($ids),'?'));
        $s=$db->prepare("SELECT b.id,b.empresa_id,b.data_baixa,b.conta_id,c.nome AS conta,t.descricao,t.natureza,b.estorno_de,(CASE WHEN t.natureza='RECEITA' THEN 1 ELSE -1 END)*(CASE WHEN b.estorno_de IS NULL THEN 1 ELSE -1 END)*(b.principal+b.juros+b.multa-b.desconto) AS valor FROM baixas_financeiras b JOIN contas_financeiras c ON c.empresa_id=b.empresa_id AND c.id=b.conta_id JOIN parcelas_financeiras p ON p.empresa_id=b.empresa_id AND p.id=b.parcela_id JOIN titulos_financeiros t ON t.empresa_id=p.empresa_id AND t.id=p.titulo_id WHERE b.empresa_id IN ($m) AND b.data_baixa BETWEEN ? AND ? ORDER BY b.data_baixa,b.id LIMIT 201");
        $s->execute([...$ids,$inicio,$fim]);return $s->fetchAll(PDO::FETCH_ASSOC);
    }
}
