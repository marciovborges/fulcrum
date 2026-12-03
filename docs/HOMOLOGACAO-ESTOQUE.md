# Homologação do estoque — Fulcrum ERP

Estado: candidata em preparação; não aprovada para produção.

## Pré-condições
- CI verde no commit candidato, inclusive integração MariaDB.
- Backup verificado e restauração em ambiente isolado.
- Migrações 017 e 018_estoque_operacoes registradas e identidade da organização conferida.
- ESTOQUE_HABILITADO=true somente na homologação inicialmente.
- Compras fora do escopo; nenhuma migração de compras.
- Proventus ativo implica menu Plataforma SaaS oculto.

## Roteiro de aceite
| Caso | Resultado esperado |
|---|---|
| Usuário somente consulta | Consulta funciona; operações não autorizadas são recusadas |
| Cadastro de grupos, unidades e locais | Dados válidos persistem; duplicidades recusadas |
| Produto e serviço | Cadastro, edição, vínculo empresarial e preço corretos |
| Pesquisa | Nome, referência, barras, ID e paginação corretos |
| Fornecedor e tabela de preços | Vínculos válidos, preço específico e retorno ao varejo |
| Entrada 10, saída 3 | Saldo 7 |
| Saída superior ao saldo | Recusada sem alteração quando negativo desabilitado |
| Transferência de 2 | Origem 5, destino 2, total conservado |
| Transferência entre empresas | Exige autorização em ambas |
| Estorno | Compensação única, histórico preservado |
| Inventário | Saldo esperado divergente recusa; lote é atômico |
| Reenvio de formulário | Mesmo identificador na empresa não repete movimento, inclusive em outra sessão |
| Histórico | Data, local, motivo, usuário e vínculos visíveis |
| Isolamento | Empresa não autorizada não lê nem altera dados |
| Menu | Ordem alfabética e ocultação SaaS preservadas |

## Critérios de liberação
Registrar commit, ambiente, data, executor e evidência de cada caso. Qualquer falha de integridade, isolamento ou duplicidade bloqueia a liberação. A proteção persistente foi implementada; validar reenvio e rollback na CI e em homologação. Operações com chaves distintas não são deduplicadas. Verificar desempenho com volume representativo. Não declarar aprovação sem resultados efetivos.

## Retorno
Desabilitar a interface por configuração se necessário. Não apagar movimentos nem executar rollback destrutivo de migração com dados. Usar backup e procedimento de recuperação previamente ensaiado.

## Evidência CI — 30/11/2026
Candidata: 2c927b685e87bd61b966df5a56b194edf9594357. Execuções 46537889422 e 46537881174 aprovadas. Job de integração 142268580511: migrações registradas, integração estoque OK, 5000 produtos sintéticos adicionais, posição 4,32 ms, pesquisa 5,34 ms. Medição pontual em MariaDB CI, não SLA de produção.

A candidata está aprovada na CI, mas não liberada para produção. O executor operacional ainda limita migrações a 016 fora da CI. Antes de habilitar 017/018 em produção, ensaiar backup/restauração e migração em instalação isolada da Hostinger, registrar aceite funcional e revisar a autorização operacional. Não contornar o limite nem aplicar SQL manualmente. Compras permanece excluído.
