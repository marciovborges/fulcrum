<?php
declare(strict_types=1);
use Fulcrum\Nucleo\{Autenticacao,BancoDados,ProtecaoCsrf,Ambiente};
use Fulcrum\Modulos\Financeiro\Servicos\CadastrosBasicos;
use Fulcrum\Modulos\Vendas\Servicos\{Rascunhos,Catalogo,Finalizacao,Cancelamento};
$r->adicionar('GET','/vendas',static function():void{
 if(!Autenticacao::autenticado())ir('/login');
 if(Ambiente::obter('VENDAS_HABILITADAS','false')!=='true'){http_response_code(404);return;}
 try{
 $c=BancoDados::central();$u=(int)$_SESSION['usuario_id'];$o=(int)($_SESSION['organizacao_id']??0);
 [$db,$emp]=CadastrosBasicos::contexto($c,$u,$o,'vendas.editar');
 $ids=array_map('intval',array_column($emp,'id'));if(!$ids)throw new DomainException('Sem empresa autorizada.');
 $e=filter_var($_GET['empresa']??$ids[0],FILTER_VALIDATE_INT);if(!in_array($e,$ids,true))throw new DomainException('Empresa não autorizada.');
 $esc=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
 $v=filter_var($_GET['venda']??0,FILTER_VALIDATE_INT);if($v===false||$v<0)throw new DomainException('Venda inválida.');
 $h='<form method="get"><label>Empresa<select name="empresa">';
 foreach($emp as $x)$h.='<option value="'.(int)$x['id'].'"'.((int)$x['id']===$e?' selected':'').'>'.$esc($x['nome']).'</option>';
 $h.='</select></label><button>Selecionar</button></form>';
 $form=static fn($acao)=>'<form method="post" action="/vendas"><input type="hidden" name="csrf" value="'.$esc(ProtecaoCsrf::token()).'"><input type="hidden" name="empresa" value="'.$e.'"><input type="hidden" name="venda" value="'.$v.'"><input type="hidden" name="acao" value="'.$acao.'">';
 if(isset($_SESSION['mensagem_vendas'])){$h.='<p>'.$esc($_SESSION['mensagem_vendas']).'</p>';unset($_SESSION['mensagem_vendas']);}
 $seletor=static function(string $campo,string $rotulo,string $sql,array $args)use($db,$esc):string{
 $s=$db->prepare($sql);$s->execute($args);
 $html='<label>'.$esc($rotulo).'<select name="'.$esc($campo).'" required><option value="">Selecione</option>';
 foreach($s->fetchAll(PDO::FETCH_ASSOC) as $x)$html.='<option value="'.(int)$x['id'].'">'.$esc($x['nome']).' (#'.(int)$x['id'].')</option>';
 return $html.'</select></label>';
 };
 if(!$v){
 $buscaCliente=$_GET['cliente_busca']??'';if(!is_string($buscaCliente)||mb_strlen($buscaCliente)>180)throw new DomainException('Pesquisa inválida.');
 $h.='<form method="get"><input type="hidden" name="empresa" value="'.$e.'"><label>Pesquisar cliente<input name="cliente_busca" maxlength="180" value="'.$esc($buscaCliente).'"></label><button>Pesquisar</button></form>';
 $h.=$form('criar').'<input type="hidden" name="chave" value="'.bin2hex(random_bytes(32)).'">'.$seletor('cliente','Cliente','SELECT id,nome FROM pessoas WHERE empresa_id=? AND ativa=1 AND cliente=1 AND (LOCATE(?,nome)>0 OR ?=\'\') ORDER BY nome,id LIMIT 100',[$e,$buscaCliente,$buscaCliente]).'<button>Nova venda a prazo</button></form>';
 foreach(['RASCUNHO','FINALIZADA','CANCELADA'] as $situacao){$h.='<h3>'.$situacao.'</h3><ul>';foreach(Rascunhos::listar($c,$u,$o,$e,$situacao) as $x)$h.='<li><a href="/vendas?empresa='.$e.'&amp;venda='.(int)$x['id'].'">Venda '.(int)$x['id'].' — '.$esc($x['cliente']??'Sem cliente').'</a></li>';$h.='</ul>';}
 }else{
 $dados=Rascunhos::consultar($c,$u,$o,$e,$v);$aberta=$dados['venda']['situacao']==='RASCUNHO';
 $h.='<p><a href="/vendas?empresa='.$e.'">Voltar</a></p><h3>Venda '.$v.' — '.$esc($dados['venda']['situacao']).'</h3><table><thead><tr><th>Item</th><th>Quantidade</th><th>Total</th><th>Ação</th></tr></thead><tbody>';
 foreach($dados['itens'] as $i)$h.='<tr><td>'.$esc($i['descricao']).'</td><td>'.$esc($i['quantidade']).'</td><td>'.$esc($i['total']).'</td><td>'.($aberta?$form('excluir').'<input type="hidden" name="item" value="'.(int)$i['id'].'"><button>Excluir</button></form>':'').'</td></tr>';
 $h.='</tbody></table><p>Total: R$ '.$esc($dados['total']).'</p>';
 if($aberta){
 $tipo=$_GET['tipo']??'PRODUTO';$termo=$_GET['busca']??'';if(!is_string($tipo)||!is_string($termo))throw new DomainException('Pesquisa inválida.');
 $h.='<form method="get"><input type="hidden" name="empresa" value="'.$e.'"><input type="hidden" name="venda" value="'.$v.'"><label>Tipo<select name="tipo"><option value="PRODUTO"'.($tipo==='PRODUTO'?' selected':'').'>Produto</option><option value="SERVICO"'.($tipo==='SERVICO'?' selected':'').'>Serviço</option></select></label><label>Pesquisa<input name="busca" maxlength="180" value="'.$esc($termo).'"></label><button>Pesquisar</button></form>';
 $h.=$form('incluir').'<input type="hidden" name="tipo" value="'.$esc($tipo).'"><label>Item<select name="item" required><option value="">Selecione</option>';
 foreach(Catalogo::pesquisar($c,$u,$o,$e,$tipo,$termo) as $i)$h.='<option value="'.(int)$i['id'].'">'.$esc($i['nome']).' — R$ '.$esc($i['preco']).'</option>';
 $h.='</select></label><label>Quantidade<input name="quantidade" type="number" min="0.0001" step="0.0001" value="1" required></label><button>Incluir</button></form>';
 $h.=$form('finalizar').''.$seletor('local','Local de estoque','SELECT id,nome FROM estoque_locais WHERE empresa_id=? AND ativo=1 ORDER BY nome,id',[$e]).$seletor('categoria','Categoria financeira',"SELECT id,nome FROM categorias_financeiras WHERE empresa_id=? AND ativa=1 AND natureza='RECEITA' ORDER BY nome,id",[$e]).'<label>Emissão<input name="emissao" type="date" required value="'.date('Y-m-d').'"></label><label>Vencimento<input name="vencimento" type="date" required></label><button>Finalizar a prazo</button></form>'.$form('cancelar').'<button>Cancelar rascunho</button></form>';
 }
 if($dados['venda']['situacao']==='FINALIZADA'&&\Fulcrum\Nucleo\Permissoes::empresa($c,$u,$o,$e,'financeiro.editar')&&\Fulcrum\Nucleo\Permissoes::empresa($c,$u,$o,$e,'estoque.movimentar')){
 $h.=$form('cancelar_finalizada').'<fieldset><legend>Cancelar venda finalizada</legend><p>Disponível apenas para vendas sem histórico de pagamentos. O estoque será recomposto e o título financeiro cancelado.</p><label>Motivo<textarea name="motivo" maxlength="200" required></textarea></label><label><input type="checkbox" name="confirmar" value="1" required> Confirmo o cancelamento desta venda</label><button>Confirmar cancelamento</button></fieldset></form>';
 }
 }
 pagina('Vendas',$h);
 }catch(DomainException $x){http_response_code(400);pagina('Vendas','<p>'.htmlspecialchars($x->getMessage(),ENT_QUOTES,'UTF-8').'</p>');}
 catch(Throwable $x){http_response_code(503);pagina('Vendas','<p>Consulta indisponível.</p>');}
});
$r->adicionar('POST','/vendas',static function():void{
 if(!Autenticacao::autenticado())ir('/login');
 if(Ambiente::obter('VENDAS_HABILITADAS','false')!=='true'){http_response_code(404);return;}
 if(!ProtecaoCsrf::validar(is_string($_POST['csrf']??null)?$_POST['csrf']:null)){http_response_code(403);return;}
 $int=static function($k){$v=filter_var($_POST[$k]??null,FILTER_VALIDATE_INT);if(!$v||$v<1)throw new DomainException('Identificador inválido.');return $v;};
 $str=static function($k){$v=$_POST[$k]??null;if(!is_string($v))throw new DomainException('Campo inválido.');return $v;};
 $e=0;$v=0;
 try{
 $e=$int('empresa');$c=BancoDados::central();$u=(int)$_SESSION['usuario_id'];$o=(int)($_SESSION['organizacao_id']??0);$acao=$str('acao');
 if($acao==='criar')$v=Rascunhos::criar($c,$u,$o,$e,$int('cliente'),'ERP',$str('chave'));
 else{$v=$int('venda');switch($acao){
 case 'incluir':Rascunhos::incluir($c,$u,$o,$e,$v,$str('tipo'),$int('item'),$str('quantidade'));break;
 case 'excluir':Rascunhos::excluir($c,$u,$o,$e,$v,$int('item'));break;
 case 'cancelar':Rascunhos::cancelar($c,$u,$o,$e,$v);break;
 case 'cancelar_finalizada':if($str('confirmar')!=='1')throw new DomainException('Confirmação obrigatória.');Cancelamento::executar($c,$u,$o,$e,$v,$str('motivo'));break;
 case 'finalizar':Finalizacao::aPrazo($c,$u,$o,$e,$v,$int('local'),$int('categoria'),$str('emissao'),$str('vencimento'));break;
 default:throw new DomainException('Operação inválida.');
 }}
 $_SESSION['mensagem_vendas']='Operação realizada.';
 }catch(DomainException $x){$_SESSION['mensagem_vendas']=$x->getMessage();}
 catch(Throwable $x){$_SESSION['mensagem_vendas']='Não foi possível concluir a operação.';}
 ir('/vendas'.($e?'?empresa='.$e.($v?'&venda='.$v:''):''));
});
