<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Estoque\Servicos;
use PDO;
use DomainException;
use Fulcrum\Nucleo\Permissoes;
use Fulcrum\Modulos\Financeiro\Servicos\CadastrosBasicos;
final class Movimentos {
    public static function registrar(PDO $central,int $u,int $org,int $empresa,int $produto,int $local,string $tipo,string $quantidade,string $motivo,?string $chave=null): int {
        if(!in_array($tipo,['ENTRADA','SAIDA','AJUSTE_ENTRADA','AJUSTE_SAIDA'],true))throw new DomainException('Tipo de movimento inválido.');
        $motivo=trim($motivo);
        if($motivo===''||mb_strlen($motivo)>250||PoliticaSaldo::unidades($quantidade)<=0)throw new DomainException('Quantidade ou motivo inválido.');
        $quantidade=PoliticaSaldo::decimal(PoliticaSaldo::unidades($quantidade));
        [$db,$empresas]=CadastrosBasicos::contexto($central,$u,$org,'estoque.movimentar');
        if(!in_array($empresa,array_map('intval',array_column($empresas,'id')),true))throw new DomainException('Empresa não autorizada.');
        $db->beginTransaction();
        try{
            $s=$db->prepare('SELECT id FROM empresas WHERE id=? AND ativa=1 FOR UPDATE');$s->execute([$empresa]);
            if(!$s->fetchColumn())throw new DomainException('Empresa indisponível.');
            self::reservarOperacao($db,$empresa,$u,$chave);
            $id=self::registrarNaTransacao($db,$u,$empresa,$produto,$local,$tipo,$quantidade,$motivo);
            $db->commit();return $id;
        }catch(\Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    }
    // Uso interno: autorização e controle de commit/rollback pertencem ao chamador.
    public static function registrarNaTransacao(PDO $db,int $u,int $empresa,int $produto,int $local,string $tipo,string $quantidade,string $motivo):int {
        if(!$db->inTransaction())throw new \LogicException('Transação obrigatória.');
        if(!in_array($tipo,['ENTRADA','SAIDA','AJUSTE_ENTRADA','AJUSTE_SAIDA'],true))throw new DomainException('Tipo de movimento inválido.');
        $motivo=trim($motivo);
        if($motivo===''||mb_strlen($motivo)>250||PoliticaSaldo::unidades($quantidade)<=0)throw new DomainException('Quantidade ou motivo inválido.');
        $quantidade=PoliticaSaldo::decimal(PoliticaSaldo::unidades($quantidade));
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
        return $id;
    }
    public static function transferir(PDO $central,int $u,int $org,int $empresa,int $produto,int $origem,int $destino,string $quantidade,string $motivo,?int $empresaDestino=null,?string $chave=null): array {
        $empresaDestino??=$empresa;
        $motivo=trim($motivo);
        if(($empresa===$empresaDestino&&$origem===$destino)||$motivo===''||mb_strlen($motivo)>250||PoliticaSaldo::unidades($quantidade)<=0)throw new DomainException('Transferência inválida.');
        $quantidade=PoliticaSaldo::decimal(PoliticaSaldo::unidades($quantidade));
        [$db,$empresas]=CadastrosBasicos::contexto($central,$u,$org,'estoque.movimentar');
        $autorizadas=array_map('intval',array_column($empresas,'id'));
        if(!in_array($empresa,$autorizadas,true)||!in_array($empresaDestino,$autorizadas,true))throw new DomainException('Empresa não autorizada.');
        $db->beginTransaction();
        try{
            $ordem=array_unique([$empresa,$empresaDestino]);sort($ordem,SORT_NUMERIC);
            foreach($ordem as $emp){
                $s=$db->prepare('SELECT id FROM empresas WHERE id=? AND ativa=1 FOR UPDATE');$s->execute([$emp]);
                if(!$s->fetchColumn())throw new DomainException('Empresa indisponível.');
            }
            self::reservarOperacao($db,$empresa,$u,$chave);
            foreach($ordem as $emp){
                $s=$db->prepare('SELECT p.id FROM estoque_produtos p JOIN estoque_produtos_empresas v ON v.produto_id=p.id WHERE v.empresa_id=? AND p.id=? AND p.ativo=1 AND p.movimenta_estoque=1 FOR UPDATE');
                $s->execute([$emp,$produto]);if(!$s->fetchColumn())throw new DomainException('Produto indisponível.');
            }
            $locais=[$origem,$destino];sort($locais,SORT_NUMERIC);$saldos=[];
            foreach($locais as $local){
                $emp=$local===$origem?$empresa:$empresaDestino;
                $s=$db->prepare('SELECT id FROM estoque_locais WHERE empresa_id=? AND id=? AND ativo=1 FOR UPDATE');$s->execute([$emp,$local]);
                if(!$s->fetchColumn())throw new DomainException('Local indisponível.');
                $db->prepare('INSERT INTO estoque_saldos(empresa_id,produto_id,local_id,quantidade) VALUES(?,?,?,0) ON DUPLICATE KEY UPDATE quantidade=quantidade')->execute([$emp,$produto,$local]);
                $s=$db->prepare('SELECT quantidade FROM estoque_saldos WHERE empresa_id=? AND produto_id=? AND local_id=? FOR UPDATE');$s->execute([$emp,$produto,$local]);
                $saldos[$local]=(string)$s->fetchColumn();
            }
            $permite=Configuracoes::permiteNegativo($db,$empresa);
            $novos=[$origem=>PoliticaSaldo::calcular($saldos[$origem],$quantidade,false,$permite),$destino=>PoliticaSaldo::calcular($saldos[$destino],$quantidade,true,Configuracoes::permiteNegativo($db,$empresaDestino))];
            $ids=[];
            foreach([$origem=>'TRANSFERENCIA_SAIDA',$destino=>'TRANSFERENCIA_ENTRADA'] as $local=>$tipo){
                $emp=$local===$origem?$empresa:$empresaDestino;
                $db->prepare('UPDATE estoque_saldos SET quantidade=? WHERE empresa_id=? AND produto_id=? AND local_id=?')->execute([$novos[$local],$emp,$produto,$local]);
                $db->prepare('INSERT INTO estoque_movimentos(empresa_id,produto_id,local_id,tipo,quantidade,usuario_id,motivo) VALUES(?,?,?,?,?,?,?)')->execute([$emp,$produto,$local,$tipo,$quantidade,$u,$motivo]);
                $ids[]=(int)$db->lastInsertId();
            }
            $db->prepare('INSERT INTO estoque_transferencias(saida_id,entrada_id) VALUES(?,?)')->execute($ids);
            $transferencia=(int)$db->lastInsertId();
            Permissoes::auditar($db,$u,'estoque.transferir',json_encode(['empresa'=>$empresa,'empresa_destino'=>$empresaDestino,'produto'=>$produto,'saida'=>$ids[0],'entrada'=>$ids[1],'origem'=>$origem,'destino'=>$destino,'anterior'=>$saldos,'novo'=>$novos],JSON_THROW_ON_ERROR));
            $db->commit();return ['transferencia'=>$transferencia,'saida'=>$ids[0],'entrada'=>$ids[1]];
        }catch(\Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    }
    public static function estornar(PDO $central,int $u,int $org,int $empresa,int $original,string $motivo,?string $chave=null): int {
        $motivo=trim($motivo);
        if($motivo===''||mb_strlen($motivo)>250)throw new DomainException('Motivo inválido.');
        [$db,$empresas]=CadastrosBasicos::contexto($central,$u,$org,'estoque.movimentar');
        if(!in_array($empresa,array_map('intval',array_column($empresas,'id')),true))throw new DomainException('Empresa não autorizada.');
        $db->beginTransaction();
        try{
            $s=$db->prepare('SELECT id FROM empresas WHERE id=? AND ativa=1 FOR UPDATE');$s->execute([$empresa]);
            if(!$s->fetchColumn())throw new DomainException('Empresa indisponível.');
            self::reservarOperacao($db,$empresa,$u,$chave);
            $q=$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='vendas_movimentos'");
            if((int)$q->fetchColumn()>0){
                $q=$db->prepare('SELECT 1 FROM vendas_movimentos WHERE empresa_id=? AND movimento_id=?');$q->execute([$empresa,$original]);
                if($q->fetchColumn())throw new DomainException('Movimento originado de venda: utilize o cancelamento comercial.');
            }
            $id=self::estornarNaTransacao($db,$u,$empresa,$original,$motivo);
            $db->commit();return $id;
        }catch(\Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    }
    // Uso interno: o chamador controla autorização e transação.
    public static function estornarNaTransacao(PDO $db,int $u,int $empresa,int $original,string $motivo):int {
        if(!$db->inTransaction())throw new \LogicException('Transação obrigatória.');
        $motivo=trim($motivo);
        if($motivo===''||mb_strlen($motivo)>250)throw new DomainException('Motivo inválido.');
            $s=$db->prepare('SELECT id FROM empresas WHERE id=? AND ativa=1 FOR UPDATE');$s->execute([$empresa]);
            if(!$s->fetchColumn())throw new DomainException('Empresa indisponível.');
            $s=$db->prepare('SELECT * FROM estoque_movimentos WHERE empresa_id=? AND id=? FOR UPDATE');$s->execute([$empresa,$original]);$m=$s->fetch(PDO::FETCH_ASSOC);
            if(!$m||!in_array($m['tipo'],['ENTRADA','SAIDA','AJUSTE_ENTRADA','AJUSTE_SAIDA'],true))throw new DomainException('Movimento não elegível para estorno individual.');
            $s=$db->prepare('SELECT original_id FROM estoque_estornos WHERE original_id=? OR compensacao_id=?');$s->execute([$original,$original]);
            if($s->fetchColumn())throw new DomainException('Movimento já estornado ou compensatório.');
            $chave=[$empresa,$m['produto_id'],$m['local_id']];
            $s=$db->prepare('SELECT quantidade FROM estoque_saldos WHERE empresa_id=? AND produto_id=? AND local_id=? FOR UPDATE');$s->execute($chave);$saldo=$s->fetchColumn();
            if($saldo===false)throw new DomainException('Saldo inexistente.');
            $entrada=in_array($m['tipo'],['SAIDA','AJUSTE_SAIDA'],true);
            $novo=PoliticaSaldo::calcular((string)$saldo,(string)$m['quantidade'],$entrada,Configuracoes::permiteNegativo($db,$empresa));
            $db->prepare('UPDATE estoque_saldos SET quantidade=? WHERE empresa_id=? AND produto_id=? AND local_id=?')->execute([$novo,...$chave]);
            $db->prepare('INSERT INTO estoque_movimentos(empresa_id,produto_id,local_id,tipo,quantidade,usuario_id,motivo) VALUES(?,?,?,?,?,?,?)')->execute([...$chave,$entrada?'AJUSTE_ENTRADA':'AJUSTE_SAIDA',$m['quantidade'],$u,$motivo]);
            $id=(int)$db->lastInsertId();
            $db->prepare('INSERT INTO estoque_estornos(original_id,compensacao_id) VALUES(?,?)')->execute([$original,$id]);
            Permissoes::auditar($db,$u,'estoque.estornar','original='.$original.' compensacao='.$id.' empresa='.$empresa.' saldo='.$saldo.'->'.$novo);
        return $id;
    }
    public static function estornarTransferencia(PDO $central,int $u,int $org,int $empresa,int $transferencia,string $motivo,?int $empresaDestino=null,?string $chave=null): array {
        $empresaDestino??=$empresa;
        $motivo=trim($motivo);
        if($motivo===''||mb_strlen($motivo)>250)throw new DomainException('Motivo inválido.');
        [$db,$empresas]=CadastrosBasicos::contexto($central,$u,$org,'estoque.movimentar');
        $autorizadas=array_map('intval',array_column($empresas,'id'));
        if(!in_array($empresa,$autorizadas,true)||!in_array($empresaDestino,$autorizadas,true))throw new DomainException('Empresa não autorizada.');
        $db->beginTransaction();
        try{
            $ordem=array_unique([$empresa,$empresaDestino]);sort($ordem,SORT_NUMERIC);
            foreach($ordem as $emp){
                $s=$db->prepare('SELECT id FROM empresas WHERE id=? AND ativa=1 FOR UPDATE');$s->execute([$emp]);
                if(!$s->fetchColumn())throw new DomainException('Empresa indisponível.');
            }
            self::reservarOperacao($db,$empresa,$u,$chave);
            $s=$db->prepare('SELECT t.saida_id,t.entrada_id FROM estoque_transferencias t JOIN estoque_movimentos a ON a.id=t.saida_id JOIN estoque_movimentos b ON b.id=t.entrada_id WHERE t.id=? AND a.empresa_id=? AND b.empresa_id=? FOR UPDATE');
            $s->execute([$transferencia,$empresa,$empresaDestino]);$t=$s->fetch(PDO::FETCH_ASSOC);
            if(!$t)throw new DomainException('Transferência inexistente.');
            $s=$db->prepare('SELECT * FROM estoque_movimentos WHERE id IN (?,?) ORDER BY id FOR UPDATE');$s->execute([$t['saida_id'],$t['entrada_id']]);$movs=$s->fetchAll(PDO::FETCH_ASSOC);
            $porId=array_column($movs,null,'id');$a=$porId[$t['saida_id']];$b=$porId[$t['entrada_id']];
            if($a['tipo']!=='TRANSFERENCIA_SAIDA'||$b['tipo']!=='TRANSFERENCIA_ENTRADA'||$a['produto_id']!==$b['produto_id']||$a['quantidade']!==$b['quantidade']||$a['local_id']===$b['local_id'])throw new DomainException('Transferência inconsistente.');
            $s=$db->prepare('SELECT original_id FROM estoque_estornos WHERE original_id IN (?,?) OR compensacao_id IN (?,?)');$s->execute([$a['id'],$b['id'],$a['id'],$b['id']]);
            if($s->fetchColumn())throw new DomainException('Transferência já estornada ou compensatória.');
            $ids=[];
            foreach([$b,$a] as $m){
                $entrada=$m['tipo']==='TRANSFERENCIA_SAIDA';
                $chave=[$m['empresa_id'],$m['produto_id'],$m['local_id']];
                $permite=Configuracoes::permiteNegativo($db,(int)$m['empresa_id']);
                $s=$db->prepare('SELECT quantidade FROM estoque_saldos WHERE empresa_id=? AND produto_id=? AND local_id=? FOR UPDATE');$s->execute($chave);$saldo=$s->fetchColumn();
                if($saldo===false)throw new DomainException('Saldo inexistente.');
                $novo=PoliticaSaldo::calcular((string)$saldo,(string)$m['quantidade'],$entrada,$permite);
                $db->prepare('UPDATE estoque_saldos SET quantidade=? WHERE empresa_id=? AND produto_id=? AND local_id=?')->execute([$novo,...$chave]);
                $db->prepare('INSERT INTO estoque_movimentos(empresa_id,produto_id,local_id,tipo,quantidade,usuario_id,motivo) VALUES(?,?,?,?,?,?,?)')->execute([...$chave,$entrada?'TRANSFERENCIA_ENTRADA':'TRANSFERENCIA_SAIDA',$m['quantidade'],$u,$motivo]);
                $id=(int)$db->lastInsertId();$ids[]=$id;
                $db->prepare('INSERT INTO estoque_estornos(original_id,compensacao_id) VALUES(?,?)')->execute([$m['id'],$id]);
            }
            $db->prepare('INSERT INTO estoque_transferencias(saida_id,entrada_id) VALUES(?,?)')->execute($ids);
            $reversao=(int)$db->lastInsertId();
            Permissoes::auditar($db,$u,'estoque.transferencia.estornar','empresa='.$empresa.' original='.$transferencia.' reversao='.$reversao);
            $db->commit();return ['transferencia'=>$reversao,'saida'=>$ids[0],'entrada'=>$ids[1]];
        }catch(\Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    }
    // Contagem pontual com saldo esperado: evita sobrescrever movimentações posteriores.
    public static function inventariar(PDO $central,int $u,int $org,int $empresa,int $produto,int $local,string $esperado,string $contado,string $motivo,?string $chave=null): ?int {
        return self::inventariarLote($central,$u,$org,$empresa,[['produto'=>$produto,'local'=>$local,'esperado'=>$esperado,'contado'=>$contado]],$motivo,$chave)[0];
    }
    public static function inventariarLote(PDO $central,int $u,int $org,int $empresa,array $itens,string $motivo,?string $chave=null): array {
        $motivo=trim($motivo);
        if(!array_is_list($itens)||count($itens)<1||count($itens)>200||$motivo===''||mb_strlen($motivo)>250)throw new DomainException('Lote ou motivo inválido.');
        $vistos=[];
        foreach($itens as $i){
            if(!is_array($i)||!is_int($i['produto']??null)||!is_int($i['local']??null)||$i['produto']<1||$i['local']<1||!is_string($i['esperado']??null)||!is_string($i['contado']??null))throw new DomainException('Item inválido.');
            PoliticaSaldo::unidades($i['esperado']);
            if(PoliticaSaldo::unidades($i['contado'])<0)throw new DomainException('Contagem negativa.');
            $k=$i['produto'].':'.$i['local'];
            if(isset($vistos[$k]))throw new DomainException('Item duplicado no inventário.');
            $vistos[$k]=true;
        }
        [$db,$empresas]=CadastrosBasicos::contexto($central,$u,$org,'estoque.movimentar');
        if(!in_array($empresa,array_map('intval',array_column($empresas,'id')),true))throw new DomainException('Empresa não autorizada.');
        $db->beginTransaction();
        try{
            $s=$db->prepare('SELECT id FROM empresas WHERE id=? AND ativa=1 FOR UPDATE');$s->execute([$empresa]);
            if(!$s->fetchColumn())throw new DomainException('Empresa indisponível.');
            self::reservarOperacao($db,$empresa,$u,$chave);
            $resultados=[];
            foreach($itens as $i){
                $produto=$i['produto'];$local=$i['local'];
                $e=PoliticaSaldo::unidades($i['esperado']);$c=PoliticaSaldo::unidades($i['contado']);
            $s=$db->prepare('SELECT p.id FROM estoque_produtos p JOIN estoque_produtos_empresas v ON v.produto_id=p.id WHERE v.empresa_id=? AND p.id=? AND p.ativo=1 AND p.movimenta_estoque=1 FOR UPDATE');$s->execute([$empresa,$produto]);
            if(!$s->fetchColumn())throw new DomainException('Produto indisponível.');
            $s=$db->prepare('SELECT id FROM estoque_locais WHERE empresa_id=? AND id=? AND ativo=1 FOR UPDATE');$s->execute([$empresa,$local]);
            if(!$s->fetchColumn())throw new DomainException('Local indisponível.');
            $chave=[$empresa,$produto,$local];
            $db->prepare('INSERT INTO estoque_saldos(empresa_id,produto_id,local_id,quantidade) VALUES(?,?,?,0) ON DUPLICATE KEY UPDATE quantidade=quantidade')->execute($chave);
            $s=$db->prepare('SELECT quantidade FROM estoque_saldos WHERE empresa_id=? AND produto_id=? AND local_id=? FOR UPDATE');$s->execute($chave);
            $saldo=(string)$s->fetchColumn();
            if(PoliticaSaldo::unidades($saldo)!==$e)throw new DomainException('Saldo alterado desde a contagem. Revise o inventário.');
            $id=null;
            if($c!==$e){
                $q=PoliticaSaldo::decimal(abs($c-$e));$novo=PoliticaSaldo::decimal($c);
                $db->prepare('UPDATE estoque_saldos SET quantidade=? WHERE empresa_id=? AND produto_id=? AND local_id=?')->execute([$novo,...$chave]);
                $db->prepare('INSERT INTO estoque_movimentos(empresa_id,produto_id,local_id,tipo,quantidade,usuario_id,motivo) VALUES(?,?,?,?,?,?,?)')->execute([...$chave,$c>$e?'AJUSTE_ENTRADA':'AJUSTE_SAIDA',$q,$u,$motivo]);
                $id=(int)$db->lastInsertId();
            }
            Permissoes::auditar($db,$u,'estoque.inventariar',json_encode(['empresa'=>$empresa,'produto'=>$produto,'local'=>$local,'esperado'=>$saldo,'contado'=>PoliticaSaldo::decimal($c),'movimento'=>$id,'motivo'=>$motivo],JSON_THROW_ON_ERROR));
            $resultados[]=$id;
            }
            $db->commit();return $resultados;
        }catch(\Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    }
    private static function reservarOperacao(PDO $db,int $empresa,int $u,?string $chave):void {
        if($chave===null)return;
        if(!preg_match('/^[a-f0-9]{64}$/D',$chave))throw new DomainException('Identificador inválido.');
        try{
            $db->prepare('INSERT INTO estoque_operacoes(empresa_id,chave,usuario_id) VALUES(?,?,?)')->execute([$empresa,$chave,$u]);
        }catch(\PDOException $e){
            if((int)($e->errorInfo[1]??0)===1062)throw new DomainException('Operação já registrada.');
            throw $e;
        }
    }
}
