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

## Homologação antes da publicação
- [ ] CI aprovada no commit candidato.
- [ ] Conferir navegação e seleção ativa em todos os menus.
- [ ] Testar inclusão, edição, cancelamento, filtros e limpeza em cada cadastro.
- [ ] Testar perfis de leitura e edição, empresas distintas e ausência de autorização.
- [ ] Conferir retorno após gravação, mensagens, paginação, exportações e responsividade.
- [ ] Validar PDV, operações de estoque, contratos e lançamentos financeiros.
- [ ] Verificar escopo pendente de Produção e operações comerciais antes de declarar conclusão.
- [ ] Publicar somente em homologação, com backup e identificação do commit; obter aprovação antes de produção.
