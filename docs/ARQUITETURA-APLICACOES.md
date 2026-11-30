# Arquitetura das aplicações Fulcrum

Decisão aprovada em 30/11/2026.

- Fulcrum ERP: gestão empresarial integrada.
- Fulcrum PDV: frente de caixa exclusivamente online, interface e acesso independentes.
- Fulcrum Core: serviços, autenticação, permissões, auditoria e infraestrutura compartilhados.
- Proventus: administração SaaS, com identidade própria.

Manter um único repositório Fulcrum, PHP 8.2 sem framework e MySQL, preservando isolamento por organização e autorização por empresa. Não duplicar cadastros ou saldos. A interface PDV deverá reutilizar os serviços de vendas, estoque e financeiro, com finalização transacional e proteção contra duplicidade. O subdomínio e o ponto de entrada independente serão configurados após validação de segurança e hospedagem. Não implementar operação offline.

A proposta visual aprovada prioriza busca por código de barras/nome, catálogo, carrinho, cliente, totalização e atalhos de teclado. Pagamentos combinados e integração financeira devem ser homologados antes de produção.

Ordem: estoque operacional, compras, vendas, interface independente PDV, integração e homologação. Esta decisão não implica implantação imediata nem alteração de infraestrutura.
