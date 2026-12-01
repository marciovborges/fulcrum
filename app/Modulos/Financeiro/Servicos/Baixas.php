<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Financeiro\Servicos;
use PDO;
use DomainException;
use Fulcrum\Nucleo\Permissoes;
final class Baixas {
    public static function registrar(PDO $central,int $u,int $org,int $empresa,int $parcela,array $dados,?int $estorno=null,?array $anexo=null):int {
        [$db,$empresas]=CadastrosBasicos::contexto($central,$u,$org,'financeiro.editar');
        if(!in_array($empresa,array_map('intval',array_column($empresas,'id')),true))throw new DomainException('Empresa não autorizada.');
        $db->beginTransaction();
        try{
            $s=$db->prepare('SELECT id FROM empresas WHERE id=? AND ativa=1 FOR UPDATE');$s->execute([$empresa]);
            if(!$s->fetchColumn())throw new DomainException('Empresa indisponível.');
            if($estorno!==null){
                $s=$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='vendas_pagamentos'");
                if((int)$s->fetchColumn()>0){
                    $s=$db->prepare('SELECT id FROM vendas_pagamentos WHERE empresa_id=? AND parcela_id=? AND baixa_id=?');$s->execute([$empresa,$parcela,$estorno]);
                    if($s->fetchColumn())throw new DomainException('Estorno de recebimento comercial deve ser realizado pela venda.');
                }
            }
            $id=self::registrarNaTransacao($db,$u,$empresa,$parcela,$dados,$estorno,$anexo);
            $db->commit();return $id;
        }catch(\Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    }
    // Uso interno: autorização e controle da transação pertencem ao chamador.
    public static function registrarNaTransacao(PDO $db,int $u,int $empresa,int $parcela,array $dados,?int $estorno=null,?array $anexo=null):int {
        if(!$db->inTransaction())throw new \LogicException('Transação obrigatória.');
        $data=$dados['data_baixa']??'';
        if(!is_string($data)||!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$data)||!checkdate((int)substr($data,5,2),(int)substr($data,8,2),(int)substr($data,0,4))||$data<'1000-01-01')throw new DomainException('Data inválida.');
        $s=$db->prepare('SELECT id FROM empresas WHERE id=? AND ativa=1 FOR UPDATE');$s->execute([$empresa]);
        if(!$s->fetchColumn())throw new DomainException('Empresa indisponível.');
        $s=$db->prepare('SELECT titulo_id FROM parcelas_financeiras WHERE empresa_id=? AND id=?');$s->execute([$empresa,$parcela]);$titulo=$s->fetchColumn();
        if(!$titulo)throw new DomainException('Parcela indisponível.');
            $s=$db->prepare('SELECT cancelado FROM titulos_financeiros WHERE empresa_id=? AND id=? FOR UPDATE');$s->execute([$empresa,$titulo]);$cancelado=$s->fetchColumn();
            if($cancelado===false||(int)$cancelado!==0)throw new DomainException('Título indisponível.');
            $s=$db->prepare('SELECT valor,0 AS cancelado FROM parcelas_financeiras WHERE empresa_id=? AND id=? AND titulo_id='.(int)$titulo.' FOR UPDATE');
            $s->execute([$empresa,$parcela]);$p=$s->fetch(PDO::FETCH_ASSOC);
            if(!$p||$p['cancelado'])throw new DomainException('Parcela indisponível.');
            if($estorno!==null){
                $s=$db->prepare('SELECT * FROM baixas_financeiras WHERE empresa_id=? AND parcela_id=? AND id=? AND estorno_de IS NULL FOR UPDATE');
                $s->execute([$empresa,$parcela,$estorno]);$b=$s->fetch(PDO::FETCH_ASSOC);
                if(!$b||$data<$b['data_baixa'])throw new DomainException('Estorno inválido.');
                $s=$db->prepare('SELECT id FROM baixas_financeiras WHERE estorno_de=?');$s->execute([$estorno]);if($s->fetchColumn())throw new DomainException('Baixa já estornada.');
                $conta=(int)$b['conta_id'];$valores=array_map(static fn($c)=>$b[$c],['principal','juros','multa','desconto']);
            }else{
                $conta=filter_var($dados['conta_id']??null,FILTER_VALIDATE_INT);
                $s=$db->prepare('SELECT id FROM contas_financeiras WHERE empresa_id=? AND id=? AND ativa=1 FOR UPDATE');$s->execute([$empresa,$conta]);if(!$s->fetchColumn())throw new DomainException('Conta inválida.');
                $v=[];foreach(['principal','juros','multa','desconto'] as $c){$x=$dados[$c]??'0';if(!is_string($x))throw new DomainException('Valor inválido.');$v[]=Titulos::centavos($x);}
                $s=$db->prepare('SELECT COALESCE(SUM(CASE WHEN estorno_de IS NULL THEN principal ELSE -principal END),0) FROM baixas_financeiras WHERE empresa_id=? AND parcela_id=?');$s->execute([$empresa,$parcela]);
                $saldo=Titulos::centavos((string)$p['valor'])-Titulos::centavos((string)$s->fetchColumn());
                if($v[0]<=0||$v[0]>$saldo||$v[3]>$v[0]+$v[1]+$v[2])throw new DomainException('Valor de baixa inválido.');
                $valores=array_map([Titulos::class,'decimal'],$v);
            }
            $s=$db->prepare('INSERT INTO baixas_financeiras(empresa_id,parcela_id,conta_id,data_baixa,principal,juros,multa,desconto,estorno_de) VALUES(?,?,?,?,?,?,?,?,?)');
            $s->execute([$empresa,$parcela,$conta,$data,...$valores,$estorno]);$id=(int)$db->lastInsertId();
            Permissoes::auditar($db,$u,$estorno===null?'financeiro.baixa':'financeiro.estorno','empresa='.$empresa.' baixa='.$id);
            if($anexo!==null)Documentos::inserirNaTransacao($db,$u,$empresa,(int)$titulo,$anexo,$parcela,$id);
        return $id;
    }
}
