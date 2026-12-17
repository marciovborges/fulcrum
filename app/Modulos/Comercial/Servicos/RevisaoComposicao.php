<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Comercial\Servicos;

use PDO;
use DomainException;
use Fulcrum\Modulos\Financeiro\Servicos\Titulos;

final class RevisaoComposicao {
    /** Prepara a composição sem alterar contratos ou cobranças. */
    public static function preparar(PDO $db,int $empresa,array $dados):array {
        $itens=$dados['itens']??null;
        if(!is_array($itens))throw new DomainException('Informe os serviços contratados.');
        $composicao=ItensContratuais::preparar($db,$empresa,$itens);
        $ajustes=[];
        foreach(['acrescimo','desconto'] as $tipo){
            $valor=$dados[$tipo.'_global']??'0';
            $taxa=$dados[$tipo.'_percentual']??null;
            if(!is_string($valor)||($taxa!==null&&!is_string($taxa)))throw new DomainException('Ajuste contratual inválido.');
            if($taxa==='')$taxa=null;
            if($taxa!==null){
                if(Titulos::centavos($valor)!==0)throw new DomainException('Informe apenas um tipo de '.$tipo.'.');
                $valor=ValoresContratuais::percentual($composicao['total'],$taxa);
            }
            $ajustes[$tipo]=Titulos::decimal(Titulos::centavos($valor));
            $ajustes[$tipo.'_percentual']=$taxa;
        }
        $total=ValoresContratuais::ajustar($composicao['total'],$ajustes['acrescimo'],$ajustes['desconto']);
        if(Titulos::centavos($total)<=0)throw new DomainException('Valor contratual deve ser positivo.');
        return ['itens'=>$composicao['itens'],'subtotal'=>$composicao['total'],'total'=>$total,...$ajustes];
    }

    /** Vincula a confirmação à composição calculada e ao valor anterior. */
    public static function assinatura(int $empresa,int $contrato,int $usuario,string $competencia,string $anterior,array $nova,?string $motivo,array $cobrancas=[]):string {
        return hash('sha256',serialize([$empresa,$contrato,$usuario,$competencia,Titulos::centavos($anterior),self::normalizarSnapshot($nova),$motivo,$cobrancas]));
    }

    private static function conferirAssinatura(int $empresa,int $contrato,int $usuario,string $competencia,string $anterior,array $nova,array $dados,array $cobrancas=[]):void {
        $assinatura=$dados['assinatura_revisao']??null;
        if(!is_string($assinatura)||!hash_equals(self::assinatura($empresa,$contrato,$usuario,$competencia,$anterior,$nova,$dados['motivo']??null,$cobrancas),$assinatura))throw new DomainException('A prévia da revisão mudou. Realize uma nova simulação.');
    }

    /** Registra snapshots completos na mesma transação da revisão. */
    public static function registrar(PDO $db,int $empresa,int $contrato,int $usuario,string $competencia,array $anterior,array $nova,?string $motivo=null):void {
        if(!$db->inTransaction())throw new \LogicException('Transação obrigatória.');
        $data=CalendarioContratual::data($competencia);
        if($data->format('d')!=='01')throw new DomainException('Competência inválida.');
        if($motivo!==null && (!mb_check_encoding($motivo,'UTF-8')||mb_strlen($motivo)>250))throw new DomainException('Motivo inválido.');
        $s=$db->prepare('INSERT INTO contratos_revisoes_composicao(empresa_id,contrato_id,usuario_id,competencia,anterior,nova,motivo) VALUES(?,?,?,?,?,?,?)');
        $s->execute([$empresa,$contrato,$usuario,$data->format('Y-m-d'),json_encode(self::normalizarSnapshot($anterior),JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),json_encode(self::normalizarSnapshot($nova),JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),$motivo]);
    }

    /** Revisão inicial: somente contratos sem emissão e sem reajustes posteriores. */
    public static function salvarInicial(PDO $central,int $usuario,int $org,int $empresa,int $contrato,array $dados):void {
        $db=Contratos::contexto($central,$usuario,$org,$empresa,'comercial.editar');
        $db->beginTransaction();
        try {
            $q=$db->prepare('SELECT id FROM empresas WHERE id=? AND ativa=1 FOR UPDATE');
            $q->execute([$empresa]);if(!$q->fetchColumn())throw new DomainException('Empresa indisponível.');
            $q=$db->prepare('SELECT * FROM contratos WHERE empresa_id=? AND id=? FOR UPDATE');
            $q->execute([$empresa,$contrato]);$c=$q->fetch(PDO::FETCH_ASSOC);
            if(!$c||!in_array($c['situacao'],['ATIVO','SUSPENSO'],true)||$c['modalidade_cobranca']!=='RECORRENTE')throw new DomainException('Contrato indisponível para revisão inicial.');
            foreach(['contratos_cobrancas','contratos_parcelas'] as $t){
                $q=$db->prepare("SELECT COUNT(*) FROM $t WHERE empresa_id=? AND contrato_id=?");
                $q->execute([$empresa,$contrato]);if((int)$q->fetchColumn()>0)throw new DomainException('Contrato possui cobranças emitidas; exige revisão por competência.');
            }
            $q=$db->prepare('SELECT competencia,valor FROM contratos_valores WHERE empresa_id=? AND contrato_id=? FOR UPDATE');
            $q->execute([$empresa,$contrato]);$valores=$q->fetchAll(PDO::FETCH_ASSOC);
            if(count($valores)!==1||$valores[0]['competencia']!==$c['primeira_competencia'])throw new DomainException('Contrato possui histórico de valores; exige revisão por competência.');
            $q=$db->prepare('SELECT * FROM contratos_itens WHERE empresa_id=? AND contrato_id=? ORDER BY id FOR UPDATE');
            $q->execute([$empresa,$contrato]);$itens=$q->fetchAll(PDO::FETCH_ASSOC);
            $anterior=['itens'=>$itens,'total'=>$valores[0]['valor'],'acrescimo'=>$c['acrescimo_original'],'desconto'=>$c['desconto_original'],'acrescimo_percentual'=>$c['acrescimo_percentual_original'],'desconto_percentual'=>$c['desconto_percentual_original']];
            $nova=self::preparar($db,$empresa,$dados);
            $motivo=$dados['motivo']??null;
            if($motivo!==null&&!is_string($motivo))throw new DomainException('Motivo inválido.');
            self::conferirAssinatura($empresa,$contrato,$usuario,$c['primeira_competencia'],(string)$valores[0]['valor'],$nova,$dados);
            self::registrar($db,$empresa,$contrato,$usuario,$c['primeira_competencia'],$anterior,$nova,$motivo);
            $db->prepare('DELETE FROM contratos_itens WHERE empresa_id=? AND contrato_id=?')->execute([$empresa,$contrato]);
            ItensContratuais::inserir($db,$empresa,$contrato,$nova['itens']);
            $db->prepare('UPDATE contratos SET acrescimo_original=?,desconto_original=?,acrescimo_percentual_original=?,desconto_percentual_original=? WHERE empresa_id=? AND id=?')->execute([$nova['acrescimo'],$nova['desconto'],$nova['acrescimo_percentual'],$nova['desconto_percentual'],$empresa,$contrato]);
            $db->prepare('UPDATE contratos_valores SET valor=? WHERE empresa_id=? AND contrato_id=? AND competencia=?')->execute([$nova['total'],$empresa,$contrato,$c['primeira_competencia']]);
            \Fulcrum\Nucleo\Permissoes::auditar($db,$usuario,'comercial.revisar_composicao','empresa='.$empresa.' contrato='.$contrato.' valor='.$nova['total']);
            $db->commit();
        } catch(\Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    }

    /** Prévia sem persistência, com os mesmos cálculos da revisão. */
    public static function prever(PDO $central,int $usuario,int $org,int $empresa,int $contrato,string $competencia,array $dados):array {
        $db=Contratos::contexto($central,$usuario,$org,$empresa,'comercial.editar');
        if(CalendarioContratual::data($competencia)->format('d')!=='01')throw new DomainException('Competência inválida.');
        $db->beginTransaction();
        try {
            $q=$db->prepare('SELECT id FROM empresas WHERE id=? AND ativa=1 FOR UPDATE');$q->execute([$empresa]);if(!$q->fetchColumn())throw new DomainException('Empresa indisponível.');
            $q=$db->prepare('SELECT * FROM contratos WHERE empresa_id=? AND id=? FOR UPDATE');
            $q->execute([$empresa,$contrato]);$c=$q->fetch(PDO::FETCH_ASSOC);
            if(!$c||!in_array($c['situacao'],['ATIVO','SUSPENSO'],true)||$c['modalidade_cobranca']!=='RECORRENTE'||$competencia<$c['primeira_competencia']||($c['termino']&&$competencia>$c['termino']))throw new DomainException('Competência indisponível.');
            $q=$db->prepare('SELECT valor FROM contratos_valores WHERE empresa_id=? AND contrato_id=? AND competencia<=? ORDER BY competencia DESC LIMIT 1');
            $q->execute([$empresa,$contrato,$competencia]);$valor=$q->fetchColumn();
            if($valor===false)throw new DomainException('Mensalidade indisponível.');
            $nova=self::preparar($db,$empresa,$dados);
            $linhas=self::cobrancas($db,$empresa,$contrato,$competencia,$nova);
            return ['competencia'=>$competencia,'anterior'=>(string)$valor,'nova'=>self::normalizarSnapshot($nova),'diferenca'=>Titulos::decimal(Titulos::centavos($nova['total'])-Titulos::centavos((string)$valor)),'cobrancas'=>$linhas];
        }finally{if($db->inTransaction())$db->rollBack();}
    }

    private static function cobrancas(PDO $db,int $empresa,int $contrato,string $competencia,array $nova):array {
            $q=$db->prepare('SELECT DISTINCT t.id,t.data_competencia,t.valor,t.cancelado FROM titulos_financeiros t JOIN (SELECT titulo_id FROM contratos_cobrancas WHERE empresa_id=? AND contrato_id=? UNION SELECT p.titulo_id FROM contratos_parcelas cp JOIN parcelas_financeiras p ON p.empresa_id=cp.empresa_id AND p.id=cp.parcela_id WHERE cp.empresa_id=? AND cp.contrato_id=?) vinculo ON vinculo.titulo_id=t.id WHERE t.empresa_id=? AND t.data_competencia>=? ORDER BY t.id');
            $q->execute([$empresa,$contrato,$empresa,$contrato,$empresa,$competencia]);$titulos=$q->fetchAll(PDO::FETCH_ASSOC);
            $linhas=[];
            foreach($titulos as $titulo){
                $q=$db->prepare('SELECT id,data_competencia,valor,cancelado FROM titulos_financeiros WHERE empresa_id=? AND id=? FOR UPDATE');$q->execute([$empresa,$titulo['id']]);$titulo=$q->fetch(PDO::FETCH_ASSOC);if(!$titulo)throw new DomainException('Cobrança indisponível.');
                $q=$db->prepare('SELECT id,valor,vencimento FROM parcelas_financeiras WHERE empresa_id=? AND titulo_id=? ORDER BY id FOR UPDATE');
                $q->execute([$empresa,$titulo['id']]);$parcelas=$q->fetchAll(PDO::FETCH_ASSOC);
                $q=$db->prepare('SELECT 1 FROM baixas_financeiras b JOIN parcelas_financeiras p ON p.empresa_id=b.empresa_id AND p.id=b.parcela_id WHERE p.empresa_id=? AND p.titulo_id=? LIMIT 1 FOR UPDATE');
                $q->execute([$empresa,$titulo['id']]);$baixa=(bool)$q->fetchColumn();
                $elegivel=ReajusteAntecipado::elegivel($titulo,$parcelas,(int)($parcelas[0]['id']??0),$competencia,date('Y-m-d'),$baixa);
                $linhas[]=['parcela_id'=>(int)($parcelas[0]['id']??0),'vencimento'=>$parcelas[0]['vencimento']??null,'titulo_id'=>(int)$titulo['id'],'competencia'=>$titulo['data_competencia'],'anterior'=>$titulo['valor'],'proposto'=>$elegivel?$nova['total']:$titulo['valor'],'elegivel'=>$elegivel];
            }
        return $linhas;
    }

    /** Revisão prospectiva: atualiza somente cobranças elegíveis. */
    public static function salvarFutura(PDO $central,int $usuario,int $org,int $empresa,int $contrato,string $competencia,array $dados):void {
        $db=Contratos::contexto($central,$usuario,$org,$empresa,'comercial.editar');
        if(CalendarioContratual::data($competencia)->format('d')!=='01'||$competencia<date('Y-m-01'))throw new DomainException('Informe competência atual ou futura.');
        Contratos::contexto($central,$usuario,$org,$empresa,'comercial.cobrar');
        Contratos::contexto($central,$usuario,$org,$empresa,'financeiro.editar');
        $db->beginTransaction();
        try {
            $q=$db->prepare('SELECT id FROM empresas WHERE id=? AND ativa=1 FOR UPDATE');$q->execute([$empresa]);if(!$q->fetchColumn())throw new DomainException('Empresa indisponível.');
            $q=$db->prepare('SELECT * FROM contratos WHERE empresa_id=? AND id=? FOR UPDATE');
            $q->execute([$empresa,$contrato]);$c=$q->fetch(PDO::FETCH_ASSOC);
            if(!$c||$c['modalidade_cobranca']!=='RECORRENTE'||!in_array($c['situacao'],['ATIVO','SUSPENSO'],true)||$competencia<=$c['primeira_competencia']||($c['termino']&&$competencia>$c['termino']))throw new DomainException('Competência indisponível.');
            $q=$db->prepare('SELECT competencia,valor FROM contratos_valores WHERE empresa_id=? AND contrato_id=? ORDER BY competencia DESC LIMIT 1 FOR UPDATE');
            $q->execute([$empresa,$contrato]);$ultimo=$q->fetch(PDO::FETCH_ASSOC);
            if(!$ultimo||$ultimo['competencia']>=$competencia)throw new DomainException('A competência deve superar o último valor registrado.');
            $q=$db->prepare('SELECT nova FROM contratos_revisoes_composicao WHERE empresa_id=? AND contrato_id=? ORDER BY id DESC LIMIT 1');
            $q->execute([$empresa,$contrato]);$snapshot=$q->fetchColumn();
            if($snapshot!==false){$anterior=json_decode($snapshot,true,512,JSON_THROW_ON_ERROR);}
            else{
                $q=$db->prepare('SELECT * FROM contratos_itens WHERE empresa_id=? AND contrato_id=? ORDER BY id');
                $q->execute([$empresa,$contrato]);
                $anterior=['itens'=>$q->fetchAll(PDO::FETCH_ASSOC),'acrescimo'=>$c['acrescimo_original'],'desconto'=>$c['desconto_original'],'acrescimo_percentual'=>$c['acrescimo_percentual_original'],'desconto_percentual'=>$c['desconto_percentual_original']];
            }
            $anterior['total']=$ultimo['valor'];
            $nova=self::preparar($db,$empresa,$dados);
            $motivo=$dados['motivo']??null;
            if($motivo!==null&&!is_string($motivo))throw new DomainException('Motivo inválido.');
            $linhas=self::cobrancas($db,$empresa,$contrato,$competencia,$nova);
            self::conferirAssinatura($empresa,$contrato,$usuario,$competencia,(string)$ultimo['valor'],$nova,$dados,$linhas);
            foreach($linhas as $linha){
                if(!$linha['elegivel'])continue;
                $db->prepare('UPDATE titulos_financeiros SET valor=? WHERE empresa_id=? AND id=?')->execute([$linha['proposto'],$empresa,$linha['titulo_id']]);
                $db->prepare('UPDATE parcelas_financeiras SET valor=? WHERE empresa_id=? AND id=?')->execute([$linha['proposto'],$empresa,$linha['parcela_id']]);
                \Fulcrum\Nucleo\Permissoes::auditar($db,$usuario,'comercial.revisar_parcela','empresa='.$empresa.' contrato='.$contrato.' parcela='.$linha['parcela_id'].' antes='.$linha['anterior'].' depois='.$linha['proposto']);
            }
            self::registrar($db,$empresa,$contrato,$usuario,$competencia,$anterior,$nova,$motivo);
            $db->prepare('INSERT INTO contratos_valores(empresa_id,contrato_id,competencia,valor) VALUES(?,?,?,?)')->execute([$empresa,$contrato,$competencia,$nova['total']]);
            \Fulcrum\Nucleo\Permissoes::auditar($db,$usuario,'comercial.revisar_composicao','empresa='.$empresa.' contrato='.$contrato.' competencia='.$competencia.' valor='.$nova['total']);
            $db->commit();
        }catch(\Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    }

    /** Consulta a composição vigente sem modificar o histórico financeiro. */
    public static function vigente(PDO $db,int $empresa,int $contrato,string $competencia):array {
        if(CalendarioContratual::data($competencia)->format('d')!=='01')throw new DomainException('Competência inválida.');
        $q=$db->prepare('SELECT * FROM contratos WHERE empresa_id=? AND id=?');
        $q->execute([$empresa,$contrato]);$c=$q->fetch(PDO::FETCH_ASSOC);
        if(!$c)throw new DomainException('Contrato indisponível.');
        $q=$db->prepare('SELECT nova FROM contratos_revisoes_composicao WHERE empresa_id=? AND contrato_id=? AND competencia<=? ORDER BY competencia DESC,id DESC LIMIT 1');
        $q->execute([$empresa,$contrato,$competencia]);$json=$q->fetchColumn();
        if($json!==false)return self::normalizarSnapshot(json_decode($json,true,512,JSON_THROW_ON_ERROR));
        $q=$db->prepare('SELECT anterior FROM contratos_revisoes_composicao WHERE empresa_id=? AND contrato_id=? ORDER BY competencia,id LIMIT 1');
        $q->execute([$empresa,$contrato]);$json=$q->fetchColumn();
        if($json!==false)return self::normalizarSnapshot(json_decode($json,true,512,JSON_THROW_ON_ERROR));
        $q=$db->prepare('SELECT * FROM contratos_itens WHERE empresa_id=? AND contrato_id=? ORDER BY id');
        $q->execute([$empresa,$contrato]);
        return ['itens'=>$q->fetchAll(PDO::FETCH_ASSOC),'acrescimo'=>$c['acrescimo_original'],'desconto'=>$c['desconto_original'],'acrescimo_percentual'=>$c['acrescimo_percentual_original'],'desconto_percentual'=>$c['desconto_percentual_original']];
    }

    /** Uniformiza snapshots históricos e os itens posicionais do serviço de cálculo. */
    public static function normalizarSnapshot(array $snapshot):array {
        $campos=['servico_id','nome','descricao','quantidade','preco','desconto','total'];
        $snapshot['itens']=array_map(static function(array $item)use($campos):array{
            if(array_is_list($item)){
                if(count($item)!==count($campos))throw new DomainException('Composição histórica inválida.');
                return array_combine($campos,$item);
            }
            foreach($campos as $campo)if(!array_key_exists($campo,$item))throw new DomainException('Composição histórica inválida.');
            return array_intersect_key($item,array_flip($campos));
        },$snapshot['itens']??[]);
        return $snapshot;
    }
}
