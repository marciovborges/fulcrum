<?php
declare(strict_types=1);
use Fulcrum\Nucleo\Autenticacao;
use Fulcrum\Nucleo\BancoDados;
use Fulcrum\Nucleo\ProtecaoCsrf;
use Fulcrum\Modulos\Financeiro\Servicos\{Edicao,PessoasFinanceiras};
use Fulcrum\Modulos\Financeiro\Visoes\{SeletorPessoa,CamposTitulo};
$r->adicionar('GET','/financeiro/editar',static function():void{
 if(!Autenticacao::autenticado())ir('/login');
 try{
 $e=filter_var($_GET['empresa']??null,FILTER_VALIDATE_INT);$id=filter_var($_GET['titulo']??null,FILTER_VALIDATE_INT);
 if(!$e||!$id)throw new DomainException('Registro inválido.');
 $db=Edicao::contexto(BancoDados::central(),(int)$_SESSION['usuario_id'],(int)($_SESSION['organizacao_id']??0),$e);
 $s=$db->prepare('SELECT * FROM titulos_financeiros WHERE empresa_id=? AND id=? AND cancelado=0');$s->execute([$e,$id]);$t=$s->fetch(PDO::FETCH_ASSOC);if(!$t)throw new DomainException('Título indisponível.');
 $esc=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
 $contrato=Edicao::origemContratual($db,$e,$id);
 if($contrato!==null){
 pagina('Lançamento vinculado a contrato','<div class="painel"><p>Os dados deste lançamento são mantidos no módulo de Contratos. Os recebimentos integrais e parciais continuam disponíveis no Financeiro.</p><div class="ui-acoes"><a class="ui-acao" href="/comercial/contratos?empresa='.$e.'&amp;contrato='.$contrato.'">Consultar contrato de origem</a><a class="ui-acao" href="/financeiro?natureza='.$esc($t['natureza']).'">Voltar ao Financeiro</a></div></div>');
 return;
 }
 $form=static fn($a)=>'<form method="post" action="/financeiro"><input type="hidden" name="csrf" value="'.$esc(ProtecaoCsrf::token()).'"><input type="hidden" name="acao" value="'.$a.'"><input type="hidden" name="empresa_id" value="'.$e.'"><input type="hidden" name="titulo_id" value="'.$id.'"><input type="hidden" name="natureza" value="'.$esc($t['natureza']).'">';
 $h='<div class="painel">'.$form('editar_titulo');
 foreach(['descricao'=>'Descrição','documento'=>'Documento'] as $k=>$l)$h.='<label>'.$l.'<input name="'.$k.'" type="text" value="'.$esc($t[$k]).'"'.($k==='documento'?' maxlength="100"':' required maxlength="250"').'></label>';
 $h.=CamposTitulo::datas((string)$t['data_emissao'],(string)$t['data_competencia']);
 $h.='<label>Observações<textarea name="observacoes" maxlength="2000" rows="4">'.$esc($t['observacoes']??'').'</textarea></label>';
 $h.=SeletorPessoa::renderizar($t['natureza'],PessoasFinanceiras::listar($db,$e),(int)$t['pessoa_id']);
 foreach(['categoria_id'=>['categorias_financeiras','Categoria',"ativa=1 AND tipo_categoria='ANALITICA' AND natureza=".$db->quote($t['natureza'])],'centro_custo_id'=>['centros_custo','Centro de custo','ativo=1']] as $campo=>[$tab,$rotulo,$filtro]){
 $s=$db->prepare("SELECT id,nome FROM $tab WHERE empresa_id=? AND ($filtro OR id=?) ORDER BY nome");$s->execute([$e,$t[$campo]]);
 $h.='<label>'.$rotulo.'<select name="'.$campo.'" '.($campo==='centro_custo_id'?'':'required').'>';
 if($campo==='centro_custo_id')$h.='<option value="0">Nenhum</option>';
 foreach($campo==='categoria_id'?\Fulcrum\Modulos\Financeiro\Servicos\CategoriasFinanceiras::opcoes($db,$e,$t['natureza'],(int)$t['categoria_id']):$s->fetchAll(PDO::FETCH_ASSOC) as $linha)$h.='<option value="'.(int)$linha['id'].'" '.((int)$linha['id']===(int)$t[$campo]?'selected':'').'>'.$esc($linha['nome']).'</option>';
 $h.='</select></label>';
 }
 $s=$db->prepare('SELECT p.valor,COUNT(b.id) historico,COALESCE(SUM(CASE WHEN b.estorno_de IS NULL THEN b.principal ELSE -b.principal END),0) pago FROM parcelas_financeiras p LEFT JOIN baixas_financeiras b ON b.empresa_id=p.empresa_id AND b.parcela_id=p.id WHERE p.empresa_id=? AND p.titulo_id=? GROUP BY p.id,p.valor');$s->execute([$e,$id]);$saldo=0;
 foreach($s->fetchAll(PDO::FETCH_ASSOC) as $p){$valor=\Fulcrum\Modulos\Financeiro\Servicos\Titulos::centavos((string)$p['valor']);$pago=\Fulcrum\Modulos\Financeiro\Servicos\Titulos::centavos((string)$p['pago']);if(!$p['historico']||$pago>0)$saldo+=$valor-$pago;}
 $h.='<div class="ui-acoes ui-rodape-formulario"><button class="ui-acao ui-novo">Salvar título</button></div></form></div><div class="painel"><h3>Reparcelar saldo em aberto</h3><p>Parcelas parcialmente liquidadas mantêm o principal pago; o saldo é redistribuído. Parcelas com histórico totalmente estornado são preservadas. O total não muda. Um estorno posterior reabre saldo na parcela original.</p>'.$form('reparcelar').'<label>Saldo elegível (R$)<input name="valor" readonly value="'.\Fulcrum\Modulos\Financeiro\Servicos\Titulos::decimal($saldo).'"></label><label>Quantidade<input name="quantidade" type="number" min="1" max="360" value="2" required></label>'.CamposTitulo::vencimento(2).'<label>Periodicidade<select name="modo"><option value="mensal">Mensal</option><option value="semanal">Semanal</option><option value="quinzenal">Quinzenal</option><option value="intervalo">Personalizada</option><option value="prazos">Prazos negociados</option><option value="datas">Datas e valores individuais</option></select></label><label>Intervalo<input name="intervalo" type="number" value="30" min="1" max="365"></label><label>Prazos (30/60/90)<input name="prazos"></label><label>Parcelas individuais (uma por linha: AAAA-MM-DD;valor)<textarea name="parcelas_personalizadas" rows="5" placeholder="2026-12-10;500,00"></textarea></label><div class="previa-parcelas"></div><button type="button" class="gerar-previa">Gerar prévia editável</button><button>Confirmar reparcelamento</button></form></div>';
 pagina('Editar título financeiro',$h.'<a href="/financeiro?natureza='.$esc($t['natureza']).'">Voltar</a>');
 }catch(DomainException $x){http_response_code(403);pagina('Operação recusada','<a href="/financeiro">Voltar</a>');}
});

$r->adicionar('GET','/financeiro/duplicar',static function():void{
 if(!Autenticacao::autenticado())ir('/login');
 try{
 $e=filter_var($_GET['empresa']??null,FILTER_VALIDATE_INT);$id=filter_var($_GET['titulo']??null,FILTER_VALIDATE_INT);
 if(!$e||!$id)throw new DomainException('Registro inválido.');
 $db=Edicao::contexto(BancoDados::central(),(int)$_SESSION['usuario_id'],(int)($_SESSION['organizacao_id']??0),$e);
 $s=$db->prepare('SELECT * FROM titulos_financeiros WHERE empresa_id=? AND id=? AND cancelado=0');$s->execute([$e,$id]);$t=$s->fetch(PDO::FETCH_ASSOC);if(!$t)throw new DomainException('Título indisponível.');
 $esc=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
 $h='<div class="painel"><p>Novo título independente. Baixas, conciliações e vínculos contratuais não serão copiados.</p><form method="post" action="/financeiro"><input type="hidden" name="csrf" value="'.$esc(ProtecaoCsrf::token()).'"><input type="hidden" name="acao" value="criar"><input type="hidden" name="empresa_id" value="'.$e.'"><input type="hidden" name="natureza" value="'.$esc($t['natureza']).'">';
 $h.='<label>Observações<textarea name="observacoes" maxlength="2000" rows="4">'.$esc($t['observacoes']??'').'</textarea></label>';
 $h.=SeletorPessoa::renderizar($t['natureza'],PessoasFinanceiras::listar($db,$e),(int)$t['pessoa_id']);
 foreach(['categoria_id'=>['categorias_financeiras','Categoria',"ativa=1 AND tipo_categoria='ANALITICA' AND natureza=".$db->quote($t['natureza'])],'centro_custo_id'=>['centros_custo','Centro de custo','ativo=1']] as $campo=>[$tab,$rotulo,$filtro]){
 $s=$db->prepare("SELECT id,nome FROM $tab WHERE empresa_id=? AND $filtro ORDER BY nome");$s->execute([$e]);
 $h.='<label>'.$rotulo.'<select name="'.$campo.'" '.($campo==='centro_custo_id'?'':'required').'><option value="">'.($campo==='centro_custo_id'?'Nenhum':'Selecione').'</option>';
 foreach($campo==='categoria_id'?\Fulcrum\Modulos\Financeiro\Servicos\CategoriasFinanceiras::opcoes($db,$e,$t['natureza']):$s->fetchAll(PDO::FETCH_ASSOC) as $linha)$h.='<option value="'.(int)$linha['id'].'" '.((int)$linha['id']===(int)$t[$campo]?'selected':'').'>'.$esc($linha['nome']).'</option>';
 $h.='</select></label>';
 }
 $h.='<label>Descrição<input name="descricao" maxlength="250" required value="'.$esc($t['descricao']).'"></label><label>Documento novo<input name="documento" maxlength="100"></label>'.CamposTitulo::datas().'<label>Valor<input type="number" data-moeda-br name="valor" min="0.01" step="0.01" required value="'.$esc($t['valor']).'"></label><label>Quantidade<input type="number" name="quantidade" min="1" max="360" value="1" required></label>'.CamposTitulo::vencimento().'<div class="ui-acoes ui-rodape-formulario"><button class="ui-acao ui-novo">Criar novo título</button></div></form></div>';
 pagina('Duplicar título financeiro',$h.'<a href="/financeiro?natureza='.$esc($t['natureza']).'">Voltar</a>');
 }catch(DomainException $x){http_response_code(403);pagina('Operação recusada','<a href="/financeiro">Voltar</a>');}
});
