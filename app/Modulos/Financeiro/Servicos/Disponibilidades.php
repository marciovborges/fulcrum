<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Financeiro\Servicos;
use PDO;
use DomainException;
use Fulcrum\Nucleo\Permissoes;
final class Disponibilidades {
    private static function data(string $d):void {
        $dt=\DateTimeImmutable::createFromFormat('!Y-m-d',$d);
        if(!$dt||$dt->format('Y-m-d')!==$d||$d<'1000-01-01')throw new DomainException('Data inválida.');
    }
    private static function banco(PDO $c,int $u,int $o,int $e):PDO {
        [$db,$emp]=CadastrosBasicos::contexto($c,$u,$o,'financeiro.editar');
        if(!in_array($e,array_map('intval',array_column($emp,'id')),true))throw new DomainException('Empresa não autorizada.');
        return $db;
    }
    public static function saldoInicial(PDO $c,int $u,int $o,int $e,int $conta,string $data,string $valor):void {
        self::data($data);$neg=str_starts_with($valor,'-');$v=Titulos::centavos($neg?substr($valor,1):$valor);
        $db=self::banco($c,$u,$o,$e);$db->beginTransaction();
        try {
            $s=$db->prepare('SELECT id FROM contas_financeiras WHERE empresa_id=? AND id=? AND ativa=1 FOR UPDATE');$s->execute([$e,$conta]);if(!$s->fetchColumn())throw new DomainException('Conta inválida.');
            $db->prepare('INSERT INTO saldos_iniciais(empresa_id,conta_id,data_base,valor) VALUES(?,?,?,?)')->execute([$e,$conta,$data,($neg?'-':'').Titulos::decimal($v)]);
            Permissoes::auditar($db,$u,'financeiro.saldo_inicial','empresa='.$e.' conta='.$conta);$db->commit();
        }catch(\Throwable $x){if($db->inTransaction())$db->rollBack();throw $x;}
    }
    public static function transferir(PDO $c,int $u,int $o,int $e,int $origem,int $destino,string $data,string $valor,?int $estorno=null):int {
        self::data($data);$db=self::banco($c,$u,$o,$e);$db->beginTransaction();
        try{
            if($estorno!==null){
                $s=$db->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='vendas_caixas_movimentos' AND COLUMN_NAME='transferencia_id'");
                if((int)$s->fetchColumn()>0){
                    $s=$db->prepare('SELECT id FROM vendas_caixas_movimentos WHERE empresa_id=? AND transferencia_id=?');$s->execute([$e,$estorno]);
                    if($s->fetchColumn())throw new DomainException('Transferência vinculada ao caixa exige tratamento operacional.');
                }
            }
            $id=self::transferirNaTransacao($db,$u,$e,$origem,$destino,$data,$valor,$estorno);$db->commit();return $id;
        }catch(\Throwable $x){if($db->inTransaction())$db->rollBack();throw $x;}
    }
    public static function transferirNaTransacao(PDO $db,int $u,int $e,int $origem,int $destino,string $data,string $valor,?int $estorno=null):int {
            if(!$db->inTransaction())throw new \LogicException('Transação obrigatória.');
            self::data($data);
            if($estorno!==null){
                $s=$db->prepare('SELECT * FROM transferencias_financeiras WHERE empresa_id=? AND id=? AND estorno_de IS NULL FOR UPDATE');$s->execute([$e,$estorno]);$b=$s->fetch(PDO::FETCH_ASSOC);
                if(!$b||$data<$b['data_movimento'])throw new DomainException('Estorno inválido.');
                $origem=(int)$b['conta_destino_id'];$destino=(int)$b['conta_origem_id'];$valor=(string)$b['valor'];
            }
            $v=Titulos::centavos($valor);if($v<=0||$origem===$destino)throw new DomainException('Transferência inválida.');
            $s=$db->prepare('SELECT id,ativa FROM contas_financeiras WHERE empresa_id=? AND id IN (?,?) ORDER BY id FOR UPDATE');$s->execute([$e,$origem,$destino]);$contas=$s->fetchAll(PDO::FETCH_ASSOC);
            if(count($contas)!==2||($estorno===null&&in_array(0,array_map('intval',array_column($contas,'ativa')),true)))throw new DomainException('Contas inválidas.');
            $db->prepare('INSERT INTO transferencias_financeiras(empresa_id,conta_origem_id,conta_destino_id,data_movimento,valor,estorno_de) VALUES(?,?,?,?,?,?)')->execute([$e,$origem,$destino,$data,Titulos::decimal($v),$estorno]);
            $id=(int)$db->lastInsertId();Permissoes::auditar($db,$u,$estorno===null?'financeiro.transferencia':'financeiro.estorno_transferencia','empresa='.$e.' transferencia='.$id);return $id;
    }
    public static function saldos(PDO $c,int $u,int $o,string $data):array {
        self::data($data);[$db,$emp]=CadastrosBasicos::contexto($c,$u,$o,'financeiro.consultar');if(!$emp)return [];
        $ids=array_map('intval',array_column($emp,'id'));$m=implode(',',array_fill(0,count($ids),'?'));
        $sql="SELECT c.id,c.empresa_id,c.nome,c.ativa,s.data_base,CASE WHEN s.data_base IS NULL OR s.data_base>? THEN NULL ELSE s.valor+COALESCE((SELECT SUM((CASE WHEN t.natureza='RECEITA' THEN 1 ELSE -1 END)*(CASE WHEN b.estorno_de IS NULL THEN 1 ELSE -1 END)*(b.principal+b.juros+b.multa-b.desconto)) FROM baixas_financeiras b JOIN parcelas_financeiras p ON p.empresa_id=b.empresa_id AND p.id=b.parcela_id JOIN titulos_financeiros t ON t.empresa_id=p.empresa_id AND t.id=p.titulo_id WHERE b.empresa_id=c.empresa_id AND b.conta_id=c.id AND b.data_baixa BETWEEN s.data_base AND ?),0)+COALESCE((SELECT SUM(x.valor) FROM transferencias_financeiras x WHERE x.empresa_id=c.empresa_id AND x.conta_destino_id=c.id AND x.data_movimento BETWEEN s.data_base AND ?),0)-COALESCE((SELECT SUM(x.valor) FROM transferencias_financeiras x WHERE x.empresa_id=c.empresa_id AND x.conta_origem_id=c.id AND x.data_movimento BETWEEN s.data_base AND ?),0) END AS saldo FROM contas_financeiras c LEFT JOIN saldos_iniciais s ON s.empresa_id=c.empresa_id AND s.conta_id=c.id WHERE c.empresa_id IN ($m) ORDER BY c.empresa_id,c.nome";
        $s=$db->prepare($sql);$s->execute([$data,$data,$data,$data,...$ids]);return $s->fetchAll(PDO::FETCH_ASSOC);
    }
}
