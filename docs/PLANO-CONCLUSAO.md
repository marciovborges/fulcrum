# Plano de conclusão do Fulcrum

Referência inicial: 938b7c1, 285 commits à frente de main, PR #1 aberta. CI consultada: 46545873603, sucesso.

## Escopo
PHP 8.2 nativo, MySQL, SaaS multiempresa, Proventus externo, PDV online. Compras, offline e IA fora desta entrega. Emissão fiscal não implementada: avaliar requisitos antes de uso comercial.

## Ordem de entrega
1. Consolidar administração, permissões individuais e interfaces de estoque.
2. Vendas e PDV: cálculo, finalização atômica, idempotência, pagamentos, caixa, cancelamento compensatório e relatórios.
3. Integração entre módulos: autorização por empresa, auditoria, concorrência e regressão.
4. Importação GestãoClick com prévia, validação, reconciliação e ensaio em ambiente isolado.
5. Homologação, documentação, versão estável e integração da PR.

## Critérios obrigatórios
- Testes de cálculo, autorização direta, isolamento e rollback de transações.
- CI verde no SHA candidato e aceite funcional registrado.
- Ensaiar backup e restauração na infraestrutura alvo; não contornar barreira operacional de migrações.
- Não publicar, executar DDL em produção ou habilitar módulos sem aceite operacional.
- Não confundir merge com deploy. Manter PR aberta até os critérios aplicáveis serem satisfeitos.

## Primeiro incremento
Regressão monetária de vendas integrada à suíte. Próximo incremento: revisar serviços de rascunho e contratos transacionais de estoque e financeiro antes de implementar finalização.
