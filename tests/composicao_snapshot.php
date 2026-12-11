<?php
declare(strict_types=1);
require dirname(__DIR__).'/vendor/autoload.php';
use Fulcrum\Modulos\Comercial\Servicos\RevisaoComposicao as R;
$item=[1,'Serviço','Descrição','1.0000','100.00','0.00','100.00'];
$campos=['servico_id','nome','descricao','quantidade','preco','desconto','total'];
$esperado=array_combine($campos,$item);
foreach([$item,$esperado,$esperado+['id'=>9,'empresa_id'=>2]] as $entrada){
 $s=R::normalizarSnapshot(['itens'=>[$entrada],'total'=>'100.00']);
 if($s['itens']!==[$esperado]||$s['total']!=='100.00')throw new RuntimeException('Snapshot inconsistente.');
}
if(R::normalizarSnapshot(['itens'=>[]])['itens']!==[])throw new RuntimeException('Composição vazia.');
foreach([[1],['nome'=>'Serviço']] as $invalido){
 try{R::normalizarSnapshot(['itens'=>[$invalido]]);}catch(DomainException $e){continue;}
 throw new RuntimeException('Snapshot inválido aceito.');
}
echo "Snapshots contratuais: 6 casos OK\n";
