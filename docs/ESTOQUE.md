# Controle de estoque — fundacao

Migracao 017 proposta: grupos, unidades e produtos por organização; locais, saldos e movimentos por empresa. Chaves compostas impedem referencias cruzadas entre empresas. Quantidades DECIMAL(18,4), sem float; saldo negativo parametrizado por empresa. Codigo unico por organização. Estoque minimo inicialmente por produto/empresa. Produtos classificados em revenda, consumo e uso interno; nao constitui controle patrimonial.

Proximas entregas: permissoes estoque.consultar e estoque.editar, cadastros e interface, movimentacao transacional com bloqueio de saldo e auditoria, estorno rastreavel, transferencias atomicas com identificador comum, inventario, custo medio e testes de concorrencia e isolamento. O esquema inicial nao implementa ainda custo, vinculo de transferencia ou estorno; estes exigem extensao antes de habilitar movimentos. Nao ativar rotas ou aplicar em producao ate homologacao. Executor comercial existente aceita somente 010–016; preparar procedimento especifico para 017 sem ampliar implicitamente o escopo do executor. Nenhuma integracao financeira automatica nesta etapa.

## Revisao do cadastro (30/11/2026)
Codigo exibido corresponde ao id autoincremento, sem edicao. Referencia e barras opcionais. Cadastro geral compartilhado na organização, sem empresa proprietária. Grupos e unidades também compartilhados. Edição dos auxiliares compartilhados restrita ao administrador da organização; locais permanecem por empresa. Associações comerciais por empresa em estoque_produtos_empresas, com FK de saldos e movimentos para a associação. Limites e preços por empresa. Peso em kg, dimensoes em metros. Saldo negativo bloqueado por padrao, configuravel por empresa. Sem dados de origem ou sementes de produtos. A migracao 017 ainda nao publicada foi revisada; se algum ambiente ja a executou, nao reaplicar sem reconciliacao.
Sete abas: Dados, Detalhes, Valores, Estoque, Fotos, Fiscal, Fornecedores. Fotos, fornecedores, variacoes, composicoes, conversao de unidades, multiplos precos, campos personalizados e regras fiscais ficam para etapas seguintes. Nenhuma emissao fiscal habilitada. Menu Itens separado de Estoque. Melhorias de formularios financeiros e dashboard ficam no backlog, sem alterar rotas homologadas.

## Politica de estoque negativo
Configuracao por empresa em estoque_configuracoes.permite_negativo; ausencia de registro equivale a false. O servico de movimentacao devera verificar a politica e o saldo sob bloqueio transacional, inclusive transferencias, vendas, OS e ajustes. Quantidade de movimento permanece estritamente positiva. Alteracao da politica exige permissao administrativa e auditoria. Desabilitar nao corrige saldos negativos existentes; entradas de regularizacao continuam permitidas, e novas reducoes que produzam ou agravem saldo negativo sao bloqueadas. Custo medio com saldo negativo requer politica explicita antes de ativar valorizacao. A configuracao ainda nao possui interface ou executor operacional; nao publicar antes dos testes.

## Movimentação inicial
Serviço Movimentos registra entradas, saídas e ajustes com motivo obrigatório, permissão estoque.movimentar, validação de produto vinculado e local ativo, saldo e histórico na mesma transação. A trava da empresa serializa movimentos e mudanças da política de saldo negativo; escolha conservadora inicial, sujeita a teste de concorrência e desempenho. Transferências e estornos não são aceitos por este serviço até implementação própria. Sem rotas operacionais ou valorização de estoque nesta entrega.

Transferências internas: Movimentos::transferir valida dois locais distintos da mesma empresa, bloqueia em ordem crescente e registra ambos os movimentos atomicamente. O par de IDs fica na auditoria; vínculo relacional e estorno de transferências ainda pendentes. Transferências entre empresas não estão habilitadas.

Vínculos relacionais de transferências e estornos adicionados à migração 017 ainda não publicada. Estorno individual compensatório preserva original, impede repetição e respeita saldo negativo; permite corrigir histórico mesmo de produto/local inativo. Transferências exigirão estorno conjunto próprio. Não aplicar sobre instalação que já tenha registrado 017 sem migração complementar.

Estorno integral de transferência interna: Movimentos::estornarTransferencia recebe o ID relacional retornado por transferir, gera par inverso vinculado, impede estorno repetido ou de compensação e respeita a política vigente. Mantém a trava por empresa. Testes específicos de integração ainda necessários.

Indicadores comerciais derivados por empresa: custo final exato, markup fator (preço/custo), markup percentual ((preço-custo)/custo), margem bruta ((preço-custo)/preço) e margem após comissão. Percentuais informativos arredondados a quatro casas com ponto flutuante; não usados para contabilização ou gravação de valores. Denominador zero retorna null. Não incluem tributos, despesas indiretas ou valorização contábil.

Inventário pontual por produto/local: contagem física não negativa, saldo esperado conferido sob trava, ajuste compensatório pela diferença e auditoria inclusive sem divergência. A comparação detecta divergência de saldo, não movimentações intermediárias que retornem ao mesmo saldo. Sessões de inventário em lote e controle por versão ainda pendentes.

Transferência física entre empresas da mesma organização: parâmetro opcional empresaDestino em transferir e estornarTransferencia, autorização nas duas empresas, vínculo prévio do produto, bloqueio das empresas em ordem crescente, política negativa da origem da saída. Não gera documento fiscal, lançamento financeiro ou transferência de propriedade; interface operacional permanece desabilitada até homologação e definição fiscal.

Consultas de posição por empresa, filtros de reposição/excesso/negativo/zero, detalhamento por local e histórico paginado com referências de estornos e transferências. Limite de 200 registros por página; saldo consolidado soma locais inclusive inativos para preservar visibilidade. Filtro negativo consolidado não identifica isoladamente locais negativos compensados por outros locais.

Fornecedores por produto e empresa: reutiliza pessoas com indicador fornecedor ativo, referência externa, último custo informado com seis casas, prazo em dias e inativação sem exclusão. O custo é informativo até integração com Compras. Migração 017 permanece restrita ao CI; não aplicar sobre instalação que já tenha registrado 017 sem migração complementar.

Inventário em lote: até 200 pares produto/local distintos por empresa, contagem não negativa, conferência de saldo esperado e transação única com reversão integral em caso de divergência. Inventário individual reutiliza o mesmo serviço. Ainda não há sessão persistente de contagem nem versão de saldo para detectar movimentos intermediários de efeito líquido zero.

Tabelas de preços por empresa, preços específicos por produto, inativação e auditoria. Ausência de preço específico utiliza o varejo; preço zero explícito não é ausência. A venda deverá preservar o preço praticado e validar permissões e elegibilidade no momento da confirmação. Ainda não há vigência, regras de quantidade ou interface. PDV exclusivamente online no escopo atual.

Cadastro inicial de serviços por empresa, código automático, descrição, preço, custo de referência, comissão, situação e disponibilidade no PDV. Não movimenta estoque. Catálogo inicialmente individual por empresa, sem compartilhamento, grupos, tabelas de preços de serviços ou regras fiscais; estes pontos serão avaliados na evolução comercial. Auditoria registra valores e situação, não o conteúdo da descrição.

Grupos de serviços por empresa, vínculo opcional, nome único, inativação sem excluir vínculos existentes. Grupo inativo não impede comercialização de serviços já vinculados, mas impede novas gravações com esse grupo. Migração 017 ainda em desenvolvimento.

Interface inicial de consulta de produtos, serviços e posição de estoque, com paginação, filtros, ajuda contextual e autorização por empresa. Protegida por ESTOQUE_HABILITADO=true (padrão false); ativar somente em homologação com migração 017 completa. Sem operações de escrita nesta etapa.

Cadastro inicial de serviços pela interface: empresa selecionada, nome, descrição, preço, custo, comissão e disponibilidade PDV. Código automático, serviço inicialmente ativo, sem grupo nesta etapa. POST protegido por CSRF, permissões e flag de homologação. Edição e grupos na interface permanecem pendentes.

A interface de serviços permite edição pelo código, alteração de situação e associação a grupos da mesma empresa. Grupos inativos vinculados são exibidos explicitamente e devem ser substituídos ou removidos antes de salvar. A gestão dos próprios grupos pela interface permanece pendente.

A seção grupos_servicos permite consultar, criar, editar e inativar grupos de serviços por empresa. Acesso pelo cadastro de serviços, com CSRF e permissões existentes. Não exclui grupos nem altera vínculos históricos.
