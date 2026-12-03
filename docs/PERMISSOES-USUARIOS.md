# Matriz de permissões de usuários
Requisito solicitado em 30/11/2026, inspirado na tela de permissões do GestãoClick.
Administração > Usuários > Permissões: selecionar empresa autorizada, apresentar módulos em ordem alfabética, cartões responsivos com ações individuais, seleção total/parcial por módulo, liberar/bloquear todas e salvar explicitamente.
Preservar perfis existentes e distinguir permissões herdadas de concessões individuais. Proposta técnica: exceções individuais por usuário/empresa/permissão, com estados HERDAR, PERMITIR, NEGAR; negar explicitamente prevalece sobre perfil. Não alterar perfis compartilhados ao editar um usuário. Não conceder acesso a empresa sem vínculo ativo. Administração de organização e plataforma permanece separada e não é concedida por esta matriz.
Inventariar permissões reais do servidor antes de exibir ações; não apresentar controles fictícios nem ampliar acesso por simples mudança de interface. Novas permissões de Vendas e PDV somente conforme serviços implementados. Validar CSRF, autorização administrativa, escopo de organização e empresa, auditoria, revogação imediata, concorrência e proteção contra perda de acesso administrativo. Testar herança, negação, isolamento e acesso direto às rotas. Sem IA nesta entrega.
Implementação em etapas: catálogo de permissões, modelo de exceções e resolução central, testes, rota administrativa e interface. Não ativar em produção antes da homologação.

## Cobranças contratuais
A permissão `comercial.cobrar` integra o catálogo de perfis e exceções individuais. Gerar cobranças é uma autorização distinta de consultar ou editar contratos. A negativa individual prevalece sobre a herança; restaurar HERDAR recupera a autorização do perfil, quando existente. Revisar os perfis de vendedores e operadores financeiros antes da ativação em produção.

## Auditoria de alterações
A gravação de perfis registra as permissões adicionadas e removidas, preservando autorizações externas ao catálogo. Exceções individuais registram usuário alvo, empresa, autorização e estados anterior e posterior. Regravar uma exceção sem alteração não gera novo evento. A auditoria não registra senhas.

A consulta em Cadastros > Usuários > Auditoria administrativa é exclusiva do master da organização. Exibe eventos de perfis, exceções e vínculos da base da organização, com filtros por operação, ID do responsável e período, em páginas de até 100 registros. Não consulta a auditoria central da plataforma. Os filtros por ID de empresa e usuário afetado podem ser combinados com os demais filtros e são preservados na paginação. Zero desativa cada filtro. Eventos sem identificação correspondente, como alterações de perfis compartilhados, não aparecem quando esses filtros são utilizados. Registros históricos de vinculação em formato de lista continuam consultáveis. A interface informa quando não há resultados.

A alteração de perfil registra um resumo e um evento por autorização adicionada ou removida, na mesma transação, para respeitar o limite de 500 caracteres da coluna de detalhes. Os testes de integração verificam acesso indevido, organização não autorizada, filtros inválidos, transições e paginação por cursor.

## Revogação de vínculo empresarial
Revogar o acesso a uma empresa desativa o vínculo e remove os perfis e exceções individuais daquela empresa, na mesma transação. Um novo vínculo exige seleção explícita de perfis e não restaura exceções antigas. A inativação temporária do usuário na organização permanece uma operação distinta. A auditoria registra as quantidades de perfis e exceções removidos.

As alterações de exceções individuais adquirem primeiro o bloqueio da organização no banco central e depois o bloqueio do vínculo no banco operacional, seguindo a ordem da revogação de vínculos. Isso serializa essas operações administrativas; não constitui uma transação distribuída nem interrompe requisições operacionais já iniciadas.
