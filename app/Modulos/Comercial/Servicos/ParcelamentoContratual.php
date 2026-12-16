<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Comercial\Servicos;
use PDO;
use DomainException;
use Fulcrum\Modulos\Financeiro\Servicos\Titulos;
use Fulcrum\Nucleo\Permissoes;
final class ParcelamentoContratual {
    public static function calcular(string $valor,int $quantidade,string $modo):array {
        $base=Titulos::centavos($valor);
        if($base<=0||$quantidade<1||$quantidade>120||!in_array($modo,['DIVIDIR','REPETIR'],true))throw new DomainException('Parcelamento inválido.');
        if($modo==='DIVIDIR'&&$base<$quantidade)throw new DomainException('Valor insuficiente para dividir.');
        $r=[];
        for($i=0;$i<$quantidade;$i++)$r[]=Titulos::decimal($modo==='REPETIR'?$base:intdiv($base,$quantidade)+($i<$base%$quantidade?1:0));
        return $r;
    }
    public static function planejar(string $valor,int $quantidade,string $modo,string $primeiro,string $competencia,int $forma,int $intervalo=0):array {
        $inicio=CalendarioContratual::data($primeiro);
        $mes=CalendarioContratual::data($competencia);
        if($mes->format('d')!=='01'||$forma<1||$intervalo<0||$intervalo>365)throw new DomainException('Configuração de parcelas inválida.');
        $dia=(int)$inicio->format('d');$base=$inicio->modify('first day of this month');$r=[];
        foreach(self::calcular($valor,$quantidade,$modo) as $i=>$v){
            $m=$base->modify('+'.$i.' months');
            $r[]=['valor'=>$v,'vencimento'=>$intervalo>0?$inicio->modify('+'.($i*$intervalo).' days')->format('Y-m-d'):$m->setDate((int)$m->format('Y'),(int)$m->format('m'),min($dia,(int)$m->format('t')))->format('Y-m-d'),'competencia'=>$mes->modify('+'.$i.' months')->format('Y-m-d'),'forma_pagamento_id'=>$forma];
        }
        return $r;
    }
    public static function configurar(string $valor, string $competencia, array $plano): array {
        $quantidade = filter_var($plano['quantidade'] ?? null, FILTER_VALIDATE_INT);
        $forma = filter_var($plano['forma_pagamento_id'] ?? null, FILTER_VALIDATE_INT);
        $intervalo = filter_var($plano['intervalo'] ?? 0, FILTER_VALIDATE_INT);
        $modo = $plano['modo'] ?? null;
        $primeiro = $plano['primeiro_vencimento'] ?? null;
        if (!$quantidade || !$forma || $intervalo === false || !is_string($modo) || !is_string($primeiro)) {
            throw new DomainException('Plano de parcelas inválido.');
        }
        return self::planejar($valor, $quantidade, $modo, $primeiro, $competencia, $forma, $intervalo);
    }

    // Conversão inicial: preserva o cadastro e impede sobreposição com cobranças anteriores.
    public static function gerarExistente(PDO $central,int $u,int $org,int $empresa,int $contrato,array $plano,?array $ajustes=null,?string $previa=null):void {
        $db=Contratos::contexto($central,$u,$org,$empresa,'comercial.editar');
        Contratos::contexto($central,$u,$org,$empresa,'comercial.cobrar');
        Contratos::contexto($central,$u,$org,$empresa,'financeiro.editar');
        $db->beginTransaction();
        try{
            $s=$db->prepare('SELECT id FROM empresas WHERE id=? AND ativa=1 FOR UPDATE');$s->execute([$empresa]);
            if(!$s->fetchColumn())throw new DomainException('Empresa indisponível.');
            $s=$db->prepare("SELECT * FROM contratos WHERE empresa_id=? AND id=? AND situacao='ATIVO' AND modalidade_cobranca='RECORRENTE' FOR UPDATE");
            $s->execute([$empresa,$contrato]);$c=$s->fetch(PDO::FETCH_ASSOC);
            if(!$c)throw new DomainException('A geração exige contrato ativo e recorrente.');
            $base=self::baseExistente($db,$empresa,$contrato);
            if($previa!==null&&!hash_equals(self::assinaturaPrevia($base,$plano),$previa))throw new DomainException('Prévia desatualizada. Confira novamente as parcelas.');
            $parcelas=self::configurar($base['valor'],$base['competencia'],$plano);
            if(($base['historico']||$c['termino']===null)&&($plano['modo']??null)!=='REPETIR')throw new DomainException('Com cobranças anteriores, utilize repetição do valor vigente.');
            if($ajustes!==null)$parcelas=self::personalizar($parcelas,$ajustes);
            $ultima=$parcelas[count($parcelas)-1]['competencia'];
            if($c['termino']!==null&&substr($ultima,0,7)!==substr($c['termino'],0,7))throw new DomainException('O plano deve abranger todas as competências da vigência contratual.');
            if($c['termino']!==null)$db->prepare("UPDATE contratos SET modalidade_cobranca='ANTECIPADA' WHERE empresa_id=? AND id=?")->execute([$empresa,$contrato]);
            self::inserirNaTransacao($db,$u,$empresa,$contrato,$parcelas,null,$base['competencia']);
            Permissoes::auditar($db,$u,$c['termino']===null?'comercial.gerar_lote_recorrente':'comercial.converter_parcelamento','empresa='.$empresa.' contrato='.$contrato.' quantidade='.count($parcelas));
            $db->commit();
        }catch(\Throwable $x){if($db->inTransaction())$db->rollBack();throw $x;}
    }

    public static function assinaturaPrevia(array $base,array $plano):string {
        $normalizado=self::configurar($base['valor'],$base['competencia'],$plano);
        return hash('sha256',json_encode([$base,$normalizado],JSON_THROW_ON_ERROR));
    }

    public static function baseExistente(PDO $db,int $empresa,int $contrato):array {
        $s=$db->prepare("SELECT primeira_competencia,termino FROM contratos WHERE empresa_id=? AND id=? AND situacao='ATIVO' AND modalidade_cobranca='RECORRENTE'");
        $s->execute([$empresa,$contrato]);$c=$s->fetch(PDO::FETCH_ASSOC);
        if(!$c)throw new DomainException('Contrato ativo e recorrente obrigatório.');
        $s=$db->prepare('SELECT competencia FROM contratos_cobrancas WHERE empresa_id=? AND contrato_id=? UNION ALL SELECT t.data_competencia FROM contratos_parcelas cp JOIN parcelas_financeiras p ON p.empresa_id=cp.empresa_id AND p.id=cp.parcela_id JOIN titulos_financeiros t ON t.empresa_id=p.empresa_id AND t.id=p.titulo_id WHERE cp.empresa_id=? AND cp.contrato_id=? ORDER BY competencia');$s->execute([$empresa,$contrato,$empresa,$contrato]);$historico=$s->fetchAll(PDO::FETCH_COLUMN);
        $inicio=$c['primeira_competencia'];
        foreach($historico as $mes){
            if($mes!==$inicio)throw new DomainException('Histórico com lacunas exige revisão manual.');
            $inicio=CalendarioContratual::data($inicio)->modify('+1 month')->format('Y-m-d');
        }
        if($c['termino']!==null&&substr($inicio,0,7)>substr($c['termino'],0,7))throw new DomainException('Não há competências restantes.');
        $s=$db->prepare('SELECT competencia,valor FROM contratos_valores WHERE empresa_id=? AND contrato_id=? ORDER BY competencia');$s->execute([$empresa,$contrato]);$valor=null;
        foreach($s->fetchAll(PDO::FETCH_ASSOC) as $v){
            if($v['competencia']>$inicio)throw new DomainException('Reajustes futuros exigem revisão antes da conversão.');
            $valor=(string)$v['valor'];
        }
        if($valor===null)throw new DomainException('Valor contratual indisponível.');
        return ['valor'=>$valor,'competencia'=>$inicio,'historico'=>count($historico),'termino'=>$c['termino']];
    }

    // Personalização mantém quantidade, competências e total calculados pelo servidor.
    public static function personalizar(array $plano,array $ajustes):array {
        if(count($plano)!==count($ajustes)||!array_is_list($ajustes))throw new DomainException('Quantidade de parcelas divergente.');
        $esperado=0;$informado=0;
        foreach($plano as $i=>$p){
            $a=$ajustes[$i];
            if(!is_array($a)||array_diff(array_keys($a),['valor','vencimento','forma_pagamento_id','categoria_id','centro_custo_id','observacao']))throw new DomainException('Personalização inválida.');
            $esperado+=Titulos::centavos($p['valor']);
            $p=array_replace($p,$a);
            if(!is_string($p['valor'])||!is_string($p['vencimento']))throw new DomainException('Valor ou vencimento inválido.');
            $v=Titulos::centavos($p['valor']);
            if($v<=0)throw new DomainException('Parcela deve ter valor positivo.');
            CalendarioContratual::data($p['vencimento']);
            $informado+=$v;$plano[$i]=$p;
        }
        if($esperado!==$informado)throw new DomainException('Total das parcelas diverge do plano contratual.');
        return $plano;
    }
    // Chamador valida permissões comercial.cobrar e financeiro.editar e controla a transação.
    public static function inserirNaTransacao(PDO $db,int $u,int $empresa,int $contrato,array $parcelas, ?string $terminoAnterior = null, ?string $inicioConversao = null):void {
        if(!$db->inTransaction())throw new \LogicException('Transação obrigatória.');
        if(!$parcelas||count($parcelas)>120||!array_is_list($parcelas))throw new DomainException('Quantidade de parcelas inválida.');
        $s=$db->prepare("SELECT * FROM contratos WHERE empresa_id=? AND id=? AND situacao='ATIVO' AND (modalidade_cobranca='ANTECIPADA' OR (modalidade_cobranca='RECORRENTE' AND termino IS NULL)) FOR UPDATE");
        $s->execute([$empresa,$contrato]);$c=$s->fetch(PDO::FETCH_ASSOC);
        if(!$c||($c['termino']===null&&$inicioConversao===null))throw new DomainException('Contrato indisponível para geração.');
        $s = $db->prepare('SELECT 1 FROM contratos_cobrancas WHERE empresa_id=? AND contrato_id=? LIMIT 1');
        $s->execute([$empresa, $contrato]);
        if ($s->fetchColumn() && $inicioConversao === null && $terminoAnterior === null) throw new DomainException('Contrato já possui cobranças recorrentes.');
        $s = $db->prepare('SELECT COALESCE(MAX(numero),0) FROM contratos_parcelas WHERE empresa_id=? AND contrato_id=?');
        $s->execute([$empresa, $contrato]);
        $numero = (int)$s->fetchColumn();
        if ($numero && $terminoAnterior === null && $inicioConversao === null) throw new DomainException('Contrato já possui parcelas.');
        $primeira = $terminoAnterior === null ? ($inicioConversao ?? $c['primeira_competencia'])
            : CalendarioContratual::data($terminoAnterior)->modify('first day of next month')->format('Y-m-d');
        foreach($parcelas as $p){
            $numero++;
            if(!is_array($p))throw new DomainException('Parcela inválida.');
            $forma=filter_var($p['forma_pagamento_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
            $categoria=filter_var($p['categoria_id']??$c['categoria_id'],FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
            $centro=filter_var(($p['centro_custo_id']??$c['centro_custo_id'])?:0,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
            $obs=$p['observacao']??'';
            if(!$forma||!$categoria||$centro===false||!is_string($obs)||!mb_check_encoding($obs,'UTF-8')||mb_strlen($obs)>250)throw new DomainException('Dados da parcela inválidos.');
            $s=$db->prepare('SELECT id FROM vendas_formas_pagamento WHERE empresa_id=? AND id=? AND ativo=1 FOR UPDATE');$s->execute([$empresa,$forma]);
            if(!$s->fetchColumn())throw new DomainException('Forma de pagamento inválida.');
            $v=$p['valor']??null;$data=$p['vencimento']??null;$competencia=$p['competencia']??null;
            if(!is_string($v)||!is_string($data)||!is_string($competencia))throw new DomainException('Valor ou data inválidos.');
            CalendarioContratual::data($data);
            if(CalendarioContratual::data($competencia)->format('d')!=='01'||$competencia<max($primeira,$c['primeira_competencia'])||($c['termino']!==null&&substr($competencia,0,7)>substr($c['termino'],0,7)))throw new DomainException('Competência fora da vigência.');
            $s=$db->prepare('SELECT 1 FROM contratos_cobrancas WHERE empresa_id=? AND contrato_id=? AND competencia=?');$s->execute([$empresa,$contrato,$competencia]);if($s->fetchColumn())throw new DomainException('Competência já faturada.');
            $s=$db->prepare('SELECT 1 FROM contratos_parcelas cp JOIN parcelas_financeiras p ON p.empresa_id=cp.empresa_id AND p.id=cp.parcela_id JOIN titulos_financeiros t ON t.empresa_id=p.empresa_id AND t.id=p.titulo_id WHERE cp.empresa_id=? AND cp.contrato_id=? AND t.data_competencia=? LIMIT 1');$s->execute([$empresa,$contrato,$competencia]);if($s->fetchColumn())throw new DomainException('Competência já faturada em lote.');
            $rotulo = $terminoAnterior === null && $c['termino']!==null && $inicioConversao===null ? $numero.'/'.count($parcelas) : (string)$numero;
            $id=Titulos::inserirNaTransacao($db,$u,$empresa,['natureza'=>'RECEITA','descricao'=>mb_substr('Contrato '.$c['numero'].' - parcela '.$rotulo.' - '.$c['descricao'],0,250),'pessoa_id'=>$c['pessoa_id'],'categoria_id'=>$categoria,'centro_custo_id'=>$centro,'valor'=>$v,'data_emissao'=>date('Y-m-d'),'data_competencia'=>$competencia,'observacoes'=>$obs],[['valor'=>$v,'vencimento'=>$data]],exigirCliente:true);
            $s=$db->prepare('SELECT id FROM parcelas_financeiras WHERE empresa_id=? AND titulo_id=? AND numero=1');$s->execute([$empresa,$id]);$pid=$s->fetchColumn();
            if(!$pid)throw new \LogicException('Parcela financeira não localizada.');
            $db->prepare('INSERT INTO contratos_parcelas(empresa_id,contrato_id,numero,parcela_id,forma_pagamento_id,observacao) VALUES(?,?,?,?,?,?)')->execute([$empresa,$contrato,$numero,$pid,$forma,$obs===''?null:$obs]);
        }
        Permissoes::auditar($db,$u,'comercial.parcelamento','empresa='.$empresa.' contrato='.$contrato.' parcelas='.count($parcelas));
    }
}
