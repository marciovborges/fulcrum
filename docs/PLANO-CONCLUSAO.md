# Plano de conclusão do Fulcrum

Referência inicial: 938b7c1, 285 commits à frente de main, PR #1 aberta. CI consultada: 46545873603, sucesso.

## Escopo
PHP 8.2 nativo, MySQL, SaaS multiempresa, Proventus externo, PDV online. Compras, offline, IA e importação/migração de dados fora desta entrega. Preservar os recursos de importação existentes sem ampliar o escopo. Emissão fiscal não implementada: avaliar requisitos antes de uso comercial.

## Ordem de entrega
1. Consolidar administração, permissões individuais e interfaces de estoque.
2. Vendas e PDV: cálculo, finalização atômica, idempotência, pagamentos, caixa, cancelamento compensatório e relatórios.
3. Integração entre módulos: autorização por empresa, auditoria, concorrência e regressão.
4. Homologação, documentação, versão estável e integração da PR.

## Critérios obrigatórios
- Testes de cálculo, autorização direta, isolamento e rollback de transações.
- CI verde no SHA candidato e aceite funcional registrado.
- Ensaiar backup e restauração na infraestrutura alvo; não contornar barreira operacional de migrações.
- Não publicar, executar DDL em produção ou habilitar módulos sem aceite operacional.
- Não confundir merge com deploy. Manter PR aberta até os critérios aplicáveis serem satisfeitos.

## Primeiro incremento
Regressão monetária de vendas integrada à suíte. Próximo incremento: revisar serviços de rascunho e contratos transacionais de estoque e financeiro antes de implementar finalização.

## Revisão de escopo — 30/11/2026
A retirada da importação foi solicitada pelo responsável pelo projeto. O indicador estimado passou de 79% para 81% por rearranjo do escopo, não por entrega funcional. O marco comercial permanece aberto até validação da criação de contratos com serviços, ajustes globais e consulta do catálogo. Priorizar Vendas e PDV online após estabilização comercial. Percentuais são estimativas, não substituem critérios de aceite.

## Consolidação do PDV — 01/12/2026
Referência validada: 4c24724, 465 commits, CI 46566792791 aprovada. Implementados carrinho, identificação opcional, leitura de código, pagamentos mistos, troco, sessões de caixa, devoluções, parâmetros por empresa e comprovantes não fiscais. A CI não substitui teste de navegador ou equipamento. Antes do aceite, verificar leitor, impressão A4/58/80, atalhos, permissões, isolamento, pagamentos e cancelamentos, inclusive após fechamento de caixa. Manter a PR aberta e a barreira de migrações de produção. Próxima frente: consolidar administração e Proventus, revisar segurança, backup e restauração, e preparar candidato de homologação. Cartões de consumidor anônimo e emissão fiscal não devem ser anunciados como disponíveis.
