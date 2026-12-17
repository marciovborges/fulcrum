<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Administracao\Servicos;
use PDO;
use DomainException;
use Fulcrum\Nucleo\{Ambiente,BancoDados,Permissoes};
final class Provisionamento {
 public static function verificar(PDO $central,int $usuario,int $org):array {
  if(!Permissoes::plataforma($central,$usuario))throw new DomainException('Acesso negado.');
  $q=$central->prepare('SELECT id FROM organizacoes WHERE id=?');$q->execute([$org]);if(!$q->fetchColumn())throw new DomainException('Organização inexistente.');
  $prefixo='DB_ORG_'.$org.'_';
  $tabelas=['empresas','usuarios_empresas','contas_financeiras','perfis','perfis_permissoes','usuarios_empresas_perfis','auditoria','pessoas','categorias_financeiras','centros_custo','titulos_financeiros','parcelas_financeiras','baixas_financeiras','saldos_iniciais','transferencias_financeiras','extratos_importados','conciliacoes_bancarias','identidade_organizacao'];
  try{
   $nome=Ambiente::obter($prefixo.'NOME');if(!$nome||$nome===Ambiente::obter('DB_CENTRAL_NOME'))throw new DomainException('Banco operacional inválido.');
   $db=BancoDados::conectar(Ambiente::obter($prefixo.'HOST'),(int)Ambiente::obter($prefixo.'PORTA','3306'),$nome,Ambiente::obter($prefixo.'USUARIO'),Ambiente::obter($prefixo.'SENHA'));
   try{\Fulcrum\Nucleo\IdentidadeBanco::validar($db,$org);}
   catch(DomainException $e){return ['conexao'=>false,'faltantes'=>$tabelas,'diagnostico'=>'IDENTIDADE_INVALIDA'];}
   $q=$db->query('SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_TYPE=\'BASE TABLE\'');
   $faltantes=array_values(array_diff($tabelas,$q->fetchAll(PDO::FETCH_COLUMN)));
   return ['conexao'=>true,'faltantes'=>$faltantes,'diagnostico'=>$faltantes?'ESTRUTURA_INCOMPLETA':'ESTRUTURA_BASE_OK'];
  }catch(\Throwable $e){return ['conexao'=>false,'faltantes'=>$tabelas,'diagnostico'=>'CONEXAO_INDISPONIVEL'];}
 }
}
