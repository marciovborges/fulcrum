<?php
declare(strict_types=1);
namespace Fulcrum\Modulos\Financeiro\Visoes;

use Fulcrum\Modulos\Financeiro\Servicos\PessoasFinanceiras;

final class SeletorPessoa {
    private static function e(mixed $v):string{return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
    public static function rotulo(string $natureza):string{return $natureza==='RECEITA'?'Pagador':'Beneficiário';}

    public static function renderizar(string $natureza,array $pessoas,?int $selecionada=null):string {
        $h='<fieldset data-seletor-pessoa><legend>'.self::rotulo($natureza).'</legend><div data-filtros-pessoa hidden><label>Pesquisar pessoa<input type="search" data-busca-pessoa placeholder="Nome, apelido ou CPF/CNPJ" maxlength="180"></label><label>Classificação (opcional)<select data-classificacao-pessoa><option value="">Todas</option>';
        foreach(PessoasFinanceiras::CLASSIFICACOES as $chave=>$rotulo)$h.='<option value="'.$chave.'">'.self::e($rotulo).'</option>';
        $h.='<option value="sem_classificacao">Sem classificação</option></select></label></div><label>'.self::rotulo($natureza).'<select name="pessoa_id" required><option value="">Selecione</option>';
        $encontrada=false;
        foreach($pessoas as $p){
            $papeis=[];
            foreach(PessoasFinanceiras::CLASSIFICACOES as $chave=>$rotulo)if(!empty($p[$chave]))$papeis[]=$chave;
            $nome=trim((string)$p['nome']);
            $complementos=array_values(array_unique(array_filter(array_map('trim',[(string)($p['nome_fantasia']??''),(string)($p['apelido']??'')]),static fn($v)=>$v!==''&&$v!==$nome)));
            $descricao=$nome.($complementos?' ('.implode(' — ',$complementos).')':'');
            $doc=(string)($p['documento']??'');
            $atual=(int)$p['id']===$selecionada;$encontrada=$encontrada||$atual;
            $h.='<option value="'.(int)$p['id'].'" data-papeis="'.self::e(implode(' ',$papeis)).'" data-documento="'.self::e($doc).'"'.($atual?' selected':'').'>'.self::e($descricao.($doc!==''?' — '.$doc:'')).'</option>';
        }
        $h.='</select></label><small data-resultado-pessoa aria-live="polite"></small>';
        if($selecionada!==null&&!$encontrada)$h.='<p>O cadastro de pessoa do título está inativo ou indisponível. Selecione uma pessoa ativa para salvar.</p>';
        return $h.'</fieldset>';
    }
}
