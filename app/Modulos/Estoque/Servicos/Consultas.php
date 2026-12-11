<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Estoque\Servicos;
use PDO;
use DomainException;
use Fulcrum\Modulos\Financeiro\Servicos\CadastrosBasicos;
final class Consultas {
    private static function contexto(PDO $central,int $u,int $org,int $empresa): PDO {
        [$db,$empresas]=CadastrosBasicos::contexto($central,$u,$org,'estoque.consultar');
        if(!in_array($empresa,array_map('intval',array_column($empresas,'id')),true))throw new DomainException('Empresa não autorizada.');
        return $db;
    }
    public static function posicao(PDO $central,int $u,int $org,int $empresa,string $filtro='',int $apos=0): array {
        $db=self::contexto($central,$u,$org,$empresa);
        $condicoes=[''=>'1=1','negativo'=>'saldo<0','reposicao'=>'saldo<estoque_minimo','excesso'=>'estoque_maximo IS NOT NULL AND saldo>estoque_maximo','zerado'=>'saldo=0'];
        if(!isset($condicoes[$filtro])||$apos<0)throw new DomainException('Filtro inválido.');
        $sql='SELECT * FROM (SELECT p.id,p.nome,p.ativo,p.unidade_id,v.estoque_minimo,v.estoque_maximo,COALESCE((SELECT SUM(s.quantidade) FROM estoque_saldos s WHERE s.empresa_id=v.empresa_id AND s.produto_id=v.produto_id),0) AS saldo FROM estoque_produtos_empresas v JOIN estoque_produtos p ON p.id=v.produto_id WHERE v.empresa_id=? AND p.id>? AND p.movimenta_estoque=1) pos WHERE '.$condicoes[$filtro].' ORDER BY id LIMIT 200';
        $s=$db->prepare($sql);$s->execute([$empresa,$apos]);return $s->fetchAll(PDO::FETCH_ASSOC);
    }
    public static function locais(PDO $central,int $u,int $org,int $empresa,int $produto,int $apos=0): array {
        $db=self::contexto($central,$u,$org,$empresa);
        $s=$db->prepare('SELECT l.id,l.nome,l.ativo,COALESCE(s.quantidade,0) AS saldo FROM estoque_produtos_empresas v JOIN estoque_locais l ON l.empresa_id=v.empresa_id LEFT JOIN estoque_saldos s ON s.empresa_id=v.empresa_id AND s.produto_id=v.produto_id AND s.local_id=l.id WHERE v.empresa_id=? AND v.produto_id=? AND l.id>? ORDER BY l.id LIMIT 200');
        $s->execute([$empresa,$produto,$apos]);return $s->fetchAll(PDO::FETCH_ASSOC);
    }
    public static function historico(PDO $central,int $u,int $org,int $empresa,int $produto,int $antes=0): array {
        $db=self::contexto($central,$u,$org,$empresa);
        $s=$db->prepare('SELECT m.*,l.nome AS local_nome,e.compensacao_id,c.original_id,COALESCE(ts.id,te.id) AS transferencia_id FROM estoque_movimentos m JOIN estoque_locais l ON l.empresa_id=m.empresa_id AND l.id=m.local_id LEFT JOIN estoque_estornos e ON e.original_id=m.id LEFT JOIN estoque_estornos c ON c.compensacao_id=m.id LEFT JOIN estoque_transferencias ts ON ts.saida_id=m.id LEFT JOIN estoque_transferencias te ON te.entrada_id=m.id WHERE m.empresa_id=? AND m.produto_id=? '.($antes>0?'AND m.id<? ':'').'ORDER BY m.id DESC LIMIT 200');
        $s->execute($antes>0?[$empresa,$produto,$antes]:[$empresa,$produto]);return $s->fetchAll(PDO::FETCH_ASSOC);
    }
}
