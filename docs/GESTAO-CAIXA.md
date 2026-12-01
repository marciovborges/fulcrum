# Gestão de caixa do PDV

## Operação
Em Vendas > Gestão de caixa, selecione a empresa e uma conta CAIXA ativa. Informe o dinheiro contado na abertura. O saldo inicial operacional não cria lançamento financeiro. Registre suprimentos e sangrias com conta de contrapartida da mesma empresa; a transferência e o movimento são atômicos. Confira o dinheiro e confirme o encerramento.

## Conferência
O saldo físico considera abertura, recebimentos em dinheiro líquidos de troco, suprimentos, sangrias e devoluções. PIX, cartões e vendas a prazo são valores comerciais, não dinheiro físico nem confirmação de liquidação bancária. O demonstrativo é preservado no fechamento (migração 035); sessões anteriores podem não possuir detalhamento.

## Cancelamentos
Devoluções em dinheiro de sessões encerradas exigem sessão atual do operador na mesma conta, saldo suficiente e data corrente. O operador confirma a devolução efetiva antes do cancelamento. O sistema não executa reembolso externo automaticamente. Estornos avulsos de transferências vinculadas são bloqueados.

## Configuração e homologação
PDV_CAIXA_OBRIGATORIO=true exige sessão para pagamentos do PDV registrados pelo serviço de pagamentos. Por padrão permanece desativado. Pagamentos mistos usam a sessão do dinheiro quando identificável; pagamentos exclusivamente eletrônicos exigem sessão única quando a configuração está ativa. Na finalização com pagamentos do PDV, selecione explicitamente a sessão quando houver várias abertas. A sessão deve pertencer ao operador e à empresa, estar aberta e corresponder à conta dos pagamentos em dinheiro. A repetição com sessão divergente é rejeitada. Não habilitar em produção antes de homologar migrações, permissões, interface e recuperação de backup.

## Roteiro de aceite
- Abrir caixa, tentar abertura duplicada e testar operador sem permissão.
- Vender com dinheiro e troco, PIX e pagamento misto.
- Registrar suprimento e sangria; verificar contrapartida e bloqueio de excesso.
- Fechar com divergência e conferir demonstrativo.
- Reabrir, devolver venda anterior e verificar preservação do histórico.
- Abrir duas sessões, escolher uma para PIX e testar rejeição de sessão encerrada ou incompatível.
- Verificar isolamento entre empresas e bloqueio de estorno avulso.

## Comprovante comercial
Na venda finalizada, utilize Imprimir comprovante. A impressão usa os itens e pagamentos originais registrados, não os preços atuais do catálogo. O documento é não fiscal e não comprova a liquidação de parcelas. Testar impressão, bloqueio de pop-ups, caracteres acentuados, troco e ausência do botão em vendas canceladas ou em rascunho. A emissão fiscal permanece fora deste incremento.

## Parâmetros e impressão térmica
Configure local de estoque e categoria de receita padrão por empresa. Confirme que os valores são pré-selecionados no PDV, permanecem editáveis e não aparecem em outra empresa. Para imprimir, escolha A4, térmica 80 mm ou térmica 58 mm. Configure também o tamanho do papel no driver da impressora; a aplicação não altera o driver. Verifique margens, legibilidade, itens longos, descontos e troco em equipamento real.
