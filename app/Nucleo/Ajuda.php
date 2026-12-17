<?php
declare(strict_types=1);
namespace Fulcrum\Nucleo;
final class Ajuda {
 public const TEXTOS=[
 '/cadastros/usuarios'=>['Usuários',[
  ['Plano e vagas','Confira o limite contratado e as vagas disponíveis. O cadastro e a reativação dependem da disponibilidade. Nunca compartilhe senhas.'],
  ['Modelos de perfis','Use Gerenciar modelos de perfis para criar ou editar permissões reutilizáveis. Alterações afetam os usuários que herdam o perfil; exceções individuais permanecem.'],
  ['Empresas e perfis','Selecione Empresas e perfis no usuário operacional. Atribua os perfis por empresa e salve. Revogar acesso desativa o vínculo sem excluir o usuário.'],
  ['Permissões individuais','Quando habilitadas, escolha Herdar, Permitir ou Negar para cada operação. Liberar todas, Bloquear todas e Restaurar perfil afetam o catálogo da empresa selecionada. Confira a empresa e o usuário antes de confirmar.'],
  ['Segurança','A inativação restringe o acesso à organização. O Master não pode ser inativado por esta tela. Revise os perfis e permissões antes de reativar vínculos.']
 ]],
 '/estoque/grupos-servicos'=>['Grupos de serviços','Selecione a empresa, informe o nome e a situação do grupo. Grupos inativos não podem ser selecionados em novos cadastros.'],
 '/estoque/servicos'=>['Cadastro de serviço','Informe nome, preço, custo, comissão e disponibilidade no PDV. Confira a empresa antes de cadastrar.'],
 '/cadastros/formas-pagamento'=>['Formas de pagamento','Selecione a empresa, informe nome, modalidade, conta financeira e situação. Inative registros que não devem ser utilizados em novas vendas.'],
 '/vendas/caixas'=>['Gestão de caixa','Abra a sessão com o saldo contado. Registre suprimentos e sangrias indicando a conta de contrapartida. Confira dinheiro físico separadamente dos pagamentos eletrônicos. Encerre informando o saldo contado; o demonstrativo registra diferenças. Devoluções em dinheiro de vendas de sessões encerradas exigem sessão aberta compatível e saldo suficiente.'],
 '/vendas'=>['Vendas e PDV','Selecione a empresa e inicie uma venda. No PDV, identifique o consumidor se necessário, use F2 para leitura de código de barras e F4 para pagamentos. Confira quantidades, descontos autorizados, local, categoria e total. Informe uma ou mais formas de pagamento; o botão Restante completa o saldo da linha. Após finalizar, imprima o comprovante não fiscal em A4, 58 ou 80 mm. Para impressora térmica, selecione também a largura correspondente no diálogo de impressão. Se a janela não abrir, permita pop-ups deste site. Cancelamentos exigem permissões e confirmação das devoluções quando aplicável.'],
 '/estoque/consulta'=>['Itens e estoque','Selecione a empresa autorizada. Consulte produtos, serviços ou posição de estoque pelo menu. Na posição, filtre saldos negativos, zerados, abaixo do mínimo ou acima do máximo. Os saldos somam todos os locais da empresa. Use Próxima página para continuar. Na lista de serviços, usuários autorizados podem cadastrar e editar serviços, alterar sua situação e selecionar grupos. Use Gerenciar grupos de serviços para cadastrar ou editar os grupos da empresa.'],
 '/' => ['Visão geral','Selecione a organização e as empresas em visualização. Os indicadores refletem o contexto autorizado. Use o menu para acessar os módulos.'],
 '/login'=>['Acesso','Informe e-mail e senha. Se disponível, use a recuperação de senha. Nunca compartilhe credenciais.'],
 '/login/mfa'=>['Verificação em duas etapas','Informe o código do autenticador ou um código de recuperação de uso único.'],
 '/ativar'=>['Primeiro acesso','Informe o token recebido por canal seguro e defina sua senha. O convite expira em 30 minutos e pode ser utilizado uma única vez. Não compartilhe o token.'],
 '/recuperar'=>['Recuperação','Informe o e-mail cadastrado. Se a recuperação estiver habilitada, siga as instruções recebidas.'],
 '/redefinir/formulario'=>['Redefinir senha',[
   ['Nova senha','Informe uma nova senha com no mínimo 12 bytes e repita-a no campo de confirmação. Após a redefinição, entre novamente com a nova senha.'],
   ['Segurança','Se o link tiver expirado, solicite outra recuperação. Nunca compartilhe o link ou a senha.']
  ]],
 '/redefinir'=>['Redefinição','Escolha uma nova senha conforme as regras exibidas.'],
 '/minha-conta'=>['Minha conta','Atualize nome e e-mail mediante confirmação de identidade. Entre novamente após salvar. Altere a senha e gerencie a autenticação em duas etapas quando habilitada. Guarde códigos de recuperação em local seguro.'],
 '/administracao'=>['Administração','Use as seções para administrar usuários, organizações, empresas, perfis, permissões e vínculos conforme sua autorização. Use o ícone de edição na linha do registro para alterar nome ou e-mail, conforme o cadastro. Nas empresas, use o ícone de situação e confirme a alteração na janela sobreposta. Para atribuir permissões e criar vínculos, consulte os identificadores nas tabelas antes de preencher os formulários. Selecione explicitamente a situação da empresa e a condição de administrador; confira os vínculos antes de salvar.'],
 '/cadastros'=>['Cadastros','Selecione o tipo de cadastro no menu. Inclua pessoas, contas, categorias e centros de custo conforme suas permissões. Uma pessoa pode acumular as classificações Cliente, Fornecedor, Funcionário e Sócio; o tipo física/jurídica é independente. Nas categorias financeiras, escolha Receita ou Despesa, tipo sintética (agrupadora) ou analítica (lançamentos) e, se necessário, uma superior. A listagem mostra o caminho completo e permite filtrar por natureza e tipo. Use os ícones de edição e alteração de situação para abrir janelas próprias; confirme antes de inativar ou reativar.'],
 '/financeiro'=>['Contas a pagar e receber',[
   ['Cadastro de títulos','Cadastre títulos e informe valor e parcelas. Data de emissão identifica a formalização da obrigação; data de competência identifica o período econômico. Ambas iniciam com a data atual e podem ser alteradas. Vencimento indica a parcela única; primeiro vencimento, a primeira parcela dos modos regulares; data-base, a referência dos prazos negociados. Em datas individuais, informe cada vencimento e valor. Em Contas a Pagar, selecione o beneficiário; em Contas a Receber, o pagador. Todas as pessoas ativas da empresa são elegíveis, inclusive funcionários, sócios e pessoas sem classificação. Pesquise por nome, apelido, nome fantasia ou CPF/CNPJ e, opcionalmente, filtre por classificação. Gere a prévia editável antes de salvar.'],
   ['Baixas e documentos','Registre baixas totais ou parciais e estornos. No cadastro e na baixa, é possível incluir um arquivo opcional PDF, JPEG ou PNG de até 10 MiB, com tipo e descrição. Se o anexo falhar, a operação financeira não será gravada. Outros anexos podem ser incluídos posteriormente.'],
   ['Edição e consulta','Edite ou reparcele conforme as restrições do histórico. Use os ícones individuais de documentos, edição, duplicação, baixa, cancelamento e estorno conforme a situação e suas permissões. Os formulários de operação abrem em janelas próprias. Use o filtro para identificar pendências.'],
   ['Origem contratual','Títulos vinculados a contratos exibem a origem e acesso ao contrato. Alterações estruturais, reparcelamento e cancelamento devem ser realizados no módulo de Contratos. Baixas integrais, parciais sucessivas e estornos permanecem disponíveis conforme permissões.']
  ]],
 '/financeiro/editar'=>['Editar título','Revise os dados do título ou reparcele o saldo elegível. Baixas existentes restringem alterações. Títulos contratuais devem ser mantidos no contrato de origem. As datas de emissão e competência do título são preservadas ao abrir a edição. No reparcelamento, confira as datas, os valores e o modo antes de confirmar.'],
 '/financeiro/duplicar'=>['Duplicar título','Use os dados do título original como ponto de partida. As datas de emissão e competência começam com a data atual. Confira essas datas, a quantidade de parcelas, o vencimento e o valor. Documentos e baixas não são copiados.'],
 '/financeiro/documentos'=>['Documentos financeiros','Selecione título, parcela, baixa ou estorno. Informe tipo e descrição e anexe PDF, JPEG ou PNG de até 10 MiB. Baixe documentos pelo ícone correspondente. Para arquivar ou restaurar, confirme a operação na janela sobreposta, conforme sua autorização.'],
 '/financeiro/extrato'=>['Extrato financeiro','Selecione empresa, conta e período para consultar movimentações financeiras.'],
 '/financeiro/disponibilidades'=>['Disponibilidades','Consulte saldos e registre saldos iniciais das contas autorizadas.'],
 '/financeiro/transferencias'=>['Transferências financeiras','Consulte transferências entre contas da mesma empresa, filtre por período e empresa e registre ou estorne operações quando autorizado. O estorno exige confirmação.'],
 '/financeiro/fluxo'=>['Fluxo de caixa','Consulte entradas e saídas realizadas e projeções de saldos pendentes por vencimento.'],
 '/financeiro/conciliacao'=>['Conciliação bancária','Selecione a conta e importe extrato CSV ou OFX compatível. Confira as sugestões nas tabelas. Use os ícones para confirmar correspondências ou desfazer vínculos incorretos; revise os dados na janela sobreposta antes de confirmar.'],
 '/financeiro/fechamento'=>['Fechamento contábil',[
   ['Consulta','Selecione empresa e mês de competência. Confira despesas não canceladas e alertas documentais.'],
   ['Exportação e limites','Exporte CSV ou ZIP com anexos ativos e manifesto. O ZIP admite até 50 MiB e mil documentos.'],
   ['Indicadores','Sem anexos significa ausência de documentos ativos no título. Sem nota fiscal identificada é um alerta de revisão, não uma irregularidade. Baixas sem comprovante específico considera baixas não estornadas sem comprovante ativo vinculado diretamente.'],
   ['Conferência','Abra os anexos de cada título para revisar os documentos. O manifesto JSON do ZIP identifica os arquivos e seus hashes SHA-256. A consulta admite até 10 mil títulos.'],
   ['Atenção','A consulta utiliza competência, não regime de caixa. A exportação não congela os dados, não envia arquivos ao contador nem certifica regularidade fiscal.']
  ]],
 '/comercial/contratos'=>['Contratos',[
   ['Consulta e contexto','Selecione a empresa ou Consolide empresas selecionadas para consultar totais das empresas autorizadas. A cobertura financeira pode ser menor que a comercial e é informada na tela. Operações de escrita permanecem individuais.'],
   ['Carteira e navegação','Pesquise por número, descrição ou cliente e filtre por situação. A carteira apresenta 20 contratos por página; abra um contrato para acessar seus históricos, documentos e operações. As ações coletivas ficam na carteira; no contrato aberto, use as abas. O término de contratos recorrentes pode ser alterado em Dados gerais; contratos antecipados seguem a renovação.'],
   ['Indicadores comerciais e financeiros','Consulte os indicadores da carteira: contratos vigentes ativos, suspensos, próximos do término em 30 dias, receita mensal nominal e projeção anual nominal. Com permissão financeira de consulta, veja saldo principal em aberto, principal vencido e parcelas vencidas, descontadas baixas e estornos, além dos títulos não cancelados emitidos por competência nos últimos 12 meses. A série representa a posição atual dos títulos, não um histórico congelado. Os valores nominais de MRR e ARR não representam recebimentos nem consideram proporcionalidade, inadimplência ou renovações futuras.'],
   ['Cadastro e calendário','Cadastre cliente, categoria de receita, vigência, primeira competência no dia 01, mensalidade e calendário. Cadastre feriados da empresa no calendário; alterações afetam somente cobranças futuras ainda não emitidas. A geração deve anteceder ou coincidir com o dia de vencimento.'],
   ['Reajustes e emissão de cobranças','Na modalidade recorrente, reajustes valem a partir da competência informada, sem alterar cobranças existentes. Gere cobranças elegíveis manualmente conforme permissões ou processe em lote as competências com geração prevista no mês atual. O lote ignora contratos com histórico de suspensão desde a competência, para revisão manual, e não recupera meses anteriores indiscriminadamente. Cada emissão é independente; confira o resultado.'],
   ['Diagnóstico e limites','Use Diagnosticar cobranças do mês para consultar, sem emitir, vínculos existentes, pendências de calendário, suspensões para revisão e falhas. A elegibilidade financeira definitiva é validada na emissão. Limite de mil contratos ativos. A primeira competência pode ser corrigida em contrato recorrente sem cobranças nem reajustes. Alterações de término admitem motivo opcional e preservam competências faturadas.'],
   ['Documentos no cadastro e edição','Anexe um contrato assinado ou outro documento PDF, JPEG ou PNG de até 10 MiB no cadastro ou edição, com descrição obrigatória se houver arquivo. Falha no anexo reverte o cadastro ou edição.'],
   ['Situação contratual','Suspenda ou reative contratos conforme a vigência. Encerramento e cancelamento são definitivos; informe motivo e confirme. Cobranças existentes permanecem intactas.'],
   ['Renovação e históricos','Renove contratos ativos ou suspensos de prazo determinado, estendendo o término ou, na modalidade recorrente, tornando a vigência indeterminada. Informe motivo, confirme e anexe opcionalmente o documento de renovação. A situação não muda e cobranças existentes permanecem intactas. Consulte históricos de renovações, situações e cobranças. A reativação não define automaticamente quais competências suspensas devem ser cobradas; revise antes de gerar.'],
   ['Gerenciamento de documentos','Na seção Documentos e anexos, inclua outros arquivos, baixe, arquive ou restaure conforme permissões.'],
   ['Pagamento e parcelas','Escolha cobrança recorrente por competência ou geração antecipada ao salvar. A antecipada exige término definido. Informe quantidade, primeiro vencimento, intervalo e forma de pagamento; divida o total ou repita o valor base. Confira e personalize a prévia antes de salvar.'],
   ['Integração com Contas a Receber','Os títulos permanecem vinculados ao contrato. Altere valores e vencimentos ou cancele cobranças pelo contrato, não diretamente no Financeiro. Nas parcelas antecipadas também é possível alterar forma de pagamento, categoria e centro de custo. Informe o motivo; qualquer histórico de baixa impede manutenção estrutural.'],
   ['Recebimentos e estornos','Realize baixas integrais ou parciais sucessivas e estornos no Financeiro. O saldo principal é refletido no contrato. Cancelar uma cobrança não elimina seu histórico nem permite reemissão automática.'],
   ['Gerar cobranças em lote de contrato existente','Acesse Contratos → Gestão, abra um contrato ativo, acesse a aba Cobranças e selecione Gerar cobranças em lote. Para prazo indeterminado, informe de 1 a 120 cobranças, repetindo o valor vigente; novos lotes continuam na próxima competência disponível, sem alterar a vigência. Para prazo determinado, confira as competências restantes, informe o primeiro vencimento e a forma de pagamento, personalize a prévia e confirme. Cobranças anteriores permanecem vinculadas; com histórico, utilize repetição do valor vigente. Lacunas e reajustes futuros exigem revisão. Se a prévia ficar desatualizada, gere outra.'],
   ['Renovação e reajuste antecipados','Na modalidade antecipada, renove com novo término definido e plano de parcelas. O reajuste antecipado exige prévia e confirmação e exclui parcelas vencidas, canceladas ou com histórico de baixa.']
  ]],
 '/relatorios'=>['Relatórios','Consulte o resultado simplificado por competência. Filtre por empresa e categoria (incluindo descendentes). Subtotais sintéticos não são adicionados aos totais; o CSV exporta as linhas analíticas com o caminho completo.'],
 '/plataforma'=>['Plataforma SaaS','Administre organizações, planos e assinaturas conforme sua autorização.'],
 '/plataforma/provisionamento'=>['Provisionamento','Confira a configuração e identidade do banco da organização antes de disponibilizar o acesso.'],
 '/plataforma/auditoria'=>['Auditoria','Consulte registros administrativos disponíveis para acompanhar operações da plataforma.']
 ];
 public static function renderizar(string $titulo,?string $rota=null):string {
  $rota??=(string)parse_url($_SERVER['REQUEST_URI']??'/',PHP_URL_PATH);
  [$nome,$texto]=self::TEXTOS[$rota]??[$titulo,'Ajuda específica ainda não cadastrada. Consulte as instruções da tela ou contate o suporte.'];
  $e=static fn(string $v):string=>htmlspecialchars($v,ENT_QUOTES,'UTF-8');
  if($rota==='/comercial/contratos'){
   $secao=$_GET['secao']??'consulta';
   $secoes=[
    'novo'=>['Novo contrato',[$texto[3],$texto[10],$texto[6]]],
    'comerciais'=>['Indicadores comerciais',[['Carteira','Selecione uma empresa ou consolide as empresas autorizadas. Consulte contratos ativos vigentes, suspensos, próximos do término e receitas nominais mensais e anuais. Valores nominais não representam recebimentos.']]],
    'financeiros'=>['Indicadores financeiros',[['Cobertura','Selecione uma empresa ou consolide empresas com autorização comercial e financeira.'],['Valores','Consulte principal em aberto, vencido e títulos não cancelados por competência nos últimos 12 meses. A série reflete a posição atual, não um histórico congelado.']]],
    'feriados'=>['Feriados',[['Calendário','Selecione a empresa. Cadastre data e descrição ou remova um feriado pelo ícone de ação, confirmando na janela. Alterações afetam somente cobranças futuras ainda não emitidas.']]]
   ];
   if(is_string($secao)&&isset($secoes[$secao]))[$nome,$texto]=$secoes[$secao];
   else $texto=array_intersect_key($texto,array_flip([0,1,4,5,6,7,8,9,10,11,12,13]));
  }
  $corpo='';
  if(is_array($texto)){
   foreach($texto as [$secao,$paragrafo]){
    $corpo.='<section class="ajuda-secao"><h4>'.$e($secao).'</h4><p>'.$e($paragrafo).'</p></section>';
   }
  }else{
   $corpo='<p>'.$e($texto).'</p>';
  }
  return '<div class="ajuda-contextual"><button type="button" class="ajuda-abrir" aria-haspopup="dialog" aria-controls="ajuda-tela" aria-label="Ajuda desta tela" title="Ajuda desta tela">?</button><dialog id="ajuda-tela" class="janela-sobreposta" aria-labelledby="ajuda-titulo"><header class="janela-sobreposta-cabecalho"><h3 id="ajuda-titulo">Ajuda — '.$e($nome).'</h3><button type="button" class="janela-fechar" aria-label="Fechar ajuda">×</button></header><section class="janela-sobreposta-corpo ajuda-texto">'.$corpo.'</section><footer class="janela-sobreposta-rodape"><button type="button" class="janela-fechar">Fechar ajuda</button></footer></dialog></div>';
 }
}
