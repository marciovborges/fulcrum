<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Financeiro\Servicos;
use PDO;
use DomainException;
use Fulcrum\Nucleo\Permissoes;
final class Edicao {
    public static function parcelamento(array $d):array {
        $q=filter_var($d['quantidade']??1,FILTER_VALIDATE_INT);
        $i=filter_var($d['intervalo']??30,FILTER_VALIDATE_INT);
        $modo=$d['modo']??'mensal';$p=[];
        if($modo==='datas'){
            $texto=$d['parcelas_personalizadas']??'';
            if(!is_string($texto)||strlen($texto)>20000)throw new DomainException('Parcelas inválidas.');
            $linhas=preg_split('/\r\n|\n|\r/',trim($texto));
            if(count($linhas)>360)throw new DomainException('Limite de parcelas excedido.');
            $resultado=[];$soma=0;
            foreach($linhas as $linha){
                if(!preg_match('/^(\d{4}-\d{2}-\d{2})\s*;\s*(\d{1,13}(?:[.,]\d{1,2})?)$/D',trim($linha),$m))throw new DomainException('Informe uma parcela por linha: AAAA-MM-DD;valor.');
                $data=Parcelamento::data($m[1])->format('Y-m-d');
                $valor=Titulos::centavos(str_replace(',','.',$m[2]));
                if($valor<=0)throw new DomainException('Valor de parcela inválido.');
                $soma+=$valor;$resultado[]=['vencimento'=>$data,'valor'=>Titulos::decimal($valor)];
            }
            if($soma!==Titulos::centavos((string)($d['valor']??'')))throw new DomainException('Soma das parcelas diferente do valor total.');
            return $resultado;
        }
        if($modo==='prazos'){
            $v=$d['prazos']??'';
            if(!is_string($v)||!preg_match('/^\d{1,5}(?:\/\d{1,5}){0,359}$/D',$v))throw new DomainException('Prazos inválidos.');
            $p=array_map('intval',explode('/',$v));
        }
        if($q===false||$i===false)throw new DomainException('Parcelamento inválido.');
        return Parcelamento::gerar((string)($d['valor']??''),(string)($d['vencimento']??''),$q,$modo,$i,$p);
    }
    public static function contexto(PDO $c,int $u,int $o,int $e):PDO {
        [$db,$emp]=CadastrosBasicos::contexto($c,$u,$o,'financeiro.editar');
        if(!in_array($e,array_map('intval',array_column($emp,'id')),true))throw new DomainException('Empresa não autorizada.');
        return $db;
    }
    // Executar dentro da transação, após bloquear o título financeiro.
    public static function protegerOrigemContratual(PDO $db,int $empresa,int $titulo):void {
        if(!$db->inTransaction())throw new \LogicException('Transação obrigatória.');
        if(self::origemContratual($db,$empresa,$titulo)!==null)throw new DomainException('Lançamento vinculado a contrato: altere os dados no módulo de Contratos.');
    }
    public static function origemContratual(PDO $db,int $empresa,int $titulo):?int {
        $consultas=[
            'contratos_cobrancas'=>'SELECT contrato_id FROM contratos_cobrancas WHERE empresa_id=? AND titulo_id=? LIMIT 1',
            'contratos_parcelas'=>'SELECT cp.contrato_id FROM contratos_parcelas cp JOIN parcelas_financeiras p ON p.empresa_id=cp.empresa_id AND p.id=cp.parcela_id WHERE cp.empresa_id=? AND p.titulo_id=? LIMIT 1'
        ];
        foreach($consultas as $tabela=>$sql){
            $q=$db->prepare('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?');
            $q->execute([$tabela]);
            if(!(int)$q->fetchColumn())continue;
            $q=$db->prepare($sql);$q->execute([$empresa,$titulo]);
            $id=$q->fetchColumn();if($id!==false)return (int)$id;
        }
        return null;
    }
    public static function salvar(PDO $c,int $u,int $o,int $e,array $d):void {
        $db=self::contexto($c,$u,$o,$e);$acao=$d['acao']??'';
        $id=filter_var($d['titulo_id']??0,FILTER_VALIDATE_INT);$pid=filter_var($d['parcela_id']??0,FILTER_VALIDATE_INT);
        if($acao==='editar_parcela'){
            $s=$db->prepare('SELECT titulo_id FROM parcelas_financeiras WHERE empresa_id=? AND id=?');$s->execute([$e,$pid]);$id=(int)$s->fetchColumn();
        }
        $db->beginTransaction();
        try{
            $s=$db->prepare('SELECT * FROM titulos_financeiros WHERE empresa_id=? AND id=? FOR UPDATE');$s->execute([$e,$id]);$t=$s->fetch(PDO::FETCH_ASSOC);
            if(!$t||$t['cancelado'])throw new DomainException('Título indisponível.');
            self::protegerOrigemContratual($db,$e,(int)$id);
            // A tabela comercial é criada somente na migração 025.
            $q=$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='vendas_finalizacoes'");
            if((int)$q->fetchColumn()>0){
                $q=$db->prepare('SELECT 1 FROM vendas_finalizacoes WHERE empresa_id=? AND titulo_id=?');$q->execute([$e,$id]);
                if($q->fetchColumn())throw new DomainException('Título originado de venda: utilize as operações comerciais.');
            }
            $s=$db->prepare('SELECT * FROM parcelas_financeiras WHERE empresa_id=? AND titulo_id=? ORDER BY id FOR UPDATE');$s->execute([$e,$id]);$ps=$s->fetchAll(PDO::FETCH_ASSOC);
            $s=$db->prepare('SELECT COUNT(*),COALESCE(SUM(CASE WHEN estorno_de IS NULL THEN principal ELSE -principal END),0) FROM baixas_financeiras WHERE empresa_id=? AND parcela_id=?');
            $historico=false;$livres=[];$total=0;$max=0;
            foreach($ps as &$p){$s->execute([$e,$p['id']]);[$n,$pago]=$s->fetch(PDO::FETCH_NUM);$p['historico']=(int)$n>0;$p['pago']=Titulos::centavos((string)$pago);$historico=$historico||$p['historico'];if(!$p['historico'])$livres[]=$p;$total+=Titulos::centavos((string)$p['valor']);$max=max($max,(int)$p['numero']);}unset($p);
            if($acao==='editar_parcela'){
                $p=null;foreach($ps as $x)if((int)$x['id']===$pid)$p=$x;
                if(!$p||$p['pago']>=Titulos::centavos((string)$p['valor']))throw new DomainException('Parcela liquidada ou indisponível.');
                $v=Titulos::centavos((string)($d['valor']??''));$data=Parcelamento::data((string)($d['vencimento']??''))->format('Y-m-d');
                if($v<=0||$v<$p['pago'])throw new DomainException('Valor inferior ao principal liquidado.');
                $total+=$v-Titulos::centavos((string)$p['valor']);
                if($total>999999999999999)throw new DomainException('Total excede o limite.');
                $db->prepare('UPDATE parcelas_financeiras SET valor=?,vencimento=? WHERE empresa_id=? AND id=?')->execute([Titulos::decimal($v),$data,$e,$pid]);
                $db->prepare('UPDATE titulos_financeiros SET valor=? WHERE empresa_id=? AND id=?')->execute([Titulos::decimal($total),$e,$id]);
                Permissoes::auditar($db,$u,'financeiro.editar_parcela','empresa='.$e.' parcela='.$pid.' antes='.$p['valor'].'/'.$p['vencimento'].' depois='.Titulos::decimal($v).'/'.$data);
            }elseif($acao==='reparcelar'){
                // Mantém IDs e baixas; reduz parcelas parcialmente liquidadas ao principal pago.
                $saldo=0;$parciais=[];
                foreach($livres as $p)$saldo+=Titulos::centavos((string)$p['valor']);
                foreach($ps as $p){
                    $restante=Titulos::centavos((string)$p['valor'])-$p['pago'];
                    if($p['historico']&&$p['pago']>0&&$restante>0){$saldo+=$restante;$parciais[]=$p;}
                }
                if(!$saldo)throw new DomainException('Sem parcelas livres para reparcelar.');
                $d['valor']=Titulos::decimal($saldo);$novas=self::parcelamento($d);
                if(count($ps)-count($livres)+count($novas)>360)throw new DomainException('Limite de parcelas excedido.');
                $reduzir=$db->prepare('UPDATE parcelas_financeiras SET valor=? WHERE empresa_id=? AND id=?');
                foreach($parciais as $p){
                    $reduzir->execute([Titulos::decimal($p['pago']),$e,$p['id']]);
                    Permissoes::auditar($db,$u,'financeiro.reparcelar_parcial','titulo='.$id.' parcela='.$p['id'].' antes='.$p['valor'].' depois='.Titulos::decimal($p['pago']));
                }
                $q=$db->prepare('SELECT 1 FROM financeiro_documentos WHERE empresa_id=? AND parcela_id=? LIMIT 1');
                foreach($livres as $p){$q->execute([$e,$p['id']]);if($q->fetchColumn())throw new DomainException('Parcela com documento vinculado: reparcelamento indisponível até revisão do vínculo.');}
                $del=$db->prepare('DELETE FROM parcelas_financeiras WHERE empresa_id=? AND id=?');
                foreach($livres as $p){Permissoes::auditar($db,$u,'financeiro.reparcelar_anterior','titulo='.$id.' parcela='.$p['id'].' valor='.$p['valor'].' vencimento='.$p['vencimento']);$del->execute([$e,$p['id']]);}
                $ins=$db->prepare('INSERT INTO parcelas_financeiras(empresa_id,titulo_id,numero,vencimento,valor) VALUES(?,?,?,?,?)');
                foreach($novas as $p){$ins->execute([$e,$id,++$max,$p['vencimento'],$p['valor']]);Permissoes::auditar($db,$u,'financeiro.reparcelar_nova','titulo='.$id.' parcela='.$db->lastInsertId().' valor='.$p['valor'].' vencimento='.$p['vencimento']);}
            }elseif($acao==='editar_titulo'){
                if($historico)throw new DomainException('Título com histórico de baixa: altere apenas parcelas elegíveis.');
                $desc=trim((string)($d['descricao']??''));$doc=trim((string)($d['documento']??''));
                if($desc===''||mb_strlen($desc)>250||mb_strlen($doc)>100)throw new DomainException('Descrição ou documento inválido.');
                $obs=Titulos::observacoes($d['observacoes']??($t['observacoes']??''));
                $em=Parcelamento::data((string)($d['data_emissao']??''))->format('Y-m-d');$co=Parcelamento::data((string)($d['data_competencia']??''))->format('Y-m-d');
                if($co!==$t['data_competencia']){ $s=$db->prepare('SELECT 1 FROM contratos_cobrancas WHERE empresa_id=? AND titulo_id=?');$s->execute([$e,$id]);if($s->fetchColumn())throw new DomainException('Competência contratual não pode ser alterada.'); }
                $pessoa=filter_var($d['pessoa_id']??$t['pessoa_id'],FILTER_VALIDATE_INT);
                $categoria=filter_var($d['categoria_id']??$t['categoria_id'],FILTER_VALIDATE_INT);
                $centro=filter_var(($d['centro_custo_id']??$t['centro_custo_id'])?:0,FILTER_VALIDATE_INT);
                if(!$pessoa||!$categoria||$centro===false||$centro<0)throw new DomainException('Cadastro inválido.');
                $papel=$t['natureza']==='RECEITA'?'cliente':'fornecedor';
                $s=$db->prepare("SELECT id FROM pessoas WHERE empresa_id=? AND id=? AND ativa=1 AND $papel=1 FOR UPDATE");$s->execute([$e,$pessoa]);if(!$s->fetchColumn())throw new DomainException('Pessoa inválida.');
                $s=$db->prepare('SELECT id FROM categorias_financeiras WHERE empresa_id=? AND id=? AND ativa=1 AND natureza=? FOR UPDATE');$s->execute([$e,$categoria,$t['natureza']]);if(!$s->fetchColumn())throw new DomainException('Categoria inválida.');
                if($centro){$s=$db->prepare('SELECT id FROM centros_custo WHERE empresa_id=? AND id=? AND ativo=1 FOR UPDATE');$s->execute([$e,$centro]);if(!$s->fetchColumn())throw new DomainException('Centro inválido.');}
                if($pessoa!==(int)$t['pessoa_id']){$s=$db->prepare('SELECT 1 FROM contratos_cobrancas WHERE empresa_id=? AND titulo_id=?');$s->execute([$e,$id]);if($s->fetchColumn())throw new DomainException('Cliente de cobrança contratual não pode ser alterado.');}
                $db->prepare('UPDATE titulos_financeiros SET descricao=?,documento=?,observacoes=?,data_emissao=?,data_competencia=?,pessoa_id=?,categoria_id=?,centro_custo_id=? WHERE empresa_id=? AND id=?')->execute([$desc,$doc?:null,$obs?:null,$em,$co,$pessoa,$categoria,$centro?:null,$e,$id]);
                foreach(['pessoa_id'=>$pessoa,'categoria_id'=>$categoria,'centro_custo_id'=>$centro?:null,'descricao'=>$desc,'documento'=>$doc?:null] as $campo=>$novo){
                    if((string)$t[$campo]!== (string)$novo)Permissoes::auditar($db,$u,'financeiro.editar_campo','titulo='.$id.' campo='.$campo.' antes='.json_encode($t[$campo],JSON_UNESCAPED_UNICODE).' depois='.json_encode($novo,JSON_UNESCAPED_UNICODE));
                }
                if((string)$t['observacoes']!==$obs)Permissoes::auditar($db,$u,'financeiro.editar_observacoes','titulo='.$id.' hash_anterior='.hash('sha256',(string)$t['observacoes']).' hash_novo='.hash('sha256',$obs));
                Permissoes::auditar($db,$u,'financeiro.editar_titulo','empresa='.$e.' titulo='.$id.' emissao='.$t['data_emissao'].'>'.$em.' competencia='.$t['data_competencia'].'>'.$co);
            }else throw new DomainException('Operação inválida.');
            $db->commit();
        }catch(\Throwable $x){if($db->inTransaction())$db->rollBack();throw $x;}
    }
}
