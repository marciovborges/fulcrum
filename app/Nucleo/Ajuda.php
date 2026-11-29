<?php
declare(strict_types=1);
namespace Fulcrum\Nucleo;
final class Ajuda {
 public const TEXTOS=[
 '/' => ['Visão geral','Selecione a organização e as empresas em visualização. Os indicadores refletem o contexto autorizado. Use o menu para acessar os módulos.'],
 '/login'=>['Acesso','Informe e-mail e senha. Se disponível, use a recuperação de senha. Nunca compartilhe credenciais.'],
 '/login/mfa'=>['Verificação em duas etapas','Informe o código do autenticador ou um código de recuperação de uso único.'],
 '/recuperar'=>['Recuperação','Informe o e-mail cadastrado. Se a recuperação estiver habilitada, siga as instruções recebidas.'],
 '/redefinir'=>['Redefinição','Escolha uma nova senha conforme as regras exibidas.'],
 '/minha-conta'=>['Minha conta','Altere a senha e gerencie a autenticação em duas etapas quando habilitada. Guarde códigos de recuperação em local seguro.'],
 '/administracao'=>['Administração','Use as seções para administrar usuários, organizações, empresas, perfis, permissões e vínculos conforme sua autorização.'],
 '/cadastros'=>['Cadastros','Selecione o tipo de cadastro no menu. Inclua ou edite pessoas, contas, categorias e centros de custo conforme suas permissões.'],
 '/financeiro'=>['Contas a pagar e receber','Cadastre títulos, informe competência, valor e parcelas. Gere a prévia editável antes de salvar. Registre baixas totais ou parciais e estornos. No cadastro e na baixa, é possível incluir um arquivo opcional PDF, JPEG ou PNG de até 10 MiB, com tipo e descrição. Se o anexo falhar, a operação financeira não será gravada. Outros anexos podem ser incluídos posteriormente. Edite ou reparcele conforme as restrições do histórico. Use o marcador de anexos para consultar documentos e o filtro para identificar pendências.'],
 '/financeiro/editar'=>['Editar título','Revise os dados do título ou reparcele o saldo elegível. Baixas existentes restringem alterações. Confira datas e valores antes de confirmar.'],
 '/financeiro/duplicar'=>['Duplicar título','Use os dados do título original como ponto de partida. Confira competência, vencimento e valor. Documentos e baixas não são copiados.'],
 '/financeiro/documentos'=>['Documentos financeiros','Selecione título, parcela, baixa ou estorno. Informe tipo e descrição e anexe PDF, JPEG ou PNG de até 10 MiB. Baixe, arquive ou restaure conforme sua autorização.'],
 '/financeiro/extrato'=>['Extrato financeiro','Selecione empresa, conta e período para consultar movimentações financeiras.'],
 '/financeiro/disponibilidades'=>['Disponibilidades','Consulte saldos, registre saldos iniciais e transferências entre contas da mesma empresa.'],
 '/financeiro/fluxo'=>['Fluxo de caixa','Consulte entradas e saídas realizadas e projeções de saldos pendentes por vencimento.'],
 '/financeiro/conciliacao'=>['Conciliação bancária','Selecione a conta e importe extrato CSV ou OFX compatível. Confira sugestões antes de conciliar; desfaça vínculos incorretos.'],
 '/financeiro/fechamento'=>['Fechamento contábil','Selecione empresa e mês de competência. Confira despesas não canceladas e alertas documentais. Exporte CSV ou ZIP com anexos ativos e manifesto. O ZIP admite até 50 MiB e mil documentos. A exportação não congela os dados nem certifica regularidade fiscal.'],
 '/comercial/contratos'=>['Contratos','Selecione a empresa. Consulte os indicadores da carteira: contratos vigentes ativos, suspensos, próximos do término em 30 dias, receita mensal nominal e projeção anual nominal. Os valores não representam recebimentos nem consideram proporcionalidade, inadimplência ou renovações futuras. Cadastre cliente, categoria de receita, vigência, primeira competência no dia 01, mensalidade e calendário. Cadastre feriados da empresa no calendário; alterações afetam somente cobranças futuras ainda não emitidas. A geração deve anteceder ou coincidir com o dia de vencimento. Reajustes valem a partir da competência informada, sem alterar cobranças existentes. Gere cobranças elegíveis manualmente conforme permissões ou processe em lote as competências com geração prevista no mês atual. O lote ignora contratos com histórico de suspensão desde a competência, para revisão manual, e não recupera meses anteriores indiscriminadamente. Cada emissão é independente; confira o resultado. A primeira competência não pode ser alterada após cadastro. Anexe um contrato assinado ou outro documento PDF, JPEG ou PNG de até 10 MiB no cadastro ou edição, com descrição obrigatória se houver arquivo. Falha no anexo reverte o cadastro ou edição. Suspenda ou reative contratos conforme a vigência. Encerramento e cancelamento são definitivos; informe motivo e confirme. Cobranças existentes permanecem intactas. Renove contratos ativos ou suspensos de prazo determinado, estendendo o término ou tornando a vigência indeterminada. Informe motivo, confirme e anexe opcionalmente o documento de renovação. A situação não muda e cobranças existentes permanecem intactas. Consulte históricos de renovações, situações e cobranças. A reativação não define automaticamente quais competências suspensas devem ser cobradas; revise antes de gerar. Na seção Documentos e anexos, inclua outros arquivos, baixe, arquive ou restaure conforme permissões.'],
 '/relatorios'=>['Relatórios','Consulte o resultado simplificado por competência. Use os filtros e as opções de exportação disponíveis.'],
 '/plataforma'=>['Plataforma SaaS','Administre organizações, planos e assinaturas conforme sua autorização.'],
 '/plataforma/provisionamento'=>['Provisionamento','Confira a configuração e identidade do banco da organização antes de disponibilizar o acesso.'],
 '/plataforma/auditoria'=>['Auditoria','Consulte registros administrativos disponíveis para acompanhar operações da plataforma.']
 ];
 public static function renderizar(string $titulo,?string $rota=null):string {
  $rota??=(string)parse_url($_SERVER['REQUEST_URI']??'/',PHP_URL_PATH);
  [$nome,$texto]=self::TEXTOS[$rota]??[$titulo,'Ajuda específica ainda não cadastrada. Consulte as instruções da tela ou contate o suporte.'];
  $e=static fn(string $v):string=>htmlspecialchars($v,ENT_QUOTES,'UTF-8');
  return '<div class="ajuda-contextual"><button type="button" class="ajuda-abrir" aria-haspopup="dialog" aria-controls="ajuda-tela" aria-label="Ajuda desta tela" title="Ajuda desta tela">?</button><dialog id="ajuda-tela" class="janela-sobreposta" aria-labelledby="ajuda-titulo"><header class="janela-sobreposta-cabecalho"><h3 id="ajuda-titulo">Ajuda — '.$e($nome).'</h3><button type="button" class="janela-fechar" aria-label="Fechar ajuda">×</button></header><section class="janela-sobreposta-corpo"><p>'.$e($texto).'</p></section><footer class="janela-sobreposta-rodape"><button type="button" class="janela-fechar">Fechar ajuda</button></footer></dialog></div>';
 }
}
