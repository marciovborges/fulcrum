<?php
declare(strict_types=1);
use Fulcrum\Nucleo\Autenticacao;
use Fulcrum\Nucleo\BancoDados;
use Fulcrum\Nucleo\Ambiente;
use Fulcrum\Modulos\Financeiro\Servicos\CadastrosBasicos;
use Fulcrum\Modulos\Estoque\Servicos\Consultas;
use Fulcrum\Modulos\Estoque\Servicos\Produtos;
use Fulcrum\Modulos\Estoque\Servicos\Servicos;
$r->adicionar('GET','/estoque/consulta',static function():void{
 if(!Autenticacao::autenticado())ir('/login');
 if(Ambiente::obter('ESTOQUE_HABILITADO','false')!=='true'){http_response_code(404);return;}
 try{
 $c=BancoDados::central();$u=(int)$_SESSION['usuario_id'];$o=(int)($_SESSION['organizacao_id']??0);
 [, $emp]=CadastrosBasicos::contexto($c,$u,$o,'estoque.consultar');
 if(!$emp){http_response_code(403);return;}
 $e=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
 $sec=$_GET['secao']??'posicao';$titulos=['posicao'=>'Posição de estoque','produtos'=>'Produtos','servicos'=>'Serviços'];
 if(!is_string($sec)||!isset($titulos[$sec]))throw new DomainException('Seção inválida.');
 $id=filter_var($_GET['empresa']??$emp[0]['id'],FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
 $apos=filter_var($_GET['apos']??0,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
 $filtro=$_GET['filtro']??'';
 $filtros=[''=>'Todos','negativo'=>'Negativo','reposicao'=>'Abaixo do mínimo','excesso'=>'Acima do máximo','zerado'=>'Zerado'];
 if(!$id||$apos===false||!is_string($filtro)||!isset($filtros[$filtro])||!in_array($id,array_map('intval',array_column($emp,'id')),true))throw new DomainException('Consulta inválida.');
 $h='<form method="get"><input type="hidden" name="secao" value="'.$e($sec).'"><label>Empresa<select name="empresa">';
 foreach($emp as $x)$h.='<option value="'.(int)$x['id'].'"'.($id===(int)$x['id']?' selected':'').'>'.$e($x['nome']).'</option>';
 $h.='</select></label>';
 if($sec==='posicao'){$h.='<label>Filtro<select name="filtro">';foreach($filtros as $k=>$v)$h.='<option value="'.$e($k).'"'.($k===$filtro?' selected':'').'>'.$e($v).'</option>';$h.='</select></label>';}
 $h.='<button>Consultar</button></form>';
 $linhas=match($sec){'posicao'=>Consultas::posicao($c,$u,$o,$id,$filtro,$apos),'produtos'=>Produtos::listar($c,$u,$o,$id,$apos),'servicos'=>Servicos::listar($c,$u,$o,$id,$apos)};
 $campos=match($sec){'posicao'=>['id'=>'Código','nome'=>'Produto','saldo'=>'Saldo','estoque_minimo'=>'Mínimo','estoque_maximo'=>'Máximo','ativo'=>'Ativo'],'produtos'=>['id'=>'Código','nome'=>'Produto','preco_varejo'=>'Preço (R$)','ativo'=>'Ativo'],'servicos'=>['id'=>'Código','nome'=>'Serviço','preco'=>'Preço (R$)','ativo'=>'Ativo','comercializavel_pdv'=>'PDV']};
 if($sec==='servicos'){
 [, $ed]=CadastrosBasicos::contexto($c,$u,$o,'estoque.editar');
 if(in_array($id,array_map('intval',array_column($ed,'id')),true)){
 $h.='<section class="painel"><h3>Novo serviço</h3><form method="post" action="/estoque/servicos"><input type="hidden" name="csrf" value="'.$e(\Fulcrum\Nucleo\ProtecaoCsrf::token()).'"><input type="hidden" name="empresa" value="'.$id.'"><label>Nome<input name="nome" maxlength="180" required></label><label>Descrição<textarea name="descricao" maxlength="16000"></textarea></label><label>Preço (R$)<input type="number" name="preco" min="0" step="0.01" required></label><label>Custo (R$)<input type="number" name="custo" min="0" step="0.000001" value="0" required></label><label>Comissão (%)<input type="number" name="comissao" min="0" max="100" step="0.0001" value="0" required></label><label>Disponível no PDV<select name="pdv"><option value="1">Sim</option><option value="0">Não</option></select></label><button>Cadastrar serviço</button></form></section>';
 }
 }
 $h.='<div class="tabela-rolagem"><table><thead><tr>';foreach($campos as $rotulo)$h.='<th>'.$e($rotulo).'</th>';$h.='</tr></thead><tbody>';
 foreach($linhas as $l){$h.='<tr>';foreach($campos as $k=>$rotulo){$v=$l[$k]??'—';if(in_array($k,['ativo','comercializavel_pdv'],true))$v=(int)$v?'Sim':'Não';$h.='<td>'.$e($v).'</td>';}$h.='</tr>';}
 $h.='</tbody></table></div>';if(!$linhas)$h.='<p>Nenhum registro encontrado.</p>';
 if(count($linhas)===200)$h.='<a href="/estoque/consulta?'.$e(http_build_query(['secao'=>$sec,'empresa'=>$id,'filtro'=>$filtro,'apos'=>(int)end($linhas)['id']])).'">Próxima página</a>';
 pagina($titulos[$sec],$h);
 }catch(DomainException $x){http_response_code(400);pagina('Consulta recusada','<p>Revise os filtros e o contexto selecionado.</p>');}
 catch(Throwable $x){error_log('[Fulcrum] Falha na consulta de estoque');http_response_code(503);pagina('Consulta indisponível','<p>Não foi possível consultar os registros.</p>');}
});

$r->adicionar('POST','/estoque/servicos',static function():void{
 if(!Autenticacao::autenticado()){http_response_code(401);return;}
 if(Ambiente::obter('ESTOQUE_HABILITADO','false')!=='true'){http_response_code(404);return;}
 if(!\Fulcrum\Nucleo\ProtecaoCsrf::validar(is_string($_POST['csrf']??null)?$_POST['csrf']:null)){http_response_code(403);return;}
 try{
 $empresa=filter_var($_POST['empresa']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
 if(!$empresa)throw new DomainException('Empresa inválida.');
 foreach(['nome','descricao','preco','custo','comissao','pdv'] as $k)if(!is_string($_POST[$k]??null))throw new DomainException('Dados inválidos.');
 if(!in_array($_POST['pdv'],['0','1'],true))throw new DomainException('Opção inválida.');
 $c=BancoDados::central();$u=(int)$_SESSION['usuario_id'];$o=(int)($_SESSION['organizacao_id']??0);
 [, $emp]=CadastrosBasicos::contexto($c,$u,$o,'estoque.consultar');
 if(!in_array($empresa,array_map('intval',array_column($emp,'id')),true))throw new DomainException('Empresa não autorizada.');
 Servicos::salvar($c,$u,$o,$empresa,0,$_POST['nome'],$_POST['descricao'],$_POST['preco'],$_POST['custo'],$_POST['comissao'],true,$_POST['pdv']==='1');
 ir('/estoque/consulta?secao=servicos&empresa='.$empresa);
 }catch(DomainException $x){http_response_code(400);pagina('Cadastro recusado','<p>'.htmlspecialchars($x->getMessage(),ENT_QUOTES,'UTF-8').'</p><a href="/estoque/consulta?secao=servicos">Voltar</a>');}
 catch(Throwable $x){error_log('[Fulcrum] Falha no cadastro de serviço');http_response_code(409);pagina('Cadastro não concluído','<a href="/estoque/consulta?secao=servicos">Voltar</a>');}
});
