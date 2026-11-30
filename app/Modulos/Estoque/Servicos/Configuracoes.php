<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Estoque\Servicos;
use PDO;
use DomainException;
use Fulcrum\Nucleo\Permissoes;
use Fulcrum\Modulos\Financeiro\Servicos\CadastrosBasicos;
final class Configuracoes {
    public static function permiteNegativo(PDO $db,int $empresa): bool {
        $s=$db->prepare('SELECT permite_negativo FROM estoque_configuracoes WHERE empresa_id=?');
        $s->execute([$empresa]);
        return (int)$s->fetchColumn()===1;
    }
    public static function salvar(PDO $central,int $usuario,int $org,int $empresa,bool $permitir): void {
        [$db,$empresas]=CadastrosBasicos::contexto($central,$usuario,$org,'estoque.configurar');
        if(!in_array($empresa,array_map('intval',array_column($empresas,'id')),true))throw new DomainException('Empresa não autorizada.');
        $db->beginTransaction();
        try {
            $s=$db->prepare('SELECT id FROM empresas WHERE id=? AND ativa=1 FOR UPDATE');
            $s->execute([$empresa]);
            if(!$s->fetchColumn())throw new DomainException('Empresa indisponível.');
            $anterior=self::permiteNegativo($db,$empresa);
            $db->prepare('INSERT INTO estoque_configuracoes(empresa_id,permite_negativo) VALUES(?,?) ON DUPLICATE KEY UPDATE permite_negativo=VALUES(permite_negativo)')->execute([$empresa,(int)$permitir]);
            Permissoes::auditar($db,$usuario,'estoque.configurar','empresa='.$empresa.' permite_negativo='.(int)$anterior.'->'.(int)$permitir);
            $db->commit();
        }catch(\Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    }
}
