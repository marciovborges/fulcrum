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

$baseIndicadores=['estoque_minimo'=>'0','estoque_maximo'=>null,'custo_aquisicao'=>'80','despesas_acessorias'=>'10','outras_despesas'=>'10','preco_varejo'=>'150','comissao'=>'5'];
$i=\Fulcrum\Modulos\Estoque\Servicos\ValoresComerciais::indicadores($baseIndicadores);
if($i!==['custo_final'=>'100.000000','markup_fator'=>'1.5000','markup_percentual'=>'50.0000','margem_bruta_percentual'=>'33.3333','margem_apos_comissao_percentual'=>'28.3333'])throw new RuntimeException('Indicadores comerciais incorretos');
$i=\Fulcrum\Modulos\Estoque\Servicos\ValoresComerciais::indicadores(array_replace($baseIndicadores,['preco_varejo'=>'0']));
if($i['margem_bruta_percentual']!==null||$i['markup_percentual']!=='-100.0000')throw new RuntimeException('Preço zero incorreto');
$i=\Fulcrum\Modulos\Estoque\Servicos\ValoresComerciais::indicadores(array_replace($baseIndicadores,['custo_aquisicao'=>'0','despesas_acessorias'=>'0','outras_despesas'=>'0']));
if($i['markup_fator']!==null||$i['margem_bruta_percentual']!=='100.0000')throw new RuntimeException('Custo zero incorreto');

 // Transferências conservam a quantidade total, inclusive com frações.
 foreach([['10.0000','2.0000','3.2500','6.7500','5.2500'],['0.0001','0.0000','0.0001','0.0000','0.0001']] as [$origem,$destino,$q,$so,$sd]){
  $a=P::calcular($origem,$q,false,false);
  $b=P::calcular($destino,$q,true,false);
  if($a!==$so||$b!==$sd||P::unidades($a)+P::unidades($b)!==P::unidades($origem)+P::unidades($destino))throw new RuntimeException('Transferência não conserva saldo.');
  if(P::calcular($a,$q,true,false)!==$origem||P::calcular($b,$q,false,false)!==$destino)throw new RuntimeException('Compensação incorreta.');
 }
 echo "Conservacao e compensacao de saldos OK\n";
