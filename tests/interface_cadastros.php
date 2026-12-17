<?php
declare(strict_types=1);
require dirname(__DIR__).'/bootstrap/iniciar.php';
use Fulcrum\Modulos\Administracao\Visoes\Tabelas;
use Fulcrum\Modulos\Financeiro\Visoes\Cadastros;
$_SESSION=[];
function exigirInterface(bool $ok,string $mensagem):void{if(!$ok)throw new RuntimeException($mensagem);}
$lista=['Empresas'=>[['id'=>7,'nome'=>'A & B','ativa'=>1]]];
$h=Tabelas::renderizar($lista,['editar_empresa'=>['id','nome'],'estado_empresa'=>['id','ativo']]);
exigirInterface(str_contains($h,'data-janela="admin-editar_empresa-7"'),'Edição administrativa ausente');
exigirInterface(str_contains($h,'data-janela="admin-estado-7"'),'Alteração de situação ausente');
exigirInterface(str_contains($h,'name="ativo" value="0"'),'Inativação incorreta');
exigirInterface(str_contains($h,'A &amp; B'),'Escape incorreto');
exigirInterface(!str_contains(Tabelas::renderizar($lista),'data-janela='),'Ação sem autorização');
$emp=[['id'=>7,'nome'=>'Empresa']];
$cad=['centros_custo'=>[['id'=>3,'empresa_id'=>7,'nome'=>'Centro','ativo'=>0]]];
$h=Cadastros::renderizar($cad,$emp,$emp);
exigirInterface(str_contains($h,'data-janela="cad-centros_custo-7-3-estado"'),'Janela de cadastro ausente');
exigirInterface(str_contains($h,'name="ativo" value="1"'),'Reativação incorreta');
exigirInterface(!str_contains(Cadastros::renderizar($cad,$emp,[]),'data-janela='),'Cadastro sem autorização');
echo "Interface de cadastros OK\n";

$entrada=file_get_contents(dirname(__DIR__).'/public/index.php');
preg_match_all('~<title>(.*?)</title>~s',$entrada,$titulos);
exigirInterface(count($titulos[1])===2&&array_unique($titulos[1])===['Fulcrum'],'Título da aba deve permanecer Fulcrum');

exigirInterface(substr_count($entrada,'rel="icon"')===2&&is_file(dirname(__DIR__).'/public/assets/favicon.svg'),'Favicon ausente');

$h=Cadastros::renderizar($cad,$emp,$emp);
foreach(['ui-cadastro','data-ui-painel','Limpar filtros','name="busca"','ui-listagem','id="cad-ui-centros_custo-novo"'] as $marca)exigirInterface(str_contains($h,$marca),'Componente ausente: '.$marca);
$somenteLeitura=Cadastros::renderizar($cad,$emp,[]);
exigirInterface(!str_contains($somenteLeitura,'ui-novo')&&!str_contains($somenteLeitura,'id="cad-ui-centros_custo-novo"'),'Inclusão exposta sem autorização');
exigirInterface(str_contains($somenteLeitura,'name="busca"'),'Pesquisa indisponível em leitura');
$h=Tabelas::renderizar($lista);
exigirInterface(str_contains($h,'data-ui-limpar')&&str_contains($h,'ui-listagem'),'Padrão administrativo ausente');
echo "Componentes Fulcrum UI 1.0 OK\n";

$css=file_get_contents(dirname(__DIR__).'/public/assets/css/estilo.css');
exigirInterface(preg_match('~\\.ui-cadastro \\.ui-acao\\{[^}]*width:auto~',$css)===1,'Botões compartilhados devem ter largura automática');
exigirInterface(str_contains($entrada,'class="ui-titulo-pagina"'),'Cabeçalho compartilhado ausente');
$financeiro=file_get_contents(dirname(__DIR__).'/app/Modulos/Financeiro/Visoes/Financeiro.php');
exigirInterface(str_contains($financeiro,'\'.$botoes.$filtros.\''),'Barra financeira deve reunir inclusão e filtros');
echo "Regressao visual compartilhada OK\\n";

$estoque=file_get_contents(dirname(__DIR__).'/app/Modulos/Estoque/Rotas/consulta.php');
// As consultas consolidada e operacional são caminhos mutuamente exclusivos.
$limite=strpos($estoque,'<!--ui-acoes-estoque-->');
exigirInterface($limite!==false,'Barra operacional ausente');
$consolidado=substr($estoque,0,$limite);
$operacional=substr($estoque,$limite);
exigirInterface(substr_count($consolidado,'class="ui-acoes"')===1&&substr_count($operacional,'class="ui-acoes"')===1,'Cada caminho de estoque deve reunir ações em uma barra');
exigirInterface(str_contains($consolidado,"pagina(\$titulos[\$sec],\$h.'</div>');return;"),'Consulta consolidada deve encerrar antes da tela operacional');
exigirInterface(str_contains($consolidado,'estoque-escolher-empresa')&&str_contains($consolidado,"'estoque.editar'"),'Inclusão consolidada deve respeitar empresas editáveis');
$vendas=file_get_contents(dirname(__DIR__).'/app/Modulos/Vendas/Rotas/vendas.php');
$limiteVendas=strpos($vendas,'$modoPdv){');
exigirInterface($limiteVendas!==false,'Fluxo PDV ausente');
exigirInterface(substr_count(substr($vendas,0,$limiteVendas),'class="ui-acoes"')===1&&substr_count(substr($vendas,$limiteVendas),'class="ui-acoes"')===1,'Cada fluxo de vendas deve reunir ações em uma barra');
exigirInterface(str_contains($vendas,'v.empresa_id IN (')&&str_contains($vendas,'vendas-empresa-nova'),'Consulta multiempresa de vendas ausente');
exigirInterface(str_contains($css,'overflow-wrap:anywhere')&&str_contains($css,'.ui-cadastro .ui-listagem{max-width:100%;min-width:0;overflow-x:auto}'),'Proteções responsivas ausentes');
echo "Barras operacionais e responsividade OK\n";

$js=file_get_contents(dirname(__DIR__).'/public/assets/js/interface.js');
$contratos=file_get_contents(dirname(__DIR__).'/app/Modulos/Comercial/Rotas/contratos.php');
exigirInterface(str_contains($js,"destino.searchParams.set('_ui_filtro'")&&str_contains($js,"destino.origin!==location.origin"),'Persistência segura de filtros ausente');
exigirInterface(str_contains($estoque,"'editar_fornecedor','produto'"),'Consulta individual de preço deve preservar produto');
exigirInterface(str_contains($estoque,'Informe a empresa responsável pelo registro.'),'Empresa explícita em estoque ausente');
exigirInterface(str_contains($vendas,'Informe a empresa responsável.')&&str_contains($vendas,'ORDER BY v.id DESC,v.empresa_id ASC'),'Escopo e cursor de vendas ausentes');
exigirInterface(str_contains($contratos,'ORDER BY data,empresa_id LIMIT 51 OFFSET')&&str_contains($contratos,'in_array($eid,$ed,true)'),'Paginação e autorização de feriados ausentes');
echo "Regressao estrutural multiempresa OK\n";

$caixas=file_get_contents(dirname(__DIR__).'/app/Modulos/Vendas/Rotas/caixas.php');
exigirInterface(str_contains($caixas,"isset(\$_GET['novo'],\$_GET['operar'])"),'Operacoes de caixa ambiguas devem ser rejeitadas');
exigirInterface(str_contains($caixas,'Caixa indisponível.'),'Caixa inexistente deve ser rejeitado');
exigirInterface(str_contains($vendas,"\$modoPdv&&count(\$ids)>1")&&str_contains($vendas,'Empresa responsável<select'),'PDV deve exigir escolha de empresa');
echo "Regressao estrutural PDV e caixa OK\n";

$consultaFinanceira=file_get_contents(dirname(__DIR__).'/app/Modulos/Financeiro/Servicos/ConsultasFinanceiras.php');
exigirInterface(str_contains($consultaFinanceira,'in_array($empresa,$ids,true)')&&str_contains($consultaFinanceira,'ORDER BY p.vencimento,p.id,p.empresa_id'),'Filtro financeiro deve validar empresa e ordenar de modo estavel');
exigirInterface(str_contains($financeiro,'name="empresa"')&&str_contains($financeiro,"count(\$empresas)>1"),'Filtro empresarial financeiro ausente');
exigirInterface(str_contains($entrada,'::parcelas($c,$u,$o,$n,$pg,$anexos,$empresa,$inicio,$fim)'),'Filtro empresarial nao encaminhado ao servico');
echo "Regressao estrutural filtro financeiro OK\n";

$p=['centros_custo'=>['total'=>151,'pagina'=>2,'limite'=>50]];
$h=Cadastros::renderizar($cad,$emp,$emp,$p,['busca'=>'Centro','situacao'=>'0']);
exigirInterface(str_contains($h,'Exibindo 51–51 de 151 registros'),'Contagem paginada ausente');
exigirInterface(str_contains($h,'busca=Centro&amp;situacao=0')&&str_contains($h,'pagina=3'),'Filtros não preservados');
exigirInterface(!str_contains($h,'<select name="empresa_id"'),'Empresa única deve ser automática');
exigirInterface(str_contains(Cadastros::renderizar(['centros_custo'=>[]],$emp,[]),'Nenhum registro encontrado.'),'Tabela vazia sem mensagem');
$h=Cadastros::renderizar($cad,$emp,$emp,['centros_custo'=>['total'=>51,'pagina'=>2,'limite'=>50]],[]);
exigirInterface(str_contains($h,'>Primeira</a>')&&str_contains($h,'>Anterior</a>'),'Ações de paginação com destino coincidente devem permanecer disponíveis');
echo "Regressao de cadastros paginados OK\n";

$menu=\Fulcrum\Nucleo\Menu::class;
$g=$menu::grupos(false,true,false,false);
exigirInterface(isset($g['Cadastros']['Usuários']),'Menu de usuários ausente');
foreach(['Modelos de perfis','Auditoria administrativa'] as $n)exigirInterface(isset($g['Configurações'][$n])&&!isset($g['Cadastros'][$n]),'Configuração administrativa fora do grupo correto');
$g=$menu::grupos(false,false,true,false);
foreach(['Usuários','Modelos de perfis','Auditoria administrativa'] as $n)exigirInterface(!isset($g['Cadastros'][$n])&&!isset($g['Configurações'][$n]),'Menu administrativo exposto');
foreach([[],['modelos'=>'5'],['auditoria'=>'1']] as $q){
 $ativos=0;foreach(['/cadastros/usuarios','/cadastros/usuarios?modelos=0','/cadastros/usuarios?auditoria=1'] as $url)if($menu::ativo($url,'/cadastros/usuarios',$q))$ativos++;
 exigirInterface($ativos===1,'Seleção administrativa ambígua');
}
exigirInterface(str_contains($entrada,'id="contexto-empresarial"')&&str_contains($entrada,'data-janela="contexto-empresarial"'),'Seletor empresarial ausente');
exigirInterface(!str_contains($entrada,'<summary>Organização e empresas</summary>'),'Painel empresarial duplicado');
$d=['data'=>'2026-12-02','empresas'=>[['nome'=>'A & B']],'saldos'=>[['saldo'=>null]],'abertos'=>['RECEITA'=>['aberto'=>10,'vencido'=>5]],'real'=>[],'previsao'=>['RECEITA'=>0,'DESPESA'=>0],'meses'=>[]];
$h=\Fulcrum\Modulos\Financeiro\Visoes\Painel::renderizar($d);
exigirInterface(str_contains($h,'Alertas financeiros')&&str_contains($h,'Recebíveis vencidos: R$ 5,00')&&str_contains($h,'A &amp; B'),'Alertas financeiros incorretos');
echo "Regressao de menus, contexto e alertas OK\n";

$rel=['empresas'=>[['id'=>1,'nome'=>'Empresa A']],'empresas_autorizadas'=>[['id'=>1,'nome'=>'Empresa A'],['id'=>2,'nome'=>'Empresa B']],'empresa_filtro'=>1,'linhas'=>[['empresa_id'=>1,'empresa'=>'Empresa A','natureza'=>'RECEITA','categoria'=>'Mensalidade','valor'=>'123.45']]];
$h=\Fulcrum\Modulos\Financeiro\Visoes\Relatorios::renderizar($rel,'2026-01-01','2026-01-31');
exigirInterface(str_contains($h,'formato=csv&amp;empresa=1')&&str_contains($h,'value="1" selected'),'Exportação deve preservar filtro empresarial');
exigirInterface(str_contains($h,'R$ 123,45')&&!str_contains($h,'<td>Empresa B</td>'),'Relatório deve exibir apenas empresas filtradas');
$rel['empresas_autorizadas']=$rel['empresas'];
exigirInterface(!str_contains(\Fulcrum\Modulos\Financeiro\Visoes\Relatorios::renderizar($rel,'2026-01-01','2026-01-31'),'name="empresa"'),'Filtro dispensado para empresa única');
exigirInterface(str_contains($js,"document.querySelectorAll('[data-janela]')")&&str_contains($js,'d.showModal()'),'Abertura compartilhada de janela ausente');
echo "Regressao de relatorios e janela empresarial OK\n";

foreach(['contrato-formulario','contrato-grade','data-contrato-adicionar','data-contrato-remover','data-contrato-total','data-preco'] as $marcador)
 exigirInterface(str_contains($contratos,$marcador),'Componente contratual ausente: '.$marcador);
exigirInterface(str_contains($contratos,'$n<10')&&str_contains($contratos,"count(\$_POST['linhas_servicos'])>10"),'Limite de linhas contratuais inconsistente');
exigirInterface(!str_contains($contratos,'Pesquisar catálogo antes de preencher'),'Pesquisa contratual redundante');
exigirInterface(str_contains($js,'opcao.dataset.preco')&&str_contains($js,'fixo.required=!n')&&str_contains($js,'(q*p+5000n)/10000n'),'Prévia contratual incompleta');
exigirInterface(str_contains($css,'.contrato-formulario form{max-width:none')&&str_contains($css,'.contrato-resumo'),'Estilos contratuais ausentes');
echo "Regressao estrutural do formulario contratual OK\n";

/* Rodapés compartilhados: a classe não depende de ui-cadastro. */
foreach([
 'app/Modulos/Estoque/Rotas/consulta.php',
 'app/Modulos/Financeiro/Rotas/edicao.php',
 'app/Modulos/Financeiro/Rotas/documentos.php',
 'app/Modulos/Vendas/Rotas/vendas.php',
 'app/Modulos/Vendas/Rotas/caixas.php',
 'app/Modulos/Vendas/Rotas/formas_pagamento.php',
 'app/Modulos/Administracao/Rotas/conta.php',
 'app/Modulos/Administracao/Rotas/usuarios.php',
 'app/Modulos/Administracao/Visoes/Tabelas.php',
 'app/Modulos/Financeiro/Visoes/Cadastros.php',
 'app/Modulos/Comercial/Rotas/contratos.php'
] as $arquivo){
 $fonte=file_get_contents(dirname(__DIR__).'/'.$arquivo);
 exigirInterface(str_contains($fonte,'ui-rodape-formulario'),'Rodape compartilhado ausente: '.$arquivo);
}
foreach(['.ui-rodape-formulario .ui-acao{','.ui-rodape-formulario .ui-acao.ui-novo{','.ui-rodape-formulario .ui-acao:focus-visible{','.ui-rodape-formulario .ui-acao:disabled{'] as $seletor)
 exigirInterface(str_contains($css,$seletor),'Estilo compartilhado ausente: '.$seletor);
exigirInterface(str_contains($contratos,'class="ui-anexo"')&&str_contains($contratos,'O envio é opcional.'),'Anexo contratual opcional ausente');
$documentos=file_get_contents(dirname(__DIR__).'/app/Modulos/Financeiro/Rotas/documentos.php');
exigirInterface(str_contains($documentos,'accept=".pdf,.jpg,.jpeg,.png" required')&&str_contains($documentos,'Envio obrigatório.'),'Anexo financeiro obrigatório ausente');
echo "Regressao estrutural de rodapes e anexos OK\n";

$pessoa=['pessoas'=>[['id'=>9,'empresa_id'=>7,'nome'=>'Pessoa & Teste','apelido'=>'Apelido teste','nome_fantasia'=>'Fantasia teste','documento'=>'12345678901','cliente'=>1,'fornecedor'=>1,'funcionario'=>1,'socio'=>1,'ativa'=>1]]];
$hp=Cadastros::renderizar($pessoa,$emp,$emp);
foreach(['Pessoa &amp; Teste','Apelido teste','Fantasia teste','123.456.789-01','Cliente · Fornecedor · Funcionário · Sócio','name="apelido"','name="funcionario"','name="socio"','ui-rodape-formulario'] as $marca)
 exigirInterface(str_contains($hp,$marca),'Cadastro de pessoas: componente ausente '.$marca);
exigirInterface(str_contains($hp,'Pessoa &amp; Teste<br><small><em>(Fantasia teste — Apelido teste)</em></small>'),'Apresentação compacta do cadastro de pessoas divergente');
$hpLeitura=Cadastros::renderizar($pessoa,$emp,[]);
exigirInterface(!str_contains($hpLeitura,'data-janela='),'Pessoa: edição exposta sem autorização');
echo "Regressao de identificacao e classificacao de pessoas OK\n";

exigirInterface(str_contains(\Fulcrum\Modulos\Financeiro\Visoes\Painel::renderizar($d),'Data de referência: 02/12/2026'),'Data de referência deve seguir padrão brasileiro');
exigirInterface(str_contains($css,'.indicadores-visao-geral .indicador strong{font-size:18px'),'Tipografia compacta da visão geral ausente');

exigirInterface(str_contains($css,'.lateral nav .menu-raiz,.lateral nav .menu-sair button{font-size:12px;font-weight:400}'),'Tipografia principal do menu incorreta');
exigirInterface(str_contains($css,'.lateral nav .menu-rodape .menu-contexto small{font-size:12px;font-weight:400}'),'Tipografia secundária do menu incorreta');
exigirInterface(str_contains($entrada,"' empresa selecionada':' empresas selecionadas'"),'Concordância do contexto empresarial incorreta');

foreach(['indicadores-operacionais','indicador-operacional-linha','aria-hidden="true">›'] as $marca) exigirInterface(str_contains($entrada,$marca),'Indicador operacional: '.$marca);
foreach(['.indicador-operacional dt{font-size:12px','.indicador-operacional dd{margin:0;font-size:14px;font-weight:500','.indicadores-nota{font-size:11px'] as $marca) exigirInterface(str_contains($css,$marca),'Estilo operacional: '.$marca);
echo "Indicadores operacionais: padrao visual OK\n";

$seletor=\Fulcrum\Modulos\Financeiro\Visoes\SeletorPessoa::class;
$listaPessoas=[
 ['id'=>9,'nome'=>'Sócio & CI','documento'=>'52998224725','socio'=>1],
 ['id'=>10,'nome'=>'Sem classificação','apelido'=>'Outro nome'],
 ['id'=>11,'nome'=>'Fornecedor CI','fornecedor'=>1]
];
foreach(['DESPESA'=>'Beneficiário','RECEITA'=>'Pagador'] as $natureza=>$rotulo){
 $selecao=$seletor::renderizar($natureza,$listaPessoas,9);
 foreach([$rotulo,'name="pessoa_id" required','data-busca-pessoa','data-classificacao-pessoa','data-papeis="socio"','data-papeis=""','data-documento="52998224725" selected','Sócio &amp; CI','Outro nome','Fornecedor CI'] as $marca)
  exigirInterface(str_contains($selecao,$marca),'Seletor financeiro: '.$marca);
 exigirInterface(!str_contains($selecao,'name="classificacao"'),'Filtro visual não deve restringir o servidor');
}
$selecao=$seletor::renderizar('DESPESA',$listaPessoas,99);
exigirInterface(!str_contains($selecao,'value="99"')&&str_contains($selecao,'inativo ou indisponível'),'Pessoa original indisponível não pode ser selecionada');
echo "Seletor de pessoas nos titulos financeiros OK\n";

$camposTitulo=\Fulcrum\Modulos\Financeiro\Visoes\CamposTitulo::class;
$hoje=date('Y-m-d');
$datasTitulo=$camposTitulo::datas();
foreach(['Data de emissão','Data de competência','name="data_emissao" value="'.$hoje.'" required','name="data_competencia" value="'.$hoje.'" required'] as $marca)
 exigirInterface(str_contains($datasTitulo,$marca),'Data padrão do título: '.$marca);
$datasEditadas=$camposTitulo::datas('2026-11-15','2026-10-31');
exigirInterface(str_contains($datasEditadas,'name="data_emissao" value="2026-11-15"')&&str_contains($datasEditadas,'name="data_competencia" value="2026-10-31"'),'Edição deve preservar datas registradas');
foreach([1=>'Vencimento',2=>'Primeiro vencimento'] as $quantidade=>$rotulo){
 $venc=$camposTitulo::vencimento($quantidade);
 exigirInterface(str_contains($venc,'data-rotulo-vencimento>'.$rotulo.'</span>')&&str_contains($venc,'name="vencimento" required'),'Rotulo inicial de vencimento incorreto');
}
$rotasEdicao=file_get_contents(dirname(__DIR__).'/app/Modulos/Financeiro/Rotas/edicao.php');
exigirInterface(str_contains($financeiro,'CamposTitulo::datas()')&&str_contains($financeiro,'CamposTitulo::vencimento()'),'Inclusão manual deve usar campos comuns');
exigirInterface(str_contains($rotasEdicao,'CamposTitulo::datas((string)$t[\'data_emissao\'],(string)$t[\'data_competencia\'])')&&str_contains($rotasEdicao,'CamposTitulo::datas()')&&str_contains($rotasEdicao,'CamposTitulo::vencimento(2)'),'Edição, duplicação e reparcelamento devem compartilhar campos');
echo "Datas de emissão, competência e vencimento dos títulos OK\n";

$cf=\Fulcrum\Modulos\Financeiro\Servicos\CategoriasFinanceiras::class;
$cats=$cf::organizar([
 ['id'=>1,'empresa_id'=>7,'nome'=>'Administrativas','natureza'=>'DESPESA','tipo_categoria'=>'SINTETICA','categoria_pai_id'=>null,'ativa'=>1],
 ['id'=>2,'empresa_id'=>7,'nome'=>'Energia & água','natureza'=>'DESPESA','tipo_categoria'=>'ANALITICA','categoria_pai_id'=>1,'ativa'=>1],
 ['id'=>3,'empresa_id'=>7,'nome'=>'Vendas','natureza'=>'RECEITA','tipo_categoria'=>'ANALITICA','categoria_pai_id'=>null,'ativa'=>1],
]);
$hc=Cadastros::renderizar(['categorias_financeiras'=>$cats],$emp,$emp,['categorias_financeiras'=>['arvore'=>$cats,'total'=>3,'pagina'=>1,'limite'=>50]]);
foreach(['<th>Natureza</th>','<td>Receita</td>','<td>Despesa</td>','<td>Sintética</td>','<td>Analítica</td>','Administrativas / Energia &amp; água','name="categoria_pai_id"','data-natureza="DESPESA"','name="tipo_categoria"','name="natureza"'] as $marca)
 exigirInterface(str_contains($hc,$marca),'Interface de categoria ausente: '.$marca);
exigirInterface(!str_contains(Cadastros::renderizar(['categorias_financeiras'=>$cats],$emp,[]),'data-form-categoria'),'Edição de categoria exposta sem permissão');
echo "Interface da hierarquia financeira OK\n";
