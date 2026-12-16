<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Comercial\Servicos;
use PDO;
use DomainException;
use Fulcrum\Modulos\Financeiro\Servicos\CadastrosBasicos;
use Fulcrum\Modulos\Financeiro\Servicos\Titulos;
use Fulcrum\Nucleo\Permissoes;
final class Contratos {
    public static function contexto(PDO $central,int $u,int $org,int $empresa,string $permissao):PDO {
        [$db,$empresas]=CadastrosBasicos::contexto($central,$u,$org,$permissao);
        if(!in_array($empresa,array_map('intval',array_column($empresas,'id')),true))throw new DomainException('Empresa não autorizada.');
        return $db;
    }
    public static function dados(array $d):array {
        $numero=trim((string)($d['numero']??''));$descricao=trim((string)($d['descricao']??''));
        if($numero===''||mb_strlen($numero)>80||$descricao===''||mb_strlen($descricao)>180)throw new DomainException('Número ou descrição inválidos.');
        $inicio=CalendarioContratual::data((string)($d['inicio']??''))->format('Y-m-d');
        $fim=empty($d['termino'])?null:CalendarioContratual::data((string)$d['termino'])->format('Y-m-d');
        $primeira=CalendarioContratual::data((string)($d['primeira_competencia']??''))->format('Y-m-d');
        if(($fim!==null&&$fim<$inicio)||substr($primeira,8)!=='01'||substr($primeira,0,7)<substr($inicio,0,7)||($fim!==null&&substr($primeira,0,7)>substr($fim,0,7)))throw new DomainException('Vigência ou competência inválida.');
        $geracao=filter_var($d['dia_geracao']??null,FILTER_VALIDATE_INT);$vencimento=filter_var($d['dia_vencimento']??null,FILTER_VALIDATE_INT);
        $mes=$d['mes_cobranca']??'';
        if(!$geracao||$geracao>31||$geracao<1||!$vencimento||$vencimento>31||$vencimento<1||$geracao>$vencimento||!in_array($mes,['PROPRIO','SEGUINTE'],true))throw new DomainException('Calendário inválido.');
        $pessoa=filter_var($d['pessoa_id']??null,FILTER_VALIDATE_INT);$categoria=filter_var($d['categoria_id']??null,FILTER_VALIDATE_INT);$centro=filter_var(($d['centro_custo_id']??0)?:0,FILTER_VALIDATE_INT);
        if(!$pessoa||$pessoa<1||!$categoria||$categoria<1||$centro===false||$centro<0)throw new DomainException('Cadastro inválido.');
        return [$pessoa,$categoria,$centro?:null,$numero,$descricao,$inicio,$fim,$primeira,$geracao,$vencimento,$mes,empty($d['proporcional'])?0:1];
    }
    public static function salvar(PDO $central,int $u,int $org,int $empresa,array $d,?int $id=null,?array $anexo=null):int {
        $db=self::contexto($central,$u,$org,$empresa,'comercial.editar');$dados=self::dados($d);
        $modalidade=$d['modalidade_cobranca']??'RECORRENTE';
        if(!in_array($modalidade,['RECORRENTE','ANTECIPADA'],true)||($id!==null&&(isset($d['modalidade_cobranca'])||array_key_exists('parcelas_contrato',$d))))throw new DomainException('Modalidade inválida ou alteração exige revisão.');
        if($id===null&&$modalidade==='ANTECIPADA'){
            self::contexto($central,$u,$org,$empresa,'comercial.cobrar');
            self::contexto($central,$u,$org,$empresa,'financeiro.editar');
            if($dados[6]===null)throw new DomainException('Informe o término do contrato para gerar parcelas ao salvar. Para prazo indeterminado, utilize cobrança recorrente.');
            if(!is_array($d['plano_parcelas']??null)||(array_key_exists('parcelas_contrato',$d)&&!is_array($d['parcelas_contrato'])))throw new DomainException('Informe as parcelas.');
        }elseif(array_key_exists('parcelas_contrato',$d))throw new DomainException('Parcelas exigem modalidade antecipada.');
        $db->beginTransaction();
        try{
            if($id!==null&&(array_key_exists('itens',$d)||isset($d['acrescimo_global'])||isset($d['desconto_global'])||isset($d['acrescimo_percentual'])||isset($d['desconto_percentual'])))throw new DomainException('Alteração de itens exige revisão contratual.');
            if($id!==null){
                $s=$db->prepare('SELECT * FROM contratos WHERE empresa_id=? AND id=? FOR UPDATE');$s->execute([$empresa,$id]);$anterior=$s->fetch(PDO::FETCH_ASSOC);
                if(!$anterior||in_array($anterior['situacao'],['CANCELADO','ENCERRADO'],true))throw new DomainException('Contrato indisponível.');
                if($anterior['modalidade_cobranca']==='ANTECIPADA'){
                    $s=$db->prepare('SELECT 1 FROM contratos_parcelas WHERE empresa_id=? AND contrato_id=? LIMIT 1');
                    $s->execute([$empresa,$id]);
                    if($s->fetchColumn()&&((int)$anterior['pessoa_id']!==$dados[0]||(int)$anterior['categoria_id']!==$dados[1]||(int)$anterior['centro_custo_id']!==(int)$dados[2]||$anterior['inicio']!==$dados[5]||$anterior['primeira_competencia']!==$dados[7]))throw new DomainException('Alteração exige revisão das parcelas financeiras vinculadas.');
                }
                if($anterior['termino']!==$dados[6]){
                    if($anterior['modalidade_cobranca']==='ANTECIPADA')throw new DomainException('Use a renovação para alterar a vigência de contratos com parcelamento antecipado.');
                    $motivo=$d['motivo_vigencia']??'';
                    if(!is_string($motivo)||!mb_check_encoding($motivo,'UTF-8')||mb_strlen(trim($motivo))>250)throw new DomainException('Motivo da alteração de vigência inválido (até 250 caracteres).');
                    $s=$db->prepare('SELECT MAX(competencia) FROM contratos_valores WHERE empresa_id=? AND contrato_id=?');$s->execute([$empresa,$id]);$ultimoValor=$s->fetchColumn();
                    if($dados[6]!==null&&$ultimoValor&&substr($dados[6],0,7)<substr($ultimoValor,0,7))throw new DomainException('A nova vigência exclui valores contratuais registrados.');
                    Permissoes::auditar($db,$u,'comercial.alterar_vigencia','empresa='.$empresa.' contrato='.$id.' anterior='.($anterior['termino']??'indeterminado').' novo='.($dados[6]??'indeterminado').' motivo='.trim($motivo));
                }
                $s=$db->prepare('SELECT MAX(competencia) FROM (SELECT competencia FROM contratos_cobrancas WHERE empresa_id=? AND contrato_id=? UNION ALL SELECT t.data_competencia FROM contratos_parcelas cp JOIN parcelas_financeiras p ON p.empresa_id=cp.empresa_id AND p.id=cp.parcela_id JOIN titulos_financeiros t ON t.empresa_id=p.empresa_id AND t.id=p.titulo_id WHERE cp.empresa_id=? AND cp.contrato_id=?) AS competencias');$s->execute([$empresa,$id,$empresa,$id]);$ultima=$s->fetchColumn();
                if($ultima!==null&&$ultima!==false&&((int)$anterior['pessoa_id']!==$dados[0]||$anterior['inicio']!==$dados[5]||$anterior['primeira_competencia']!==$dados[7]||($dados[6]!==null&&substr($dados[6],0,7)<substr($ultima,0,7))))throw new DomainException('Alteração incompatível com cobranças existentes.');
            }
            $s=$db->prepare('SELECT id FROM pessoas WHERE empresa_id=? AND id=? AND ativa=1 AND cliente=1 FOR UPDATE');$s->execute([$empresa,$dados[0]]);if(!$s->fetchColumn())throw new DomainException('Cliente inválido.');
            $s=$db->prepare("SELECT id FROM categorias_financeiras WHERE empresa_id=? AND id=? AND ativa=1 AND natureza='RECEITA' AND tipo_categoria='ANALITICA' FOR UPDATE");$s->execute([$empresa,$dados[1]]);if(!$s->fetchColumn())throw new DomainException('Categoria inválida.');
            if($dados[2]){$s=$db->prepare('SELECT id FROM centros_custo WHERE empresa_id=? AND id=? AND ativo=1 FOR UPDATE');$s->execute([$empresa,$dados[2]]);if(!$s->fetchColumn())throw new DomainException('Centro inválido.');}
            if($id===null){
                $composicao=array_key_exists('itens',$d)?ItensContratuais::preparar($db,$empresa,$d['itens']):null;
                $acrescimo=$d['acrescimo_global']??'0';$desconto=$d['desconto_global']??'0';
                if(!is_string($acrescimo)||!is_string($desconto))throw new DomainException('Ajustes inválidos.');
                $taxaA=$d['acrescimo_percentual']??null;$taxaD=$d['desconto_percentual']??null;
                if($taxaA!==null||$taxaD!==null){
                    if($composicao===null)throw new DomainException('Percentuais exigem serviços contratados.');
                    if($taxaA!==null){
                        if(!is_string($taxaA)||Titulos::centavos($acrescimo)!==0)throw new DomainException('Informe apenas um tipo de acréscimo.');
                        $acrescimo=ValoresContratuais::percentual($composicao['total'],$taxaA);
                    }
                    if($taxaD!==null){
                        if(!is_string($taxaD)||Titulos::centavos($desconto)!==0)throw new DomainException('Informe apenas um tipo de desconto.');
                        $desconto=ValoresContratuais::percentual($composicao['total'],$taxaD);
                    }
                }
                if($composicao===null&&(Titulos::centavos($acrescimo)!==0||Titulos::centavos($desconto)!==0))throw new DomainException('Ajustes exigem serviços contratados.');
                $valor=Titulos::centavos($composicao!==null?ValoresContratuais::ajustar($composicao['total'],$acrescimo,$desconto):(string)($d['valor']??''));if($valor<=0)throw new DomainException('Mensalidade inválida.');
                $db->prepare('INSERT INTO contratos(empresa_id,pessoa_id,categoria_id,centro_custo_id,numero,descricao,inicio,termino,primeira_competencia,dia_geracao,dia_vencimento,mes_cobranca,proporcional) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?)')->execute([$empresa,...$dados]);
                $id=(int)$db->lastInsertId();
                if($modalidade==='ANTECIPADA')$db->prepare('UPDATE contratos SET modalidade_cobranca=? WHERE empresa_id=? AND id=?')->execute([$modalidade,$empresa,$id]);
                if($composicao!==null){
                    ItensContratuais::inserir($db,$empresa,$id,$composicao['itens']);
                    $db->prepare('UPDATE contratos SET acrescimo_original=?,desconto_original=?,acrescimo_percentual_original=?,desconto_percentual_original=? WHERE empresa_id=? AND id=?')->execute([$acrescimo,$desconto,$taxaA,$taxaD,$empresa,$id]);
                }
                $db->prepare('INSERT INTO contratos_valores(empresa_id,contrato_id,competencia,valor) VALUES(?,?,?,?)')->execute([$empresa,$id,$dados[7],Titulos::decimal($valor)]);
                if($modalidade==='ANTECIPADA'){
                    $parcelas=ParcelamentoContratual::configurar(Titulos::decimal($valor),$dados[7],$d['plano_parcelas']);
                    if(array_key_exists('parcelas_contrato',$d))$parcelas=ParcelamentoContratual::personalizar($parcelas,$d['parcelas_contrato']);
                    ParcelamentoContratual::inserirNaTransacao($db,$u,$empresa,$id,$parcelas);
                }
            }else{
                if($anterior['primeira_competencia']!==$dados[7]){
                    if($anterior['modalidade_cobranca']!=='RECORRENTE')throw new DomainException('Primeira competência protegida.');
                    $s=$db->prepare('SELECT competencia FROM contratos_valores WHERE empresa_id=? AND contrato_id=? FOR UPDATE');$s->execute([$empresa,$id]);$valores=$s->fetchAll(PDO::FETCH_COLUMN);
                    if($valores!==[$anterior['primeira_competencia']])throw new DomainException('Primeira competência protegida por histórico de valores.');
                    $db->prepare('UPDATE contratos_valores SET competencia=? WHERE empresa_id=? AND contrato_id=? AND competencia=?')->execute([$dados[7],$empresa,$id,$anterior['primeira_competencia']]);
                    Permissoes::auditar($db,$u,'comercial.alterar_primeira_competencia','empresa='.$empresa.' contrato='.$id.' anterior='.$anterior['primeira_competencia'].' nova='.$dados[7]);
                }
                $db->prepare('UPDATE contratos SET pessoa_id=?,categoria_id=?,centro_custo_id=?,numero=?,descricao=?,inicio=?,termino=?,primeira_competencia=?,dia_geracao=?,dia_vencimento=?,mes_cobranca=?,proporcional=? WHERE empresa_id=? AND id=?')->execute([...$dados,$empresa,$id]);
            }
            Permissoes::auditar($db,$u,'comercial.salvar_contrato','empresa='.$empresa.' contrato='.$id);
            if($anexo!==null)Documentos::inserirNaTransacao($db,$u,$empresa,$id,$anexo);
            $db->commit();return $id;
        }catch(\Throwable $x){if($db->inTransaction())$db->rollBack();throw $x;}
    }
    public static function reajustar(PDO $central,int $u,int $org,int $empresa,int $id,string $competencia,string $valor):void {
        $db=self::contexto($central,$u,$org,$empresa,'comercial.editar');
        $v=Titulos::centavos($valor);
        if($v<=0||CalendarioContratual::data($competencia)->format('d')!=='01')throw new DomainException('Reajuste inválido.');
        $db->beginTransaction();
        try{
            $s=$db->prepare('SELECT primeira_competencia,termino,situacao,modalidade_cobranca FROM contratos WHERE empresa_id=? AND id=? FOR UPDATE');$s->execute([$empresa,$id]);$c=$s->fetch(PDO::FETCH_ASSOC);
            if(!$c||$c['modalidade_cobranca']==='ANTECIPADA'||!in_array($c['situacao'],['ATIVO','SUSPENSO'],true)||$competencia<=$c['primeira_competencia']||($c['termino']&&$competencia>$c['termino']))throw new DomainException('Competência indisponível.');
            $s=$db->prepare('SELECT 1 FROM contratos_cobrancas WHERE empresa_id=? AND contrato_id=? AND competencia>=? LIMIT 1');$s->execute([$empresa,$id,$competencia]);if($s->fetchColumn())throw new DomainException('Já existem cobranças nesta competência ou posteriores.');
            $s=$db->prepare('SELECT 1 FROM contratos_parcelas cp JOIN parcelas_financeiras p ON p.empresa_id=cp.empresa_id AND p.id=cp.parcela_id JOIN titulos_financeiros t ON t.empresa_id=p.empresa_id AND t.id=p.titulo_id WHERE cp.empresa_id=? AND cp.contrato_id=? AND t.data_competencia>=? LIMIT 1');$s->execute([$empresa,$id,$competencia]);if($s->fetchColumn())throw new DomainException('Já existem cobranças em lote nesta competência ou posteriores.');
            $db->prepare('INSERT INTO contratos_valores(empresa_id,contrato_id,competencia,valor) VALUES(?,?,?,?)')->execute([$empresa,$id,$competencia,Titulos::decimal($v)]);
            Permissoes::auditar($db,$u,'comercial.reajuste','empresa='.$empresa.' contrato='.$id.' competencia='.$competencia.' valor='.Titulos::decimal($v));
            $db->commit();
        }catch(\Throwable $x){if($db->inTransaction())$db->rollBack();throw $x;}
    }

    public static function transicao(string $origem,string $destino):bool {
        return in_array($destino,match($origem){
            'ATIVO'=>['SUSPENSO','ENCERRADO','CANCELADO'],
            'SUSPENSO'=>['ATIVO','ENCERRADO','CANCELADO'],
            default=>[]
        },true);
    }
    public static function situacao(PDO $central,int $u,int $org,int $empresa,int $id,string $destino,string $motivo):void {
        $db=self::contexto($central,$u,$org,$empresa,'comercial.editar');
        $motivo=trim($motivo);
        if($motivo===''||!mb_check_encoding($motivo,'UTF-8')||mb_strlen($motivo)>250)throw new DomainException('Informe o motivo, até 250 caracteres.');
        $db->beginTransaction();
        try{
            $s=$db->prepare('SELECT situacao,termino FROM contratos WHERE empresa_id=? AND id=? FOR UPDATE');$s->execute([$empresa,$id]);$v=$s->fetch(PDO::FETCH_ASSOC);
            if(!$v||!self::transicao($v['situacao'],$destino))throw new DomainException('Transição de situação inválida.');
            if($destino==='ATIVO'&&$v['termino']!==null&&$v['termino']<date('Y-m-d'))throw new DomainException('Vigência encerrada. Revise a data de término antes de reativar.');
            $db->prepare('UPDATE contratos SET situacao=? WHERE empresa_id=? AND id=?')->execute([$destino,$empresa,$id]);
            $db->prepare('INSERT INTO contratos_situacoes(empresa_id,contrato_id,anterior,nova,motivo,usuario_id) VALUES(?,?,?,?,?,?)')->execute([$empresa,$id,$v['situacao'],$destino,$motivo,$u]);
            Permissoes::auditar($db,$u,'comercial.situacao','empresa='.$empresa.' contrato='.$id.' anterior='.$v['situacao'].' nova='.$destino);
            $db->commit();
        }catch(\Throwable $x){if($db->inTransaction())$db->rollBack();throw $x;}
    }

    public static function renovar(PDO $central,int $u,int $org,int $empresa,int $id,?string $fim,string $motivo,?array $anexo=null, mixed $plano=null,?string $terminoEsperado=null):void {
        $db=self::contexto($central,$u,$org,$empresa,'comercial.editar');
        $motivo=trim($motivo);
        if($motivo===''||!mb_check_encoding($motivo,'UTF-8')||mb_strlen($motivo)>250)throw new DomainException('Informe o motivo da renovação.');
        if($fim!==null)CalendarioContratual::data($fim);
        $db->beginTransaction();
        try{
            $s=$db->prepare('SELECT situacao,termino,modalidade_cobranca FROM contratos WHERE empresa_id=? AND id=? FOR UPDATE');
            $s->execute([$empresa,$id]);$v=$s->fetch(PDO::FETCH_ASSOC);
            if(!$v||!in_array($v['situacao'],['ATIVO','SUSPENSO'],true)||$v['termino']===null)throw new DomainException('Contrato não elegível para renovação.');
            if($terminoEsperado!==null&&$terminoEsperado!==$v['termino'])throw new DomainException('A vigência mudou. Reabra o contrato antes de renovar.');
            if($fim!==null&&($fim<=$v['termino']||$fim<date('Y-m-d')))throw new DomainException('A nova vigência deve superar o término anterior e não estar expirada.');
            $parcelas = [];
            if ($v['modalidade_cobranca'] === 'ANTECIPADA') {
                self::contexto($central, $u, $org, $empresa, 'comercial.cobrar');
                self::contexto($central, $u, $org, $empresa, 'financeiro.editar');
                if ($v['situacao'] !== 'ATIVO' || $fim === null || !is_array($plano)) {
                    throw new DomainException('A renovação antecipada exige contrato ativo, novo término e plano financeiro.');
                }
                if (($plano['termino_anterior'] ?? '') !== $v['termino']) {
                    throw new DomainException('A vigência mudou. Reabra o contrato para conferir o novo período.');
                }
                $valor = $plano['valor'] ?? null;
                if (!is_string($valor)) throw new DomainException('Informe o valor do plano de renovação.');
                $competencia = CalendarioContratual::data($v['termino'])->modify('first day of next month')->format('Y-m-d');
                $parcelas = ParcelamentoContratual::configurar($valor, $competencia, $plano);
            } elseif ($plano !== null) {
                throw new DomainException('Plano antecipado indisponível para este contrato.');
            }
            $db->prepare('UPDATE contratos SET termino=? WHERE empresa_id=? AND id=?')->execute([$fim,$empresa,$id]);
            if ($parcelas) {
                ParcelamentoContratual::inserirNaTransacao($db, $u, $empresa, $id, $parcelas, $v['termino']);
            }
            $db->prepare('INSERT INTO contratos_renovacoes(empresa_id,contrato_id,termino_anterior,termino_novo,motivo,usuario_id) VALUES(?,?,?,?,?,?)')->execute([$empresa,$id,$v['termino'],$fim,$motivo,$u]);
            if($anexo!==null)Documentos::inserirNaTransacao($db,$u,$empresa,$id,$anexo);
            Permissoes::auditar($db,$u,'comercial.renovar','empresa='.$empresa.' contrato='.$id.' anterior='.$v['termino'].' novo='.($fim??'indeterminado'));
            $db->commit();
        }catch(\Throwable $x){if($db->inTransaction())$db->rollBack();throw $x;}
    }
}
