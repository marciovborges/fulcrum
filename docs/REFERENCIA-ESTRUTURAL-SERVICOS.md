# Referência estrutural do catálogo de serviços

Análise de catálogo fornecido pelo responsável exclusivamente para referência de desenvolvimento. Proibida a importação nesta etapa. Não armazenar registros, códigos reais, nomes de usuários, preços reais ou observações originais no repositório ou fixtures.

## Requisitos
- Código interno textual de comprimento variável, preservar zeros iniciais e unicidade por empresa.
- Nome e descrição multilinha; separar descrição comercial de observações internas de custo e execução.
- Preço padrão zero permitido; distinguir preço negociado, cobertura contratual e gratuidade explícita na operação. Não inferir modalidade apenas pelo preço zero.
- Comissão não configurada distinta de zero explícito; avaliar compatibilidade com esquema existente e regras de herança antes de alterar.
- Unidade de cobrança, grupos, classificação opcional de complexidade e execução própria ou terceirizada.
- Auditoria de criação e alteração com usuário e timestamps, sem confiar em valores fornecidos pelo cliente HTTP.
- Composição opcional de custo estimado: materiais, mão de obra, energia, deslocamento, terceirização e outros. Permitir custo direto sem composição; evitar dupla contagem. Não gerar movimentos de estoque automaticamente pelo simples cadastro de custos. Margem estimada não equivale a lucro líquido.
- Preservar histórico de preços nos documentos comerciais; catálogo compartilhado com contratos e vendas.

## Prioridade
Concluir código, unidade, pesquisa, interface e integração contratual primeiro. Composição detalhada de custos e classificação avançada em incremento posterior, sem bloquear primeira versão. Testes exclusivamente sintéticos: códigos curtos/longos, zeros iniciais, comissão ausente/zero, descrição multilinha, preço negociado e serviço coberto por contrato. Nenhuma migração de dados reais autorizada.
