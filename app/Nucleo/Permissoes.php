<?php
declare(strict_types=1);
namespace Fulcrum\Nucleo;
use PDO;
final class Permissoes {
    public static function plataforma(PDO $db,int $usuario): bool {
        $s=$db->prepare('SELECT 1 FROM usuarios WHERE id=? AND ativo=1 AND administrador_plataforma=1');$s->execute([$usuario]);return (bool)$s->fetchColumn();
    }
    public static function organizacao(PDO $db,int $usuario,int $org): bool {
        $s=$db->prepare("SELECT 1 FROM usuarios_organizacoes v JOIN usuarios u ON u.id=v.usuario_id JOIN organizacoes o ON o.id=v.organizacao_id WHERE v.usuario_id=? AND v.organizacao_id=? AND v.ativo=1 AND v.administrador=1 AND u.ativo=1 AND o.ativa=1 AND ".PoliticaAssinaturas::condicao()."");$s->execute([$usuario,$org]);return (bool)$s->fetchColumn();
    }
    public static function empresa(PDO $central,int $usuario,int $org,int $empresa,string $permissao): bool {
        $db=ContextoEmpresa::banco($central,$usuario,$org);
        // Master tem acesso operacional apenas a empresas com vínculo ativo.
        if(self::organizacao($central,$usuario,$org)){
            $s=$db->prepare('SELECT 1 FROM usuarios_empresas v JOIN empresas e ON e.id=v.empresa_id WHERE v.usuario_id=? AND v.empresa_id=? AND v.ativo=1 AND e.ativa=1');
            $s->execute([$usuario,$empresa]);return (bool)$s->fetchColumn();
        }
        // Ativação explícita após migração e homologação; instalações antigas preservam perfis.
        if(Ambiente::obter('PERMISSOES_INDIVIDUAIS_HABILITADAS','false')==='true'){
            $s=$db->prepare('SELECT x.permitir FROM usuarios_empresas_permissoes x JOIN usuarios_empresas v ON v.usuario_id=x.usuario_id AND v.empresa_id=x.empresa_id JOIN empresas e ON e.id=v.empresa_id WHERE x.usuario_id=? AND x.empresa_id=? AND x.permissao=? AND v.ativo=1 AND e.ativa=1');
            $s->execute([$usuario,$empresa,$permissao]);$individual=$s->fetchColumn();
            if($individual!==false)return (int)$individual===1;
        }
        $s=$db->prepare('SELECT 1 FROM usuarios_empresas_perfis p JOIN usuarios_empresas v ON v.usuario_id=p.usuario_id AND v.empresa_id=p.empresa_id JOIN empresas e ON e.id=v.empresa_id JOIN perfis_permissoes pp ON pp.perfil_id=p.perfil_id WHERE p.usuario_id=? AND p.empresa_id=? AND pp.permissao=? AND v.ativo=1 AND e.ativa=1');
        $s->execute([$usuario,$empresa,$permissao]);return (bool)$s->fetchColumn();
    }
    public static function auditar(PDO $db,int $usuario,string $acao,string $detalhes): void {
        $s=$db->prepare('INSERT INTO auditoria(usuario_id,acao,detalhes) VALUES(?,?,?)');$s->execute([$usuario,$acao,$detalhes]);
    }
}
