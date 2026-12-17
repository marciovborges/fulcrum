# Gestão de contratos — 0.10.0 (em desenvolvimento)
Requisitos aprovados: mensalidade fixa, geração automática em dia definido por contrato, competência do próprio mês ou anterior ao mês da cobrança, vigência determinada ou indeterminada, proporcionalidade opcional, vencimento no próximo dia útil, integração contas a receber. Boleto e NFS-e futuros.
A migração 010 é aditiva e restrita ao banco da organização. Valores versionados por competência; vínculo único contrato/competência com título financeiro. Cancelar título não libera automaticamente nova cobrança. Calendário por empresa exige cadastro dos feriados aplicáveis; não presume feriados ausentes. Dias 29–31 limitados ao último dia do mês antes de ajuste útil. Proporcionalidade por dias corridos inclusivos, arredondamento em centavos. Geração não pode ser posterior ao vencimento. Primeira competência explícita evita duplicar GestãoClick.
Não aplicar migrações nem ativar Cron antes da homologação integrada.

## Modalidades de cobrança

- Recorrente: geração por competência, inclusive para contratos de prazo indeterminado.
- Antecipada: exige término definido; gera títulos individuais ao salvar, com divisão do total ou repetição do valor base e personalização do plano.

## Integração financeira e manutenção

O contrato é a origem dos dados estruturais. Os vínculos em contratos_cobrancas e contratos_parcelas permanecem após cancelamento. Alterações de valores e vencimentos e cancelamentos são realizados pelo módulo Comercial, em transação com os títulos e parcelas financeiras. Para parcelas antecipadas também há manutenção de forma de pagamento, categoria e centro de custo. O valor comercial original não é automaticamente reescrito por manutenção individual.

A edição, o reparcelamento e o cancelamento direto no Financeiro são bloqueados para títulos contratuais, inclusive para administradores. A consulta financeira oferece acesso ao contrato de origem. Recebimentos integrais, parciais sucessivos e estornos continuam disponíveis conforme as permissões financeiras. O saldo considera o principal recebido líquido de estornos, não juros ou multas.

A manutenção individual exige comercial.editar, comercial.cobrar e financeiro.editar, empresa autorizada e ativa, motivo e auditoria. Qualquer histórico de baixa, inclusive estornada, impede alteração estrutural e cancelamento individual. Encerramento ou cancelamento do contrato não cancela automaticamente títulos emitidos. Competência cancelada não é reemitida automaticamente.

## Validação e publicação

A CI com PHP 8.2 e MariaDB descartável aprovou os cenários de manutenção antecipada, proteção da origem, baixas sucessivas, estornos, manutenção recorrente e não reemissão (commit 6d1bf83). Isso não substitui a homologação visual e funcional na Hostinger. Antes de publicar: confirmar CI do candidato, verificar migrações, preservar configurações, realizar backup verificável e validar em homologação. Não atualizar produção nesta etapa.

## Parcelamento de contratos existentes

Acesse **Contratos → Gestão**, abra o contrato e selecione **Gerar cobranças em lote**. Informe o primeiro vencimento, intervalo, distribuição e forma de pagamento. Confira a prévia, personalize valores, vencimentos, formas de pagamento e observações, preservando o total, e confirme.

A operação exige contrato ativo com prazo determinado e permissões comercial.editar, comercial.cobrar e financeiro.editar. Cobranças anteriores consecutivas são preservadas, inclusive canceladas; apenas competências restantes são geradas. Havendo histórico, utilize repetição do valor vigente. Lacunas e reajustes futuros impedem a conversão até revisão. A conversão e a geração financeira são atômicas; uma falha reverte ambas. A cobrança recorrente automática deixa de emitir novos títulos para o contrato convertido. A manutenção de cobranças históricas continua disponível no contrato, respeitando o histórico de baixas. Recebimentos integrais, parciais e estornos continuam no Contas a Receber.

## Gestão unificada e contratos indeterminados

Em Contratos → Gestão → Abrir contrato, utilize as abas Dados gerais, Serviços, Cobranças, Documentos e Histórico. Usuários sem permissão de edição consultam os dados na mesma tela.

Na aba Cobranças, contratos recorrentes ativos sem término permitem gerar lotes de 1 a 120 cobranças, repetindo o valor vigente. A próxima competência é calculada a partir do histórico individual e em lote. A confirmação preserva a modalidade recorrente e a vigência indeterminada. Lotes posteriores exigem nova prévia. Históricos com lacunas e reajustes futuros exigem revisão. A competência permanece mensal, mesmo quando o intervalo de vencimentos é personalizado.

Em Dados gerais, alterações de término em contratos recorrentes admitem motivo opcional e não podem excluir competências faturadas ou valores registrados. A primeira competência pode ser corrigida antes de cobranças e reajustes, com atualização do valor inicial e auditoria. Contratos antecipados seguem as regras de renovação. Reajustes recorrentes não podem atingir competências já faturadas individualmente ou em lote.

## Consulta da carteira

Na Gestão de contratos, a coluna Cliente utiliza o padrão compartilhado com o Cadastro de Pessoas, Contas a Pagar e Contas a Receber: nome/razão social na primeira linha; nome fantasia e apelido distintos e disponíveis na segunda, entre parênteses, em itálico. A pesquisa da carteira contempla os três campos, além do número e da descrição do contrato.

A coluna Parcelas indica se existem parcelas vinculadas ao contrato e informa a quantidade registrada. Para a modalidade recorrente, também identifica as cobranças emitidas por competência. A indicação é de geração, não de pagamento, quitação ou completude de um plano; os vínculos históricos permanecem mesmo após cancelamentos. A consulta respeita a empresa autorizada e não cria ou modifica registros.
