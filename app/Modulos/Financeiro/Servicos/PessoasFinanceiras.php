<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Financeiro\Servicos;

use PDO;
use DomainException;

final class PessoasFinanceiras {
    public const CLASSIFICACOES=['cliente'=>'Cliente','fornecedor'=>'Fornecedor','funcionario'=>'Funcionário','socio'=>'Sócio'];

    // O contexto de empresa e as permissões são validados pelos chamadores.
    public static function listar(PDO $db,int $empresa):array {
        $s=$db->prepare('SELECT id,nome,nome_fantasia,apelido,documento,cliente,fornecedor,funcionario,socio FROM pessoas WHERE empresa_id=? AND ativa=1 ORDER BY nome,id');
        $s->execute([$empresa]);
        return $s->fetchAll(PDO::FETCH_ASSOC);
    }

    // Nas origens comerciais, o cliente continua obrigatório.
    public static function validar(PDO $db,int $empresa,int $pessoa,bool $exigirCliente=false):void {
        if(!$db->inTransaction())throw new \LogicException('Transação obrigatória.');
        $sql='SELECT id FROM pessoas WHERE empresa_id=? AND id=? AND ativa=1'.($exigirCliente?' AND cliente=1':'').' FOR UPDATE';
        $s=$db->prepare($sql);$s->execute([$empresa,$pessoa]);
        if(!$s->fetchColumn())throw new DomainException($exigirCliente?'Cliente inválido.':'Pessoa inválida ou inativa nesta empresa.');
    }
}
