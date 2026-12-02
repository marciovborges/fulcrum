# Fulcrum UI 1.0

## Padrão para cadastros e consultas
- Priorizar a listagem; oferecer Novo registro somente quando autorizado.
- Usar Filtrar e Limpar filtros, preservando o contexto de empresa e seção.
- Formulários e filtros recolhidos por padrão; abrir quando necessário para edição ou seleção obrigatória. Formulários complexos podem usar os diálogos existentes.
- Usar `.ui-cadastro`, `.ui-acoes`, `.ui-acao`, `.ui-novo`, `.ui-painel` e `.ui-listagem` dos recursos compartilhados.
- Associar botões `data-ui-painel` a IDs únicos via `aria-controls`; `aria-expanded` acompanha o estado. `data-ui-aberto="true"` indica abertura inicial; `data-ui-fechar` fecha o painel.
- Pesquisa local: `data-ui-busca` aponta para a listagem via `aria-controls`; `data-ui-limpar` aponta para o campo. Informar quando a busca cobre somente os registros carregados. Para filtros de servidor, manter parâmetros autorizados e paginação.
- Manter ações de edição e confirmação de operações destrutivas, CSRF, validação no servidor e isolamento multiempresa. Ocultar um botão não substitui autorização.
- Menus e submenus em ordem alfabética, ícones somente no nível principal. Não criar links sem rota funcional.
- PDV e Dashboard preservam interfaces próprias. Relatórios adaptam o padrão às consultas e exportações.

## Consultas multiempresa
- Por padrão, listar todas as empresas autorizadas pelo servidor; exibir a coluna Empresa em registros empresariais.
- Filtro de empresa dentro de Filtrar, dispensado quando há apenas uma empresa autorizada.
- Inclusão com empresa explícita entre as autorizadas para edição; seleção automática somente quando houver uma única opção válida.
- Cadastros compartilhados pela organização não devem ser duplicados por empresa.
- Operações individuais, PDV e caixa mantêm empresa responsável explícita e autorização no servidor.
- Paginação deve preservar critérios e ordenação estável; a mensagem de filtro aplicado é informativa, não uma confirmação de autorização.
- Produção não possui implementação nesta branch e não integra a homologação visual das telas existentes.

## Regras complementares de navegação e consultas
- Listagens operacionais devem pesquisar no banco de dados, com paginação e contagem total quando aplicável. Não usar LIMIT fixo como teto de registros acessíveis. Consultas auxiliares e agregações podem ter limites justificados.
- Adotar 50 registros por página como padrão de referência, com ordenação determinística e preservação dos filtros. Exibir mensagem de ausência de registros dentro da tabela.
- Evitar atalhos redundantes para funcionalidades já presentes no menu lateral. Inclusões devem partir da listagem, não de submenus próprios.
- Transferências financeiras possuem consulta própria; não representam receita ou despesa.
- Usuários, Modelos de perfis e Auditoria administrativa possuem acessos distintos, condicionados à autorização administrativa.
- Relatórios devem reunir filtros, limpeza, exportação e impressão em barra compacta. Exportações devem respeitar os mesmos critérios e permissões da consulta.
- O contexto global de organização e empresas fica no menu lateral. Filtros locais não alteram esse contexto.
- A Visão geral apresenta indicadores financeiros e operacionais conforme permissões específicas. Não exibir dados de empresas fora do contexto autorizado; registrar falhas de módulos sem revelar detalhes internos.
- Indicadores de vendas usam vendas finalizadas no período de emissão; contratos próximos do término usam horizonte de 30 dias. Estoque mínimo considera saldo agregado por produto e empresa.
- Incidentes devem registrar referência, classe, arquivo, linha e códigos de banco quando disponíveis, sem mensagens SQL, credenciais ou dados pessoais.

## Homologação antes da publicação
- [ ] CI aprovada no commit candidato.
- [ ] Conferir navegação e seleção ativa em todos os menus.
- [ ] Testar inclusão, edição, cancelamento, filtros e limpeza em cada cadastro.
- [ ] Testar perfis de leitura e edição, empresas distintas e ausência de autorização.
- [ ] Conferir retorno após gravação, mensagens, paginação, exportações e responsividade.
- [ ] Validar PDV, operações de estoque, contratos e lançamentos financeiros.
- [ ] Verificar escopo pendente de Produção e operações comerciais antes de declarar conclusão.
- [ ] Publicar somente em homologação, com backup e identificação do commit; obter aprovação antes de produção.

## Formulários complexos: referência Contratos
- Utilizar página dedicada com seções de identificação, configuração financeira, serviços e documentação, sem repetir o título principal.
- Distribuir campos em três colunas no desktop, duas em telas intermediárias e uma em telas estreitas.
- Pesquisar serviços por nome ou código sem recarregar o formulário; preservar opções selecionadas e preços de referência.
- Adicionar/remover linhas progressivamente, respeitando o limite de dez linhas da rota contratual. Sem JavaScript, manter campos disponíveis para preenchimento.
- Permitir preço negociado, quantidade fracionária e desconto individual. Ajustes globais em reais ou percentual são mutuamente exclusivos por tipo; percentuais incidem sobre o subtotal após descontos individuais.
- Exibir mensalidade estimada com aritmética inteira e arredondamento de metade para cima; recalcular e autorizar no servidor. Mensalidade fixa obrigatória quando não houver itens.
- Manter upload opcional, tipos permitidos e validações existentes; não modificar documentos já armazenados.
- Homologar pesquisa, remoção, limite de linhas, alternância de ajustes, valores inválidos, mensalidade fixa, upload, responsividade e isolamento empresarial. Testes estruturais não substituem execução no navegador.
