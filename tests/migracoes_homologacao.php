<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/Nucleo/MigracoesHomologacao.php';
use Fulcrum\Nucleo\MigracoesHomologacao as M;
function rejeitar(callable $f):void {
 try{$f();}catch(DomainException $e){return;}
 throw new RuntimeException('Protecao nao acionada.');
}
$dest=['homologacao','localhost','conta_fulcrum_core_t','localhost','conta_fulcrum_cli_t',1];
M::validarDestino(...$dest);
foreach([0=>'producao',1=>'remoto',2=>'conta_fulcrum_core',3=>'remoto',4=>'conta_fulcrum_cli',5=>2] as $i=>$v){
 $d=$dest;$d[$i]=$v;rejeitar(fn()=>M::validarDestino(...$d));
}
$d=$dest;$d[4]='outra_fulcrum_cli_t';rejeitar(fn()=>M::validarDestino(...$d));
$r=['controle'=>true,'linhas'=>[]];
for($i=1;$i<=40;$i++)$r['linhas'][]=['arquivo'=>sprintf('%03d_teste.sql',$i),'estado'=>$i<=16?'REGISTRADA':'NAO_REGISTRADA'];
if(count(M::pendentes($r))!==24)throw new RuntimeException('Total incorreto.');
foreach([[0,'NAO_REGISTRADA'],[16,'DIVERGENTE'],[17,'REGISTRADA'],[39,'ARQUIVO_AUSENTE']] as [$i,$v]){
 $x=$r;$x['linhas'][$i]['estado']=$v;rejeitar(fn()=>M::pendentes($x));
}
$x=$r;$x['controle']=false;rejeitar(fn()=>M::pendentes($x));
$x=$r;array_pop($x['linhas']);rejeitar(fn()=>M::pendentes($x));
$x=$r;$x['linhas'][17]['arquivo']='017_teste.sql';rejeitar(fn()=>M::pendentes($x));
$x=$r;foreach($x['linhas'] as &$l)$l['estado']='REGISTRADA';unset($l);
if(M::pendentes($x)!==[])throw new RuntimeException('Historico completo incorreto.');
echo "Protecoes de migracao de homologacao: OK\n";

$bancos=['conta_fulcrum_core_t','conta_fulcrum_cli_t'];
$uso="GRANT USAGE ON *.* TO 'teste'@'localhost'";
$valido="GRANT ALL PRIVILEGES ON `conta\\_fulcrum\\_core\\_t`.* TO 'teste'@'localhost'";
M::validarPermissoes([$uso,$valido],$bancos);
foreach([
 [$uso],
 [$uso,"GRANT ALL PRIVILEGES ON *.* TO 'teste'@'localhost'"],
 [$valido." WITH GRANT OPTION"],
 [$valido,"GRANT SELECT ON `conta_fulcrum_core`.* TO 'teste'@'localhost'"],
 [$valido,"GRANT SELECT ON `conta_fulcrum_core_t`.* TO 'teste'@'localhost'"],
 [$valido,"GRANT papel TO 'teste'@'localhost'"]
] as $g)rejeitar(fn()=>M::validarPermissoes($g,$bancos));
echo "Isolamento de privilegios: OK\n";
