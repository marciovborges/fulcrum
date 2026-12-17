<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Administracao\Servicos;
use PDO;
use Fulcrum\Nucleo\Permissoes;
use Fulcrum\Nucleo\ContextoEmpresa;
final class Consultas {
    public static function listar(PDO $central,int $usuario,int $org): array {
        $listas=[];
        if(Permissoes::plataforma($central,$usuario)){
            $listas['Usuários']=$central->query('SELECT id,nome,email,ativo,administrador_plataforma FROM usuarios ORDER BY nome,id LIMIT 200')->fetchAll(PDO::FETCH_ASSOC);
            $listas['Organizações']=$central->query('SELECT id,nome,identificador,ativa FROM organizacoes ORDER BY nome,id LIMIT 200')->fetchAll(PDO::FETCH_ASSOC);
            $listas['Vínculos de organizações']=$central->query('SELECT usuario_id,organizacao_id,ativo,administrador FROM usuarios_organizacoes ORDER BY usuario_id,organizacao_id LIMIT 200')->fetchAll(PDO::FETCH_ASSOC);
        }
        if(Permissoes::organizacao($central,$usuario,$org)){
            $db=ContextoEmpresa::banco($central,$usuario,$org);
            $listas['Empresas']=$db->query('SELECT id,nome,razao_social,cnpj,ativa FROM empresas ORDER BY nome,id LIMIT 200')->fetchAll(PDO::FETCH_ASSOC);
            $listas['Perfis']=$db->query('SELECT id,nome FROM perfis ORDER BY nome,id LIMIT 200')->fetchAll(PDO::FETCH_ASSOC);
            $listas['Permissões']=$db->query('SELECT perfil_id,permissao FROM perfis_permissoes ORDER BY perfil_id,permissao LIMIT 200')->fetchAll(PDO::FETCH_ASSOC);
            $listas['Vínculos de empresas']=$db->query('SELECT usuario_id,empresa_id,ativo FROM usuarios_empresas ORDER BY usuario_id,empresa_id LIMIT 200')->fetchAll(PDO::FETCH_ASSOC);
            $listas['Vínculos de perfis']=$db->query('SELECT usuario_id,empresa_id,perfil_id FROM usuarios_empresas_perfis ORDER BY usuario_id,empresa_id,perfil_id LIMIT 200')->fetchAll(PDO::FETCH_ASSOC);
        }
        return $listas;
    }
}
