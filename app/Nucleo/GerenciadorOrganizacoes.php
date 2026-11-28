<?php
declare(strict_types=1);
namespace Fulcrum\Nucleo;
use PDO;
use RuntimeException;
final class GerenciadorOrganizacoes {
    public static function listar(PDO $banco, int $usuario): array {
        $stmt=$banco->prepare("SELECT o.id, COALESCE(NULLIF(o.nome_exibicao,''),o.nome) AS nome FROM organizacoes o JOIN usuarios_organizacoes uo ON uo.organizacao_id=o.id JOIN usuarios u ON u.id=uo.usuario_id AND u.ativo=1 WHERE uo.usuario_id=:usuario AND uo.ativo=1 AND o.ativa=1 AND (NOT EXISTS (SELECT 1 FROM assinaturas ax WHERE ax.organizacao_id=o.id) OR EXISTS (SELECT 1 FROM assinaturas av WHERE av.organizacao_id=o.id AND av.estado='ATIVA' AND av.inicio<=CURRENT_DATE AND (av.fim IS NULL OR av.fim>=CURRENT_DATE))) ORDER BY o.nome");
        $stmt->execute(['usuario'=>$usuario]);
        return $stmt->fetchAll();
    }
    public static function selecionar(PDO $banco, int $usuario, int $organizacao): void {
        $ids=array_map('intval',array_column(self::listar($banco,$usuario),'id'));
        if (!in_array($organizacao,$ids,true)) throw new RuntimeException('Organização não autorizada.');
        $_SESSION['organizacao_id']=$organizacao;
        unset($_SESSION['empresas_ids']);
    }
}
