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
    public static function processar(PDO $db,int $u,int $empresa,int $contrato,string $competencia,string $hoje,bool $lote=false):?int {
        CalendarioContratual::data($hoje);
        if(CalendarioContratual::data($competencia)->format('d')!=='01')throw new DomainException('Competência inválida.');
        $db->beginTransaction();
        try {
            $s=$db->prepare('SELECT c.* FROM contratos c JOIN empresas e ON e.id=c.empresa_id WHERE c.empresa_id=? AND c.id=? AND e.ativa=1 FOR UPDATE');
            $s->execute([$empresa,$contrato]);$c=$s->fetch(PDO::FETCH_ASSOC);
            if(!$c)throw new DomainException('Contrato indisponível.');
            $p=self::avaliar($db,$c,$competencia,$hoje,$lote);
            if($p['estado']!=='ELEGIVEL'){$db->commit();return null;}
            $r=$p['calculo'];
            $valor=Titulos::decimal($r['centavos']);
            $id=Titulos::inserirNaTransacao($db,$u,$empresa,['natureza'=>'RECEITA','descricao'=>mb_substr('Contrato '.$c['numero'].' - '.$c['descricao'].' - '.substr($competencia,0,7),0,250),'pessoa_id'=>$c['pessoa_id'],'categoria_id'=>$c['categoria_id'],'centro_custo_id'=>$c['centro_custo_id'],'valor'=>$valor,'data_emissao'=>$hoje,'data_competencia'=>$competencia],[['valor'=>$valor,'vencimento'=>$r['vencimento']]],exigirCliente:true);
            $db->prepare('INSERT INTO contratos_cobrancas(empresa_id,contrato_id,competencia,titulo_id) VALUES(?,?,?,?)')->execute([$empresa,$contrato,$competencia,$id]);
            Permissoes::auditar($db,$u,'comercial.cobranca','empresa='.$empresa.' contrato='.$contrato.' competencia='.$competencia.' titulo='.$id);
            $db->commit();return $id;
        }catch(\Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    }

    private static function avaliar(PDO $db,array $c,string $competencia,string $hoje,bool $lote):array {
        if(($c['modalidade_cobranca']??'RECORRENTE')==='ANTECIPADA')return ['estado'=>'FORA_VIGENCIA'];
        $empresa=(int)$c['empresa_id'];$contrato=(int)$c['id'];
        $s=$db->prepare('SELECT titulo_id FROM contratos_cobrancas WHERE empresa_id=? AND contrato_id=? AND competencia=?');
        $s->execute([$empresa,$contrato,$competencia]);
        if($s->fetchColumn())return ['estado'=>'EMITIDA'];
        $s=$db->prepare('SELECT t.id FROM contratos_parcelas cp JOIN parcelas_financeiras p ON p.empresa_id=cp.empresa_id AND p.id=cp.parcela_id JOIN titulos_financeiros t ON t.empresa_id=p.empresa_id AND t.id=p.titulo_id WHERE cp.empresa_id=? AND cp.contrato_id=? AND t.data_competencia=? LIMIT 1');
        $s->execute([$empresa,$contrato,$competencia]);
        if($s->fetchColumn())return ['estado'=>'EMITIDA'];
        if($c['situacao']!=='ATIVO'||$competencia<$c['primeira_competencia'])return ['estado'=>'FORA_VIGENCIA'];
        $s=$db->prepare('SELECT valor FROM contratos_valores WHERE empresa_id=? AND contrato_id=? AND competencia<=? ORDER BY competencia DESC LIMIT 1');
        $s->execute([$empresa,$contrato,$competencia]);$v=$s->fetchColumn();
        if($v===false)throw new DomainException('Mensalidade não definida.');
        $s=$db->prepare('SELECT data FROM feriados_empresas WHERE empresa_id=?');$s->execute([$empresa]);
        $r=CalendarioContratual::calcular($c,$competencia,Titulos::centavos((string)$v),$s->fetchAll(PDO::FETCH_COLUMN));
        if(!$r)return ['estado'=>'FORA_VIGENCIA'];
        if($r['geracao']>$hoje)return ['estado'=>'AGUARDANDO'];
        if($lote){
            $mes=CalendarioContratual::data($hoje)->modify('first day of this month');
            $esperada=($c['mes_cobranca']==='SEGUINTE'?$mes->modify('-1 month'):$mes)->format('Y-m-d');
            if($competencia!==$esperada)return ['estado'=>'FORA_VIGENCIA'];
            $s=$db->prepare("SELECT 1 FROM contratos_situacoes WHERE empresa_id=? AND contrato_id=? AND (anterior='SUSPENSO' OR nova='SUSPENSO') AND criado_em>=? LIMIT 1");
            $s->execute([$empresa,$contrato,$competencia.' 00:00:00']);
            if($s->fetchColumn())return ['estado'=>'REVISAO'];
        }
        return ['estado'=>'ELEGIVEL','calculo'=>$r];
    }
    public static function pendencias(PDO $db,int $empresa,string $hoje):array {
        $mes=CalendarioContratual::data($hoje)->modify('first day of this month');
        $s=$db->prepare("SELECT * FROM contratos WHERE empresa_id=? AND situacao='ATIVO' AND modalidade_cobranca='RECORRENTE' AND primeira_competencia<=? ORDER BY id LIMIT 1001");
        $s->execute([$empresa,$mes->format('Y-m-d')]);$linhas=$s->fetchAll(PDO::FETCH_ASSOC);
        if(count($linhas)>1000)return ['limite'=>true,'contagens'=>[],'detalhes'=>[]];
        $contagens=array_fill_keys(['EMITIDA','FORA_VIGENCIA','AGUARDANDO','REVISAO','ELEGIVEL','FALHA'],0);$detalhes=[];
        foreach($linhas as $c){
            $p=[];
            $competencia=($c['mes_cobranca']==='SEGUINTE'?$mes->modify('-1 month'):$mes)->format('Y-m-d');
            try{$p=self::avaliar($db,$c,$competencia,$hoje,true);$estado=$p['estado'];}
            catch(DomainException $x){$estado='FALHA';}
            $contagens[$estado]++;
            $detalhes[]=['id'=>(int)$c['id'],'numero'=>$c['numero'],'competencia'=>$competencia,'estado'=>$estado,'centavos'=>$estado==='ELEGIVEL'?(int)$p['calculo']['centavos']:null];
        }
        return ['limite'=>false,'contagens'=>$contagens,'detalhes'=>$detalhes];
    }
    public static function lote(PDO $central,int $u,int $org,int $empresa,?array $selecionados=null):array {
        $db=Contratos::contexto($central,$u,$org,$empresa,'comercial.cobrar');
        Contratos::contexto($central,$u,$org,$empresa,'financeiro.editar');
        $hoje=date('Y-m-d');
        $mes=CalendarioContratual::data($hoje)->modify('first day of this month');
        $atual=$mes->format('Y-m-d');$anterior=$mes->modify('-1 month')->format('Y-m-d');
        $s=$db->prepare("SELECT id,mes_cobranca FROM contratos WHERE empresa_id=? AND situacao='ATIVO' AND modalidade_cobranca='RECORRENTE' AND primeira_competencia<=? ORDER BY id LIMIT 1001");
        $s->execute([$empresa,$atual]);$linhas=$s->fetchAll(PDO::FETCH_ASSOC);
        if(count($linhas)>1000)throw new DomainException('Limite de mil contratos por lote; utilize a geração individual.');
        if($selecionados!==null){
            if(!$selecionados||count($selecionados)>1000)throw new DomainException('Selecione os contratos.');
            $ids=[];
            foreach($selecionados as $id){
                if(!is_scalar($id)||!preg_match('/^[1-9][0-9]*$/D',(string)$id)||filter_var($id,FILTER_VALIDATE_INT)===false)throw new DomainException('Seleção inválida.');
                $ids[]=(int)$id;
            }
            $ids=array_unique($ids);
            $disponiveis=array_map('intval',array_column($linhas,'id'));
            if(array_diff($ids,$disponiveis))throw new DomainException('Contrato indisponível na empresa.');
            $linhas=array_filter($linhas,static fn($v)=>in_array((int)$v['id'],$ids,true));
        }
        $resultado=['emitidos'=>0,'ignorados'=>0,'falhas'=>[]];
        foreach($linhas as $v){
            $id=(int)$v['id'];$competencia=$v['mes_cobranca']==='SEGUINTE'?$anterior:$atual;
            try{
                $t=self::processar($db,$u,$empresa,$id,$competencia,$hoje,true);
                $resultado[$t===null?'ignorados':'emitidos']++;
            }catch(DomainException $x){$resultado['falhas'][]=['contrato'=>$id,'motivo'=>$x->getMessage()];}
        }
        return $resultado;
    }
    public static function manter(PDO $central,int $u,int $org,int $empresa,int $contrato,string $competencia,string $motivo,?string $valor=null,?string $vencimento=null,bool $cancelar=false):void {
        $db=Contratos::contexto($central,$u,$org,$empresa,'comercial.editar');
        Contratos::contexto($central,$u,$org,$empresa,'comercial.cobrar');
        Contratos::contexto($central,$u,$org,$empresa,'financeiro.editar');
        $motivo=trim($motivo);
        if(CalendarioContratual::data($competencia)->format('d')!=='01'||$motivo===''||!mb_check_encoding($motivo,'UTF-8')||mb_strlen($motivo)>250)throw new DomainException('Competência ou motivo inválido.');
        if(!$cancelar){
            if($valor===null||$vencimento===null)throw new DomainException('Informe valor e vencimento.');
            $centavos=Titulos::centavos($valor);if($centavos<=0)throw new DomainException('Valor inválido.');
            $valor=Titulos::decimal($centavos);CalendarioContratual::data($vencimento);
        }
        $db->beginTransaction();
        try{
            $s=$db->prepare('SELECT id FROM empresas WHERE id=? AND ativa=1 FOR UPDATE');$s->execute([$empresa]);if(!$s->fetchColumn())throw new DomainException('Empresa indisponível.');
            $s=$db->prepare("SELECT situacao FROM contratos WHERE empresa_id=? AND id=? FOR UPDATE");$s->execute([$empresa,$contrato]);$situacao=$s->fetchColumn();
            if(!$situacao||(!$cancelar&&!in_array($situacao,['ATIVO','SUSPENSO'],true)))throw new DomainException('Contrato indisponível para manutenção.');
            $s=$db->prepare('SELECT titulo_id FROM contratos_cobrancas WHERE empresa_id=? AND contrato_id=? AND competencia=?');$s->execute([$empresa,$contrato,$competencia]);$titulo=$s->fetchColumn();if(!$titulo)throw new DomainException('Cobrança indisponível.');
            $s=$db->prepare("SELECT valor FROM titulos_financeiros WHERE empresa_id=? AND id=? AND natureza='RECEITA' AND cancelado=0 FOR UPDATE");$s->execute([$empresa,$titulo]);$anterior=$s->fetchColumn();if($anterior===false)throw new DomainException('Título indisponível.');
            $s=$db->prepare('SELECT id,valor,vencimento FROM parcelas_financeiras WHERE empresa_id=? AND titulo_id=? FOR UPDATE');$s->execute([$empresa,$titulo]);$ps=$s->fetchAll(PDO::FETCH_ASSOC);
            if(count($ps)!==1||Titulos::centavos((string)$ps[0]['valor'])!==Titulos::centavos((string)$anterior))throw new DomainException('Composição financeira incompatível.');
            $p=$ps[0];$s=$db->prepare('SELECT id FROM baixas_financeiras WHERE empresa_id=? AND parcela_id=? LIMIT 1 FOR UPDATE');$s->execute([$empresa,$p['id']]);if($s->fetchColumn())throw new DomainException('Cobrança possui histórico de recebimento.');
            if($cancelar)$db->prepare('UPDATE titulos_financeiros SET cancelado=1 WHERE empresa_id=? AND id=?')->execute([$empresa,$titulo]);
            else{
                $db->prepare('UPDATE titulos_financeiros SET valor=? WHERE empresa_id=? AND id=?')->execute([$valor,$empresa,$titulo]);
                $db->prepare('UPDATE parcelas_financeiras SET valor=?,vencimento=? WHERE empresa_id=? AND id=?')->execute([$valor,$vencimento,$empresa,$p['id']]);
            }
            Permissoes::auditar($db,$u,$cancelar?'comercial.cancelar_cobranca':'comercial.alterar_cobranca',"empresa=$empresa contrato=$contrato competencia=$competencia titulo=$titulo valor_anterior=$anterior valor=$valor vencimento_anterior={$p['vencimento']} vencimento=$vencimento motivo=$motivo");
            $db->commit();
        }catch(\Throwable $x){if($db->inTransaction())$db->rollBack();throw $x;}
    }

}
