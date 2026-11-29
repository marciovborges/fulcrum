<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Comercial\Servicos;
use PDO;
use DomainException;
use Fulcrum\Modulos\Financeiro\Servicos\Titulos;
use Fulcrum\Modulos\Financeiro\Servicos\CadastrosBasicos;
use Fulcrum\Nucleo\Permissoes;
final class Cobrancas {
    public static function gerar(PDO $central,int $u,int $org,int $empresa,int $contrato,string $competencia):?int {
        [$db,$empresas]=CadastrosBasicos::contexto($central,$u,$org,'comercial.cobrar');
        [, $financeiras]=CadastrosBasicos::contexto($central,$u,$org,'financeiro.editar');
        if(!in_array($empresa,array_map('intval',array_column($empresas,'id')),true)||!in_array($empresa,array_map('intval',array_column($financeiras,'id')),true))throw new DomainException('Empresa não autorizada.');
        return self::processar($db,$u,$empresa,$contrato,$competencia,date('Y-m-d'));
    }
    // Serviço interno; o chamador deve validar identidade do banco e autorização.
    public static function processar(PDO $db,int $u,int $empresa,int $contrato,string $competencia,string $hoje):?int {
        CalendarioContratual::data($hoje);
        if(CalendarioContratual::data($competencia)->format('d')!=='01')throw new DomainException('Competência inválida.');
        $db->beginTransaction();
        try {
            $s=$db->prepare('SELECT c.* FROM contratos c JOIN empresas e ON e.id=c.empresa_id WHERE c.empresa_id=? AND c.id=? AND e.ativa=1 FOR UPDATE');
            $s->execute([$empresa,$contrato]);$c=$s->fetch(PDO::FETCH_ASSOC);
            if(!$c)throw new DomainException('Contrato indisponível.');
            $s=$db->prepare('SELECT titulo_id FROM contratos_cobrancas WHERE empresa_id=? AND contrato_id=? AND competencia=?');
            $s->execute([$empresa,$contrato,$competencia]);
            if($s->fetchColumn()||$c['situacao']!=='ATIVO'||$competencia<$c['primeira_competencia']){$db->commit();return null;}
            $s=$db->prepare('SELECT valor FROM contratos_valores WHERE empresa_id=? AND contrato_id=? AND competencia<=? ORDER BY competencia DESC LIMIT 1');
            $s->execute([$empresa,$contrato,$competencia]);$v=$s->fetchColumn();
            if($v===false)throw new DomainException('Mensalidade não definida.');
            $s=$db->prepare('SELECT data FROM feriados_empresas WHERE empresa_id=?');$s->execute([$empresa]);
            $r=CalendarioContratual::calcular($c,$competencia,Titulos::centavos((string)$v),$s->fetchAll(PDO::FETCH_COLUMN));
            if(!$r||$r['geracao']>$hoje){$db->commit();return null;}
            $valor=Titulos::decimal($r['centavos']);
            $id=Titulos::inserirNaTransacao($db,$u,$empresa,['natureza'=>'RECEITA','descricao'=>mb_substr('Contrato '.$c['numero'].' - '.$c['descricao'].' - '.substr($competencia,0,7),0,250),'pessoa_id'=>$c['pessoa_id'],'categoria_id'=>$c['categoria_id'],'centro_custo_id'=>$c['centro_custo_id'],'valor'=>$valor,'data_emissao'=>$hoje,'data_competencia'=>$competencia],[['valor'=>$valor,'vencimento'=>$r['vencimento']]]);
            $db->prepare('INSERT INTO contratos_cobrancas(empresa_id,contrato_id,competencia,titulo_id) VALUES(?,?,?,?)')->execute([$empresa,$contrato,$competencia,$id]);
            Permissoes::auditar($db,$u,'comercial.cobranca','empresa='.$empresa.' contrato='.$contrato.' competencia='.$competencia.' titulo='.$id);
            $db->commit();return $id;
        }catch(\Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    }
}
