# Modelo financeiro 0.4.0 — proposta inicial
Título representa obrigação ou direito; parcela representa vencimento; baixa representa liquidação. Valores em DECIMAL, nunca float. Natureza define entrada ou saída. Valor de caixa = principal + juros + multa - desconto; estorno inverte o efeito. Saldo da parcela = valor menos principal líquido de estornos. Serviço futuro deve bloquear parcela com FOR UPDATE, validar soma das parcelas, natureza da categoria, vínculos ativos, saldo disponível para baixa e identidade integral do estorno; proibir estorno de estorno. Não editar ou excluir baixas. As chaves compostas impedem vínculos entre empresas no mesmo banco. Transferências, saldo inicial e conciliação ainda não modelados; não apresentar saldo bancário completo a partir desta estrutura. Migração 004 depende de 003 e não deve ser aplicada antes de homologação. Não há interface nem serviços financeiros nesta entrega.


## Atualização — participantes dos títulos financeiros

Nos lançamentos manuais, tanto o Beneficiário (Contas a Pagar) quanto o Pagador (Contas a Receber)
podem ser qualquer pessoa ativa da empresa autorizada, independentemente do papel cadastral,
inclusive sem classificação. O seletor permite pesquisa por nome, nome fantasia, apelido e
CPF/CNPJ, e filtro opcional por classificação. A regra vale também na edição e duplicação manual.
A seleção é revalidada no servidor sob bloqueio transacional. As categorias mantêm a natureza
financeira e o vínculo com a empresa; permissões, baixas e proteção de origem mantêm-se.
As integrações de contratos e vendas continuam exigindo cliente ativo, e o vínculo de fornecedor
no estoque não foi alterado. A migração 041 deve ser aplicada em homologação antes da liberação
do novo código, segundo os procedimentos de backup e manutenção existentes.


## Datas dos títulos manuais

A data de emissão representa a formalização da obrigação ou do direito, e a data de competência
representa o período econômico correspondente. As duas são inicialmente preenchidas com a data
atual do ambiente nos formulários de inclusão e duplicação, e permanecem editáveis. Na edição,
são exibidas as datas efetivamente registradas. Para parcelamentos regulares, o rótulo é
Vencimento quando houver uma parcela, ou Primeiro vencimento quando houver várias. Nos prazos
negociados, Data-base é a referência à qual os prazos em dias serão somados. No modo de datas
individuais, cada parcela possui sua própria data e o campo de data-base é ocultado.
Nenhuma dessas melhorias altera o cálculo, as regras de autorização ou os registros existentes.

## Hierarquia de categorias financeiras

Os seletores exibem o caminho da categoria analítica. O cadastro distingue natureza
(Receita/Despesa) e tipo (Sintética/Analítica). O relatório gerencial por competência
permite filtrar uma categoria, incluindo todos os descendentes; os subtotais sintéticos
são apresentados separadamente para não duplicar os totais. O CSV conserva as linhas
analíticas e apresenta seus caminhos completos. Categorias inativas permanecem
disponíveis à consulta histórica. A hierarquia atual é aplicada aos períodos anteriores.
