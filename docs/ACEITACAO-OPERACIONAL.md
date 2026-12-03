# Aceitação operacional — Fulcrum e Proventus

Código candidato para o ensaio conjunto: [Fulcrum `79a1588`](https://github.com/marciovborges/fulcrum/commit/79a15883d5767cb60df3e410a5e5dc0b7e6c2084), com [CI 1283 aprovada](https://github.com/marciovborges/fulcrum/actions/runs/47039420723), e [Proventus `54e6feb`](https://github.com/marciovborges/proventus/commit/54e6feb8c05edcbc097d1a0bf1696720782924cc), com [CI 94 aprovada](https://github.com/marciovborges/proventus/actions/runs/46584820695). A dupla ainda precisa passar pelo ensaio conjunto na Hostinger. Conferir os SHAs instalados antes de registrar evidências.

## Evidências automatizadas

| Área | Evidência na CI | Limite |
|---|---|---|
| SaaS | Convite simulado, ativação, suspensão, reativação, quotas | Fluxo conjunto real pendente |
| Financeiro | Baixas, estornos, concorrência, fechamento e isolamento | Conferência visual pendente |
| Contratos | Emissão idempotente, renovação antecipada com reversão em caso de erro e reajuste seletivo | Conferência visual pendente |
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
| E07a | Faturar contrato recorrente duas vezes na mesma competência | Apenas uma cobrança | Pendente |
| E07b | Renovar contrato antecipado com valor de R$ 100,01 dividido em duas parcelas | R$ 50,01 e R$ 50,00 no Contas a Receber a partir da competência seguinte ao término anterior. Parcelas originais preservadas. Um plano que ultrapasse o novo término é recusado e preserva a vigência anterior. | Pendente |
| E07c | Simular e confirmar reajuste de 5% a partir da competência indicada em contrato com parcelas futuras, vencidas, parcialmente pagas, quitadas e canceladas | Prévia lista somente parcelas elegíveis e o impacto total. Uma parcela elegível de R$ 1.000,00 passa a R$ 1.050,00. As demais mantêm seus valores. A mesma confirmação reapresentada é recusada e a auditoria registra os valores anterior e novo. | Pendente |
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

## Complemento E13 — validação do pacote operacional

CI 822, execução 46584325199, commit 37a117ed286807744959e0d2e81c6a2a3721a47b: 15 cenários aprovados (um pacote válido e 14 inválidos). O script scripts/backup_validar.sh é chamado antes da publicação e da cifragem. Executar em homologação com bash scripts/backup_validar.sh /caminho/do/pacote, sem extrair ou modificar o pacote. A listagem TAR e os hashes não autenticam a origem nem garantem extração segura; recuperar somente pacote de origem confiável em ambiente isolado, conferir caminhos e tipos de entradas antes de extrair, nunca como root. Confirmar recuperação de ambos os aplicativos e bancos, incluindo configuração do Proventus, que não integra automaticamente o TAR de arquivos do Fulcrum. Registrar evidência sem segredos. A aprovação da CI não autoriza ativar cron, apagar backups ou implantar em produção.

## Execução consolidada na Hostinger — E01

A CI do Fulcrum inclui diagnóstico com fixtures, validação de pacotes, migrações e restauração de bancos descartáveis. E01 precisa rodar com a configuração efetiva da hospedagem. Para bancos de teste com migrações pendentes, conferir o inventário e seguir [Migração integrada de homologação](MIGRACAO-HOMOLOGACAO.md), que separa verificação, preparação de backup e aplicação.

1. Identificar diretórios privados de homologação dos dois aplicativos, separados da produção, e confirmar os SHAs com git -C DIRETORIO rev-parse HEAD quando houver checkout Git. Não atualizar instalações existentes automaticamente.
2. Confirmar PHP CLI 8.2+, dependências e configuração isolada. Usar bancos de teste e organização já registrada para E01; a organização nova do E02 será criada posteriormente. Não copiar segredos para logs ou conversas.
3. Executar, substituindo os três parâmetros pelos valores reais:

```sh
sh /CAMINHO/FULCRUM/scripts/homologacao_diagnostico.sh /CAMINHO/FULCRUM /CAMINHO/PROVENTUS ID_ORGANIZACAO
printf 'Codigo de saida: %s\n' "$?"
```

O diagnóstico não aplica migrações. Código 0 indica verificações aprovadas, 1 indica falha, 2 indica parâmetros inválidos. Se houver falha, registrar apenas os nomes e resultados das verificações e interromper o avanço. Não contornar controles de migração. A comparação de configuração usa o ambiente CLI efetivo e não comprova identidade física do servidor nem configuração do PHP web; confirmar ambos na hospedagem. Usuários SQL podem ser distintos.
4. Após E01 aprovado, executar E02–E13 na ordem da matriz, com dados fictícios e evidências. Não publicar nem integrar branches antes da aceitação.

O desenvolvimento fica congelado para homologação, exceto correções justificadas por falhas verificadas. Importação, PDV offline e expansão de escopo permanecem fora da entrega.
