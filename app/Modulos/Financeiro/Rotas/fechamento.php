<?php
declare(strict_types=1);
use Fulcrum\Nucleo\Autenticacao;
use Fulcrum\Nucleo\BancoDados;
use Fulcrum\Modulos\Financeiro\Servicos\FechamentoContabil;
use Fulcrum\Modulos\Financeiro\Servicos\CadastrosBasicos;
$r->adicionar('GET','/financeiro/fechamento',static function():void{
 if(!Autenticacao::autenticado())ir('/login');
 try{
 $c=BancoDados::central();$u=(int)$_SESSION['usuario_id'];$o=(int)($_SESSION['organizacao_id']??0);
 [, $emp]=CadastrosBasicos::contexto($c,$u,$o,'financeiro.consultar');
 if(!$emp)throw new DomainException('Sem empresa autorizada.');
 $e=filter_var($_GET['empresa']??$emp[0]['id'],FILTER_VALIDATE_INT);$mes=$_GET['mes']??date('Y-m');
 if(!$e||!is_string($mes))throw new DomainException('Filtro inválido.');
 if(($_GET['formato']??'')==='zip'){
 $path=\Fulcrum\Modulos\Financeiro\Servicos\PacoteContabil::gerar($c,$u,$o,$e,$mes);
 register_shutdown_function(static function()use($path){@unlink($path);});
 header('Content-Type: application/zip');header('Content-Disposition: attachment; filename="contabilidade-'.$e.'-'.$mes.'.zip"');header('Cache-Control: private, no-store');header('X-Content-Type-Options: nosniff');header('Content-Length: '.filesize($path));
 readfile($path);exit;
 }
 $d=FechamentoContabil::consultar($c,$u,$o,$e,$mes);
 if(($_GET['formato']??'')==='csv'){
 header('X-Content-Type-Options: nosniff');header('Content-Type: text/csv; charset=UTF-8');header('Content-Disposition: attachment; filename="despesas-'.$e.'-'.$mes.'.csv"');header('Cache-Control: private, no-store');
 $f=fopen('php://output','w');fwrite($f,"\xEF\xBB\xBF");
 fputcsv($f,['ID','Competência','Emissão','Fornecedor','Descrição','Documento','Valor','Anexos','Notas fiscais','Baixas sem comprovante'],';','"','');
 foreach($d['linhas'] as $l)fputcsv($f,[$l['id'],$l['data_competencia'],$l['data_emissao'],FechamentoContabil::csvCampo($l['pessoa']),FechamentoContabil::csvCampo($l['descricao']),FechamentoContabil::csvCampo((string)$l['documento']),str_replace('.',',',$l['valor']),$l['anexos'],$l['fiscais'],$l['baixas_sem_comprovante']],';','"','');
 fclose($f);exit;
 }
 $esc=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
 $h='<form method="get"><label>Empresa<select name="empresa">';
 foreach($emp as $x)$h.='<option value="'.(int)$x['id'].'"'.((int)$x['id']===$e?' selected':'').'>'.$esc($x['nome']).'</option>';
 $h.='</select></label><label>Competência<input type="month" name="mes" value="'.$esc($mes).'" required></label><button>Consultar</button></form>';
 $h.='<div class="painel"><p>Títulos: '.count($d['linhas']).' | Total: R$ '.$esc($d['total']).' | Sem anexos: '.$d['sem'].' | Sem nota fiscal identificada: '.$d['fiscal'].' | Baixas sem comprovante específico: '.$d['baixas'].'</p><p>Indicadores de revisão, não certificação contábil.</p><a href="/financeiro/fechamento?empresa='.$e.'&amp;mes='.$esc($mes).'&amp;formato=csv">Exportar CSV</a> | <a href="/financeiro/fechamento?empresa='.$e.'&amp;mes='.$esc($mes).'&amp;formato=zip">Baixar pacote ZIP</a></div>';
 if(!$d['linhas'])$h.='<p role="status">Nenhuma despesa encontrada para a empresa e competência selecionadas.</p>';
 if($d['linhas']){
 $h.='<div class="painel" style="overflow-x:auto"><table><caption>Despesas da competência selecionada</caption><thead><tr><th scope="col">Competência</th><th scope="col">Fornecedor</th><th scope="col">Descrição</th><th scope="col">Valor</th><th scope="col">Anexos</th><th scope="col">Notas fiscais</th><th scope="col">Baixas sem comprovante</th></tr></thead><tbody>';
 foreach($d['linhas'] as $l)$h.='<tr><td>'.$esc($l['data_competencia']).'</td><td>'.$esc($l['pessoa']).'</td><td>'.$esc($l['descricao']).'</td><td>R$ '.number_format((float)$l['valor'],2,',','.').'</td><td><a href="/financeiro/documentos?empresa='.$e.'&amp;titulo='.(int)$l['id'].'">'.((int)$l['anexos']?'Anexos: '.(int)$l['anexos']:'Sem anexos').'</a></td><td>'.(int)$l['fiscais'].'</td><td>'.(int)$l['baixas_sem_comprovante'].'</td></tr>';
 $h.='</tbody></table></div>';
 }

 pagina('Fechamento contábil',$h);
 }catch(DomainException $x){http_response_code(400);pagina('Consulta indisponível','<p>'.htmlspecialchars($x->getMessage(),ENT_QUOTES,'UTF-8').'</p><a href="/financeiro">Voltar</a>');}
});
