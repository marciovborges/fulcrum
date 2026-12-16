<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Financeiro\Servicos;
use PDO;
final class ConsultasFinanceiras {
    public static function parcelas(PDO $central,int $u,int $org,string $natureza,int $pagina=1,string $anexos='todos',?int $empresa=null,?string $inicio=null,?string $fim=null):array {
        if($pagina<1||$pagina>100000)throw new \DomainException('Página inválida.');
        $offset=($pagina-1)*50;
        if(!in_array($natureza,['RECEITA','DESPESA'],true))throw new \DomainException('Natureza inválida.');
        [$db,$empresas]=CadastrosBasicos::contexto($central,$u,$org,'financeiro.consultar');
        if(!$empresas)return [];
        $ids=array_map('intval',array_column($empresas,'id'));
        if($empresa!==null){if(!in_array($empresa,$ids,true))throw new \DomainException('Empresa não autorizada.');$ids=[$empresa];}
        $marcas=implode(',',array_fill(0,count($ids),'?'));
        $condicao="d.empresa_id=p.empresa_id AND d.titulo_id=p.titulo_id AND d.arquivado_em IS NULL AND (d.parcela_id IS NULL OR d.parcela_id=p.id)";
        $filtro=match($anexos){'todos'=>'','com'=>" AND EXISTS(SELECT 1 FROM financeiro_documentos d WHERE $condicao)",'sem'=>" AND NOT EXISTS(SELECT 1 FROM financeiro_documentos d WHERE $condicao)",default=>throw new \DomainException('Filtro inválido.')};
        $parametros=[...$ids,$natureza];
        if($inicio!==null || $fim!==null){
            [$inicio,$fim]=PeriodoConsulta::resolver('personalizado',$inicio,$fim);
            $filtro.=' AND p.vencimento BETWEEN ? AND ?';
            $parametros[]=$inicio;$parametros[]=$fim;
        }
        $s=$db->prepare("SELECT p.id,p.titulo_id,p.empresa_id,p.numero,(SELECT COUNT(*) FROM parcelas_financeiras pp WHERE pp.empresa_id=p.empresa_id AND pp.titulo_id=p.titulo_id) AS total_parcelas,COUNT(*) OVER() AS total_registros,p.vencimento,p.valor,t.descricao,t.cancelado,pe.nome AS pessoa,pe.nome_fantasia,pe.apelido,(SELECT COUNT(*) FROM financeiro_documentos d WHERE $condicao) AS anexos,p.valor-COALESCE((SELECT SUM(CASE WHEN b.estorno_de IS NULL THEN b.principal ELSE -b.principal END) FROM baixas_financeiras b WHERE b.empresa_id=p.empresa_id AND b.parcela_id=p.id),0) AS saldo FROM parcelas_financeiras p JOIN titulos_financeiros t ON t.id=p.titulo_id AND t.empresa_id=p.empresa_id JOIN pessoas pe ON pe.id=t.pessoa_id AND pe.empresa_id=t.empresa_id WHERE p.empresa_id IN ($marcas) AND t.natureza=? $filtro ORDER BY p.vencimento,p.id,p.empresa_id LIMIT 51 OFFSET $offset");
        $s->execute($parametros);return $s->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function indicadores(PDO $central,int $u,int $org,string $natureza,string $anexos='todos',?int $empresa=null,?string $inicio=null,?string $fim=null):array {
        if(!in_array($natureza,['RECEITA','DESPESA'],true))throw new \DomainException('Natureza inválida.');
        [$db,$empresas]=CadastrosBasicos::contexto($central,$u,$org,'financeiro.consultar');
        if(!$empresas)return ['total'=>'0.00','liquidado'=>'0.00','aberto'=>'0.00','vencido'=>'0.00','cancelado'=>'0.00','vencido_anterior'=>'0.00'];
        $ids=array_map('intval',array_column($empresas,'id'));
        if($empresa!==null){if(!in_array($empresa,$ids,true))throw new \DomainException('Empresa não autorizada.');$ids=[$empresa];}
        $marcas=implode(',',array_fill(0,count($ids),'?'));
        $condicao="d.empresa_id=p.empresa_id AND d.titulo_id=p.titulo_id AND d.arquivado_em IS NULL AND (d.parcela_id IS NULL OR d.parcela_id=p.id)";
        $filtro=match($anexos){'todos'=>'','com'=>" AND EXISTS(SELECT 1 FROM financeiro_documentos d WHERE $condicao)",'sem'=>" AND NOT EXISTS(SELECT 1 FROM financeiro_documentos d WHERE $condicao)",default=>throw new \DomainException('Filtro inválido.')};
        $parametros=[...$ids,$natureza];
        if($inicio!==null || $fim!==null){
            [$inicio,$fim]=PeriodoConsulta::resolver('personalizado',$inicio,$fim);
            $filtro.=' AND p.vencimento BETWEEN ? AND ?';
            $parametros[]=$inicio;$parametros[]=$fim;
        }
        $filtroAnterior=$filtro;
        $parametrosAnterior=$parametros;
        if($inicio!==null){$filtroAnterior=str_replace(' AND p.vencimento BETWEEN ? AND ?','',$filtroAnterior);array_pop($parametrosAnterior);array_pop($parametrosAnterior);}
        $s=$db->prepare("SELECT COALESCE(SUM(CASE WHEN cancelado=0 THEN valor ELSE 0 END),0) total,COALESCE(SUM(CASE WHEN cancelado=0 THEN liquidado ELSE 0 END),0) liquidado,COALESCE(SUM(CASE WHEN cancelado=0 THEN GREATEST(valor-liquidado,0) ELSE 0 END),0) aberto,COALESCE(SUM(CASE WHEN cancelado=0 AND vencimento<CURRENT_DATE THEN GREATEST(valor-liquidado,0) ELSE 0 END),0) vencido,COALESCE(SUM(CASE WHEN cancelado<>0 THEN valor ELSE 0 END),0) cancelado FROM (SELECT p.valor,p.vencimento,t.cancelado,COALESCE((SELECT SUM(CASE WHEN b.estorno_de IS NULL THEN b.principal ELSE -b.principal END) FROM baixas_financeiras b WHERE b.empresa_id=p.empresa_id AND b.parcela_id=p.id),0) liquidado FROM parcelas_financeiras p JOIN titulos_financeiros t ON t.id=p.titulo_id AND t.empresa_id=p.empresa_id JOIN pessoas pe ON pe.id=t.pessoa_id AND pe.empresa_id=t.empresa_id WHERE p.empresa_id IN ($marcas) AND t.natureza=? $filtro) base");
        $s->execute($parametros);$resultado=$s->fetch(PDO::FETCH_ASSOC);
        $resultado['vencido_anterior']='0.00';
        if($inicio!==null){
            $q=$db->prepare("SELECT COALESCE(SUM(GREATEST(p.valor-COALESCE((SELECT SUM(CASE WHEN b.estorno_de IS NULL THEN b.principal ELSE -b.principal END) FROM baixas_financeiras b WHERE b.empresa_id=p.empresa_id AND b.parcela_id=p.id),0),0)),0) FROM parcelas_financeiras p JOIN titulos_financeiros t ON t.id=p.titulo_id AND t.empresa_id=p.empresa_id JOIN pessoas pe ON pe.id=t.pessoa_id AND pe.empresa_id=t.empresa_id WHERE p.empresa_id IN ($marcas) AND t.natureza=? $filtroAnterior AND t.cancelado=0 AND p.vencimento<? AND p.vencimento<CURRENT_DATE");
            $q->execute([...$parametrosAnterior,$inicio]);$resultado['vencido_anterior']=(string)$q->fetchColumn();
        }
        return $resultado;
    }
}
