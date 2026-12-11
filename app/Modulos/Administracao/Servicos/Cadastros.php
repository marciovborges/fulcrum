<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Administracao\Servicos;
use PDO;
use DomainException;
use Throwable;
use Fulcrum\Nucleo\Permissoes;
final class Cadastros {
    public static function operacaoDisponivel(string $acao):bool {
        return \Fulcrum\Nucleo\Ambiente::obter('PROVENTUS_HABILITADO','false')!=='true'
            || !in_array($acao,['organizacao','editar_organizacao','empresa','editar_empresa','estado_empresa','usuario','editar_usuario','vinculo_organizacao','vinculo_empresa','vinculo_perfil','perfil','editar_perfil','permissao'],true);
    }
    public static function executar(PDO $central,int $usuario,int $org,string $acao,array $dados): void {
        if(!self::operacaoDisponivel($acao))throw new DomainException('Operação transferida ao Proventus ou ao cadastro de usuários.');
        $plataforma=in_array($acao,['organizacao','usuario','vinculo_organizacao','editar_usuario','editar_organizacao'],true);
        if($plataforma ? !Permissoes::plataforma($central,$usuario) : !Permissoes::organizacao($central,$usuario,$org)) throw new DomainException('Acesso negado.');
        $db=$plataforma?$central:\Fulcrum\Nucleo\ContextoEmpresa::banco($central,$usuario,$org);
        $texto=static function(string $campo,int $limite=180)use($dados):string{
            $v=$dados[$campo]??null;if(!is_string($v)||trim($v)===''||mb_strlen(trim($v))>$limite)throw new DomainException('Campo inválido: '.$campo);return trim($v);
        };
        $id=static function(string $campo)use($dados):int{
            $v=filter_var($dados[$campo]??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);if($v===false)throw new DomainException('Identificador inválido.');return $v;
        };
        $bloqueioExterno=false;
        try{
            if(in_array($acao,['empresa','estado_empresa'],true)){
                $central->beginTransaction();$bloqueioExterno=true;Limites::bloquear($central,$org);
            }
            $db->beginTransaction();
            switch($acao){
                case 'editar_usuario':
                    $alvo=$id('id');$email=mb_strtolower($texto('email',190));
                    if(!filter_var($email,FILTER_VALIDATE_EMAIL))throw new DomainException('E-mail inválido.');
                    $sql='UPDATE usuarios SET nome=?,email=? WHERE id=?';$args=[$texto('nome'),$email,$alvo];break;
                case 'editar_organizacao':
                    $sql='UPDATE organizacoes SET nome=? WHERE id=?';$args=[$texto('nome'),$id('id')];break;
                case 'editar_empresa':
                    $sql='UPDATE empresas SET nome=? WHERE id=?';$args=[$texto('nome'),$id('id')];break;
                case 'editar_perfil':
                    $sql='UPDATE perfis SET nome=? WHERE id=?';$args=[$texto('nome',100),$id('id')];break;
                case 'estado_empresa':
                    if(($dados['ativo']??'')==='1'){
                        $q=$db->prepare('SELECT ativa FROM empresas WHERE id=? FOR UPDATE');$q->execute([$id('id')]);$estado=$q->fetchColumn();
                        if($estado===false)throw new DomainException('Empresa inexistente.');
                        if((int)$estado===0)Limites::verificar($central,$db,$org,'empresa');
                    }
                    $sql='UPDATE empresas SET ativa=? WHERE id=?';$args=[($dados['ativo']??'')==='1'?1:0,$id('id')];break;
                case 'organizacao':
                    $slug=$texto('identificador',100);if(!preg_match('/^[a-z0-9-]+$/D',$slug))throw new DomainException('Identificador inválido.');
                    $sql='INSERT INTO organizacoes(nome,identificador) VALUES(?,?)';$args=[$texto('nome'),$slug];break;
                case 'usuario':
                    $email=mb_strtolower($texto('email',190));$senha=$dados['senha']??null;
                    if(!filter_var($email,FILTER_VALIDATE_EMAIL)||!is_string($senha)||strlen($senha)<12||strlen($senha)>72)throw new DomainException('E-mail ou senha inválidos.');
                    $sql='INSERT INTO usuarios(nome,email,senha_hash) VALUES(?,?,?)';$args=[$texto('nome'),$email,password_hash($senha,PASSWORD_DEFAULT)];break;
                case 'vinculo_organizacao':
                    Limites::bloquear($central,$id('organizacao_id'));Limites::verificar($central,$db,$id('organizacao_id'),'usuario');
                    $sql='INSERT INTO usuarios_organizacoes(usuario_id,organizacao_id,administrador) VALUES(?,?,?)';$args=[$id('usuario_id'),$id('organizacao_id'),($dados['administrador']??'')==='1'?1:0];break;
                case 'empresa':
                    Limites::verificar($central,$db,$org,'empresa');
                    $sql='INSERT INTO empresas(nome) VALUES(?)';$args=[$texto('nome')];break;
                case 'perfil':
                    $sql='INSERT INTO perfis(nome) VALUES(?)';$args=[$texto('nome',100)];break;
                case 'permissao':
                    $p=$texto('permissao',100);if(!preg_match('/^[a-z_]+\.[a-z_]+$/D',$p))throw new DomainException('Permissão inválida.');
                    $sql='INSERT INTO perfis_permissoes(perfil_id,permissao) VALUES(?,?)';$args=[$id('perfil_id'),$p];break;
                case 'vinculo_empresa':
                case 'vinculo_perfil':
                    $alvo=$id('usuario_id');$s=$central->prepare('SELECT 1 FROM usuarios_organizacoes v JOIN usuarios u ON u.id=v.usuario_id WHERE v.usuario_id=? AND v.organizacao_id=? AND v.ativo=1 AND u.ativo=1');$s->execute([$alvo,$org]);if(!$s->fetchColumn())throw new DomainException('Usuário não pertence à organização.');
                    $sql=$acao==='vinculo_empresa'?'INSERT INTO usuarios_empresas(usuario_id,empresa_id) VALUES(?,?)':'INSERT INTO usuarios_empresas_perfis(usuario_id,empresa_id,perfil_id) VALUES(?,?,?)';$args=[$alvo,$id('empresa_id')];if($acao==='vinculo_perfil')$args[]=$id('perfil_id');break;
                default:throw new DomainException('Operação inválida.');
            }
            $db->prepare($sql)->execute($args);
            Permissoes::auditar($db,$usuario,$acao,'Cadastro administrativo realizado');
            $db->commit();if($bloqueioExterno)$central->commit();
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();if($bloqueioExterno&&$central->inTransaction())$central->rollBack();throw $e;}
    }
}
