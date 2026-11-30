<?php
declare(strict_types=1);
require __DIR__.'/../vendor/autoload.php';
use Fulcrum\Modulos\Estoque\Servicos\PoliticaSaldo as P;
foreach([['5','8',false,true,'-3.0000'],['5','5',false,false,'0.0000'],['-3','1',true,false,'-2.0000'],['0.1000','0.0001',false,false,'0.0999']] as [$s,$q,$e,$p,$esperado]){
 if(P::calcular($s,$q,$e,$p)!==$esperado)throw new RuntimeException('Saldo incorreto.');
}
foreach([['5','8',false,false],['-3','1',false,false],['0','0',true,true],['0','-1',true,true],['0','1.00001',true,true],['99999999999999.9999','0.0001',true,true]] as $args){
 try{P::calcular(...$args);throw new RuntimeException('Operação inválida aceita.');}catch(DomainException $e){}
}
echo "Politica de estoque OK\n";

use Fulcrum\Modulos\Estoque\Servicos\ValoresComerciais as V;
$dados=['estoque_minimo'=>'1.2','estoque_maximo'=>'10','custo_aquisicao'=>'10.123456','despesas_acessorias'=>'0.000001','outras_despesas'=>'2','preco_varejo'=>'20.50','comissao'=>'100'];
if(V::custoFinal($dados)!=='12.123457')throw new RuntimeException('Custo incorreto.');
if(V::validar($dados)['estoque_minimo']!=='1.2000')throw new RuntimeException('Escala incorreta.');
foreach(['estoque_maximo'=>'1','comissao'=>'100.0001','preco_varejo'=>'1.001','custo_aquisicao'=>'-1','outras_despesas'=>'1e3'] as $campo=>$valor){
 try{V::validar(array_replace($dados,[$campo=>$valor]));throw new RuntimeException('Valor inválido aceito.');}catch(DomainException $e){}
}
echo "Valores comerciais OK\n";

use Fulcrum\Modulos\Estoque\Servicos\Produtos as Produto;
if(Produto::detalhes(['ncm'=>'01234567','peso_bruto'=>'1.25','ativo'=>'0'])!==['ativo'=>0,'peso_bruto'=>'1.2500','ncm'=>'01234567'])throw new RuntimeException('Detalhes incorretos.');
foreach([['ncm'=>'123'],['cest'=>'12345678'],['peso_bruto'=>'-1'],['ativo'=>'sim'],['altura'=>'1.00001']] as $d){try{Produto::detalhes($d);throw new RuntimeException('Detalhe inválido aceito.');}catch(DomainException $e){}}
