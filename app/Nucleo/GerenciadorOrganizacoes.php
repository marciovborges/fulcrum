<?php
declare(strict_types=1);
namespace Fulcrum\Nucleo;
use PDO;
use RuntimeException;
final class GerenciadorOrganizacoes {
    public static function listar(PDO $banco, int $usuario): array {
        $stmt=$banco->prepare('SELECT o.id, o.nome FROM organizacoes o JOIN usuarios_organizacoes uo ON uo.organizacao_id=o.id WHERE uo.usuario_id=:usuario AND uo.ativo=1 AND o.ativa=1 ORDER BY o.nome');
        $stmt->execute(['usuario'=>$usuario]);
        return $stmt->fetchAll();
    }
    public static function selecionar(PDO $banco, int $usuario, int $organizacao): void {
        $ids=array_map('intval',array_column(self::listar($banco,$usuario),'id'));
        if (!in_array($organizacao,$ids,true)) throw new RuntimeException('Organização não autorizada.');
        $_SESSION['organizacao_id']=$organizacao;
    }
}
