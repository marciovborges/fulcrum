<?php
declare(strict_types=1);
namespace Fulcrum\Nucleo;
use PDO;
use DomainException;
final class ContextoEmpresa {
    public static function banco(PDO $central, int $usuario, int $organizacao): PDO {
        $ids=array_map('intval',array_column(GerenciadorOrganizacoes::listar($central,$usuario),'id'));
        if (!in_array($organizacao,$ids,true)) throw new DomainException('Organização não autorizada.');
        $prefixo='DB_ORG_'.$organizacao.'_';
        $nome=Ambiente::obter($prefixo.'NOME');
        if (!$nome || $nome===Ambiente::obter('DB_CENTRAL_NOME')) throw new DomainException('Banco operacional inválido.');
        $db=BancoDados::conectar(Ambiente::obter($prefixo.'HOST'),(int)Ambiente::obter($prefixo.'PORTA','3306'),$nome,Ambiente::obter($prefixo.'USUARIO'),Ambiente::obter($prefixo.'SENHA'));
        IdentidadeBanco::validar($db,$organizacao);
        return $db;
    }
    public static function listar(PDO $banco,int $usuario): array {
        $s=$banco->prepare('SELECT e.id,e.nome FROM empresas e JOIN usuarios_empresas ue ON ue.empresa_id=e.id WHERE ue.usuario_id=? AND ue.ativo=1 AND e.ativa=1 ORDER BY e.nome');
        $s->execute([$usuario]);
        return $s->fetchAll();
    }
    public static function validar(array $solicitadas,array $autorizadas): array {
        $ids=[];
        foreach($solicitadas as $id){
            if ((!is_int($id) && !is_string($id)) || !preg_match('/^[1-9][0-9]*$/D',(string)$id) || (string)(int)$id !== (string)$id) throw new DomainException('Empresa inválida.');
            $ids[]=(int)$id;
        }
        $ids=array_values(array_unique($ids));
        if (!$ids || array_diff($ids,$autorizadas)) throw new DomainException('Seleção de empresas não autorizada.');
        return $ids;
    }
    public static function selecionar(PDO $banco,int $usuario,array $ids): void {
        $_SESSION['empresas_ids']=self::validar($ids,array_map('intval',array_column(self::listar($banco,$usuario),'id')));
    }
    public static function atuais(PDO $banco,int $usuario): array {
        $autorizadas=array_map('intval',array_column(self::listar($banco,$usuario),'id'));
        $selecionadas=$_SESSION['empresas_ids']??[];
        if (!is_array($selecionadas)) $selecionadas=[];
        $atuais=array_values(array_intersect(array_filter($selecionadas,static fn($id)=>is_int($id)&&$id>0), $autorizadas));
        $_SESSION['empresas_ids']=$atuais;
        return $atuais;
    }
}
