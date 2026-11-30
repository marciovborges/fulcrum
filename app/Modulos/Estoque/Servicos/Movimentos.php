<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Estoque\Servicos;
use PDO;
use DomainException;
use Fulcrum\Nucleo\Permissoes;
use Fulcrum\Modulos\Financeiro\Servicos\CadastrosBasicos;
final class Movimentos {
    public static function registrar(PDO $central,int $u,int $org,int $empresa,int $produto,int $local,string $tipo,string $quantidade,string $motivo): int {
        if(!in_array($tipo,['ENTRADA','SAIDA','AJUSTE_ENTRADA','AJUSTE_SAIDA'],true))throw new DomainException('Tipo de movimento inválido.');
        $motivo=trim($motivo);
        if($motivo===''||mb_strlen($motivo)>250||PoliticaSaldo::unidades($quantidade)<=0)throw new DomainException('Quantidade ou motivo inválido.');
        $quantidade=PoliticaSaldo::decimal(PoliticaSaldo::unidades($quantidade));
        [$db,$empresas]=CadastrosBasicos::contexto($central,$u,$org,'estoque.movimentar');
        if(!in_array($empresa,array_map('intval',array_column($empresas,'id')),true))throw new DomainException('Empresa não autorizada.');
        $db->beginTransaction();
        try{
            // Mesma trava da configuração de saldo negativo.
            $s=$db->prepare('SELECT id FROM empresas WHERE id=? AND ativa=1 FOR UPDATE');$s->execute([$empresa]);
            if(!$s->fetchColumn())throw new DomainException('Empresa indisponível.');
            $s=$db->prepare('SELECT p.id FROM estoque_produtos p JOIN estoque_produtos_empresas v ON v.produto_id=p.id WHERE v.empresa_id=? AND p.id=? AND p.ativo=1 AND p.movimenta_estoque=1 FOR UPDATE');
            $s->execute([$empresa,$produto]);if(!$s->fetchColumn())throw new DomainException('Produto indisponível para movimentação.');
            $s=$db->prepare('SELECT id FROM estoque_locais WHERE empresa_id=? AND id=? AND ativo=1 FOR UPDATE');$s->execute([$empresa,$local]);
            if(!$s->fetchColumn())throw new DomainException('Local indisponível.');
            $db->prepare('INSERT INTO estoque_saldos(empresa_id,produto_id,local_id,quantidade) VALUES(?,?,?,0) ON DUPLICATE KEY UPDATE quantidade=quantidade')->execute([$empresa,$produto,$local]);
            $s=$db->prepare('SELECT quantidade FROM estoque_saldos WHERE empresa_id=? AND produto_id=? AND local_id=? FOR UPDATE');$s->execute([$empresa,$produto,$local]);
            $anterior=(string)$s->fetchColumn();
            $novo=PoliticaSaldo::calcular($anterior,$quantidade,in_array($tipo,['ENTRADA','AJUSTE_ENTRADA'],true),Configuracoes::permiteNegativo($db,$empresa));
            $db->prepare('UPDATE estoque_saldos SET quantidade=? WHERE empresa_id=? AND produto_id=? AND local_id=?')->execute([$novo,$empresa,$produto,$local]);
            $db->prepare('INSERT INTO estoque_movimentos(empresa_id,produto_id,local_id,tipo,quantidade,usuario_id,motivo) VALUES(?,?,?,?,?,?,?)')->execute([$empresa,$produto,$local,$tipo,$quantidade,$u,$motivo]);
            $id=(int)$db->lastInsertId();
            Permissoes::auditar($db,$u,'estoque.movimentar','movimento='.$id.' empresa='.$empresa.' produto='.$produto.' local='.$local.' saldo='.$anterior.'->'.$novo);
            $db->commit();return $id;
        }catch(\Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    }
}
