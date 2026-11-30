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
