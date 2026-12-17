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

## Plano acelerado — 01/12/2026
Base consultada: d3979529d0384eaf31c52111232d6de8a5274bef; PR #1 com 505 commits; CI 705 (46570742889) concluída com sucesso.

Executar blocos maiores, sem ampliar escopo:
- A: administração, permissões e Proventus; validar provisionamento, revogação, usuário master e isolamento.
- B: consolidar catálogo, estoque, vendas e PDV; validar transações, estornos, pagamentos e caixa.
- C: revisar autorização direta, concorrência, auditoria e integração entre módulos.
- D: regressão, documentação atualizada, backup e restauração isolada.
- E: homologação funcional e operacional na infraestrutura alvo, incluindo equipamentos do PDV.
- F: fixar SHA candidato, confirmar CI, registrar aceite e integrar PR. Publicação é etapa separada.

Estimativa gerencial preliminar: 90%; não representa medição automática ou aceite. Metas indicativas A–F: 93%, 95%, 97%, 98%, 99%, 100%. Não contabilizar documentação isolada como conclusão funcional. Importação e offline permanecem fora do escopo. Não executar DDL ou deploy em produção nesta etapa.

## Encerramento da revisão principal do bloco B
Referência 518268078c228bd0a90f99290a1e697b0bb69fc7, CI 744 (46576524108) aprovada. Regressões de sessão inferida, devolução fracionada, rollback financeiro e datas de referência dos indicadores aprovadas. Meta gerencial indicativa: 95%, sem aceite operacional. Bloco C: revisar autorização direta, sessões, revogação, concorrência e auditoria. Permanecem pendentes homologação de navegador/equipamentos, restauração isolada e aceite do candidato. Não executar deploy ou merge nesta etapa.

## Encerramento da revisão principal do bloco C
Fulcrum 091d2ea, CI 767 (46580570215); Proventus 5c63dea, CI 92 (46580585802), ambas aprovadas. Revisões de sessão, CSRF, revogação de seleção, identidade do banco, auditoria do painel e ordem de bloqueios; testes concorrentes de baixas e assinaturas aprovados. Meta gerencial indicativa 97%, não certificação de segurança nem teste de carga. Revisão operacional de permissões, navegador, equipamentos e restauração permanece obrigatória. Iniciar bloco D: integridade de backup, regressão e documentação. Sem merge, deploy ou DDL em produção.

## Preparação do candidato à homologação — bloco D

CI 783 (660652e) confirmou regressão e restauração SQL integral dos bancos central e operacional de teste. CI 785 confirmou a atualização documental. O commit f7f66d0 adiciona ensaio GPG com chave descartável, ainda sujeito à confirmação da CI. Antes de fixar o candidato, exigir CI verde nos dois repositórios, registrar SHAs exatos, migrações aplicáveis, configuração e flags, e matriz de aceitação operacional. Homologação deve usar ambiente isolado, sem e-mails reais, com teste de primeiro acesso, permissões, multiempresa, financeiro, contratos, estoque, PDV, impressão e recuperação. Não confundir ensaio GPG descartável com recuperação do pacote real. Não realizar merge, deploy, DDL de produção ou retenção destrutiva nesta etapa.

## Encerramento da revisão principal do bloco D — marco estimado 98%

Referências para homologação: Fulcrum 1f8bc2d2aa095f5396ea79fa010fa84b3ed66e89 (CI 789, execução 46582203944) e Proventus 5c63deadc3c47185a2558d274514959a2fe06a19 (CI 92, execução 46580585802). Confirmadas as etapas de restauração SQL integral e ensaio GPG descartável no Fulcrum. Inicia-se o bloco E com matriz de aceitação, confirmação de configuração, versões e migrações em ambiente isolado. As referências são candidatas técnicas, não autorização de implantação. Permanecem pendentes homologação no navegador, equipamentos PDV, recuperação real na Hostinger, entrega segura do convite e validação operacional conjunta. Sem merge, deploy ou DDL de produção. Percentual é estimativa de planejamento, não medição de cobertura.

### E.1 — Conferência de configuração

Executar `php scripts/diagnostico.php ID` para cada organização no ambiente isolado. Conferir PHP 8.2, extensões, conexão central, identidade operacional e registro de migrações. Comparar localmente a configuração central dos dois aplicativos e a chave MFA sem divulgar valores. Confirmar HTTPS e SESSAO_SEGURA=true, APP_DEBUG=false, APP_URL correto, recuperação e SMTP de teste, PROVENTUS_HABILITADO e permissões individuais conforme cenário. Não habilitar flags nem executar migrações em produção nesta conferência. Registrar resultados e SHA dos dois aplicativos.
