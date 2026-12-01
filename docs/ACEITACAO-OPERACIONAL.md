# Aceitação operacional — Fulcrum e Proventus

Referências verificadas: Fulcrum fb9a0e6 (CI 798, execução 46582885017); Proventus 5c63dea (CI 92, execução 46580585802). Não constituem autorização de produção.

## Evidências automatizadas

| Área | Evidência na CI | Limite |
|---|---|---|
| SaaS | Convite simulado, ativação, suspensão, reativação, quotas | Fluxo conjunto real pendente |
| Financeiro | Baixas, estornos, concorrência, fechamento e isolamento | Conferência visual pendente |
| Contratos | Emissão idempotente, concorrência, indicadores consolidados | Conferência visual pendente |
| Estoque | Transferência e estorno entre empresas | Operação no navegador pendente |
| Vendas | Finalização, rollback, pagamentos e cancelamento | Operação no navegador pendente |
| PDV | Caixa, suprimento, sangria, troco, devolução e fechamento | Leitor, impressora e atalhos pendentes |
| Segurança | Permissões, revogação, isolamento, auditoria | Sessões reais pendentes |
| Backup | Dump e restauração SQL; GPG descartável | Recuperação real pendente |

## Sessão única de homologação

Usar exclusivamente ambiente isolado, dados fictícios, e-mail de teste, sem emissão fiscal. Registrar SHA, data, responsável, resultado e evidência de cada item. Não registrar senhas, tokens ou chaves.

| ID | Ação | Resultado esperado | Resultado |
|---|---|---|---|
| E01 | Executar diagnóstico por organização | Todos os requisitos OK | Pendente |
| E02 | Criar organização inativa, plano, assinatura, master e empresa no Proventus | Ativação bloqueada até completar requisitos | Pendente |
| E03 | Ativar organização e consumir convite no Fulcrum | Login permitido, token não reutilizável | Pendente |
| E04 | Criar operador, atribuir perfil e exceção individual | Permissões efetivas corretas, limite respeitado | Pendente |
| E05 | Alternar empresas e revogar vínculo em outra sessão | Sem acesso cruzado, revogação imediata | Pendente |
| E06 | Lançar título, parcelar, baixar parcialmente, estornar | Saldos e relatórios coerentes | Pendente |
| E07 | Faturar contrato duas vezes na mesma competência | Apenas uma cobrança | Pendente |
| E08 | Transferir estoque e estornar | Saldos de origem e destino recompostos | Pendente |
| E09 | Abrir caixa, vender com pagamentos mistos, cancelar e fechar | Estoque, financeiro e caixa coerentes | Pendente |
| E10 | Testar leitor, atalhos e impressão A4/58/80 conforme equipamento disponível | Comprovante não fiscal legível | Pendente |
| E11 | Conferir relatórios individuais e consolidados | Totais e filtros corretos | Pendente |
| E12 | Suspender e reativar assinatura pelo Proventus | Acesso bloqueado e restabelecido | Pendente |
| E13 | Recuperar pacote criptografado em ambiente isolado | Integridade, identidade, dados e tempo registrados | Pendente |

## Critérios de saída

Todos os itens aplicáveis aprovados; exceções documentadas e aceitas explicitamente; nenhuma falha crítica aberta; CI verde nos SHAs finais de ambos os repositórios; plano de reversão e backup confirmados. Não executar merge, deploy, migração produtiva ou retenção destrutiva sem autorização.

## Preparação de implantação e reversão

A CI 803 (Fulcrum 8cd33de) aprovou também os totais monetários exatos do relatório por competência. Os indicadores contratuais já calculam MRR e ARR em DECIMAL no banco; não é necessário convertê-los para float.

Antes de qualquer implantação autorizada: registrar os SHAs instalados e candidatos de ambos os aplicativos, inventário de bancos e migrações, configuração sem segredos, janela de manutenção, responsável e critérios de interrupção. Confirmar backup íntegro e recuperação isolada, suspender escritas nos dois aplicativos e drenar requisições antes de alterações estruturais. Aplicar apenas migrações previstas e verificadas, validar identidade e diagnóstico, testar primeiro acesso, isolamento e operações essenciais antes de reabrir escritas.

Se falhar antes de mudanças estruturais, retornar ao código anterior somente após confirmar compatibilidade. Se houver mudanças estruturais, não presumir que reverter código seja suficiente: manter manutenção, preservar o estado afetado, avaliar compatibilidade e restaurar em bancos isolados quando necessário. Não sobrescrever bancos ativos nem reabrir escritas sem decisão explícita do responsável. Registrar perda potencial de dados e tempo de recuperação. Nenhuma dessas ações foi executada em produção nesta revisão.

### Complemento E10 — impressão

A4 possui tamanho de página explícito. Para térmicas, selecionar papel de 58 ou 80 mm no driver e no diálogo do navegador; o CSS ajusta a largura útil para 48 ou 70 mm, respectivamente, sem impor altura fixa. Conferir ausência de corte, legibilidade de valores, descontos e identificação, aviso não fiscal, cancelamento do diálogo e bloqueio de pop-up. Testar venda com vários itens e descrição longa. O fechamento da janela após impressão depende do evento afterprint do navegador. Não considerar impressão física aprovada pela CI.
