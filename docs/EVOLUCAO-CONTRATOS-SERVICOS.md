# Evolução de contratos e serviços

Referência funcional: telas de contratos do GestãoClick fornecidas pelo responsável em 30/11/2026. Preservar identidade visual Fulcrum.

## Catálogo
Reutilizar estoque_servicos e estoque_grupos_servicos, sem duplicar cadastros. Expor acesso em Cadastros > Serviços, revisar permissões específicas e manter compatibilidade com vendas/PDV. Avaliar código de referência, unidade de cobrança e habilitação por canal. Serviços não movimentam estoque. Contratos devem poder selecionar serviços ativos da própria empresa independentemente da habilitação PDV.

## Contratos
Preservar recorrência, competência, proporcionalidade, reajustes, renovação, anexos e histórico existentes. Adicionar itens de serviço com descrição e preço congelados, quantidade e desconto; permitir múltiplos itens, acréscimos e descontos globais. Avaliar vendedor funcionário, canal configurável, observações e numeração por empresa. Manter contratos legados sem itens operacionais. Não alterar cobranças já geradas; mudanças futuras por revisão com vigência e auditoria.

## Pagamento
Distinguir mensalidade recorrente (repetir valor) de parcelamento de valor global (dividir valor, distribuir centavos exatamente). Exibir mensalidade e total previsto separadamente. Prever vencimentos, forma de pagamento, categoria e observação por cobrança. Distinguir competência de vencimento: cobrança após término pode ser legítima; alertar sem gerar competência fora da vigência. Não gerar títulos duplicados nem substituir automaticamente o motor recorrente existente.

## Entrega
1. Revisar interface e permissões do catálogo existente.
2. Migração aditiva para itens contratuais e testes de isolamento, valores e compatibilidade legada.
3. Interface de seleção de serviços e resumo financeiro.
4. Planejamento de cobranças e modalidades de pagamento, com testes de idempotência e integração financeira.
5. Homologação com contratos fictícios, inclusive mensalidade de 1500 por 12 meses, vencimento no mês seguinte e reajustes. Nenhum dado real das imagens deve ser incluído no repositório.

Não habilitar em produção antes de CI, migração homologada e validação operacional.
