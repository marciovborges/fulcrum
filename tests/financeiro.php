<?php
declare(strict_types=1);
require dirname(__DIR__).'/bootstrap/iniciar.php';
use Fulcrum\Modulos\Financeiro\Servicos\Titulos;
foreach(['0.01'=>1,'12.34'=>1234,'100'=>10000] as $v=>$c){
 if(Titulos::centavos((string)$v)!==$c)throw new RuntimeException('Conversão monetária incorreta');
}
foreach(['-1','1.001','1e3','1,25'] as $v){
 try{Titulos::centavos($v);}catch(DomainException $e){continue;}
 throw new RuntimeException('Valor inválido aceito');
}
echo "OK: conversão monetária\n";

use Fulcrum\Modulos\Financeiro\Servicos\FechamentoContabil;
foreach (['=1+1','+SUM(A1)','-2+3','@SUM(A1)'," \t=1","\r+1"] as $entrada) {
 if (FechamentoContabil::csvCampo($entrada)!=="'".$entrada) throw new RuntimeException('Fórmula CSV não neutralizada');
}
foreach (['Fornecedor Ltda','Nota fiscal 123','123,45','Descrição com acentuação',''] as $entrada) {
 if (FechamentoContabil::csvCampo($entrada)!==$entrada) throw new RuntimeException('Campo CSV legítimo alterado');
}
// Competências inválidas devem ser rejeitadas antes de qualquer acesso ao banco.
$pdoSemConexao=(new ReflectionClass(PDO::class))->newInstanceWithoutConstructor();
foreach(['2026-00','2026-13','2026-1','26-01','0999-12','9999-01','2026-01-01',''] as $competenciaInvalida){
    $rejeitada=false;
    try { \Fulcrum\Modulos\Financeiro\Servicos\FechamentoContabil::consultar($pdoSemConexao,1,1,1,$competenciaInvalida); }
    catch (DomainException $e) { $rejeitada=true; }
    if(!$rejeitada)throw new RuntimeException('Competência inválida aceita: '.$competenciaInvalida);
}
echo "OK: proteção CSV do fechamento contábil\n";

$relatorio=\Fulcrum\Modulos\Financeiro\Visoes\Relatorios::renderizar(['empresas'=>[['id'=>1,'nome'=>'A'],['id'=>2,'nome'=>'B']],'linhas'=>[['empresa_id'=>1,'empresa'=>'A','natureza'=>'RECEITA','categoria'=>'Teste','valor'=>'9999999999999999.91'],['empresa_id'=>2,'empresa'=>'B','natureza'=>'RECEITA','categoria'=>'Teste','valor'=>'0.08'],['empresa_id'=>2,'empresa'=>'B','natureza'=>'DESPESA','categoria'=>'Teste','valor'=>'0.09']]],'2026-01-01','2026-01-31');
foreach(['R$ 9.999.999.999.999.999,99','R$ 9.999.999.999.999.999,90','-R$ 0,01'] as $esperado)if(!str_contains($relatorio,$esperado))throw new RuntimeException('Total exato ausente: '.$esperado);
echo "OK: totais exatos de relatorios\n";
