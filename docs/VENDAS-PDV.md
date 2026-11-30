# Vendas e Fulcrum PDV

Escopo online, mesmo repositório e núcleo do Fulcrum ERP. Compras e offline excluídos.
## Ciclo
RASCUNHO -> FINALIZADA ou CANCELADA. Cancelamento após finalização será operação compensatória auditada, nunca exclusão.
Produtos e serviços compartilham a venda; serviços não movimentam estoque. Preços são calculados no servidor e congelados nos itens. Cliente opcional para consumidor final, sempre vinculado à empresa quando informado.
## Integração
Finalização deve usar uma única transação no banco da organização para venda, baixa de estoque e financeiro. Não chamar serviços que confirmam transações independentes; extrair operações internas transacionais antes de habilitar finalização. Chave persistente por empresa impede reenvio. Bloquear empresa e itens em ordem determinística. Pagamentos mistos e caixa serão implementados em etapas posteriores.
## Entrega inicial
Estrutura de venda e itens, catálogo e cálculo monetário exato; sem rota pública nem ativação até testes. Permissões específicas de vendas e PDV, seleção de empresa e auditoria obrigatórias. Interface PDV independente, compartilhando autenticação e dados. Sem emissão fiscal nesta etapa; requisitos fiscais devem ser avaliados antes do uso comercial.
