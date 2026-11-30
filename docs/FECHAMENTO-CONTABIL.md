# Fechamento contábil

Consulta por empresa e mês de competência, títulos de despesa não cancelados, sem duplicar parcelas. Indicadores de anexos ativos, notas fiscais e baixas não estornadas sem comprovante vinculado diretamente. Ausência de nota fiscal é alerta, não irregularidade.

## Exportações
- CSV UTF-8 com proteção contra fórmulas.
- ZIP com relação de despesas, manifesto JSON e documentos ativos, verificados por tamanho e SHA-256. Requer extensão PHP zip.
- Limites: 10 mil títulos, 50 MiB de anexos e mil arquivos por pacote ZIP.
- A consulta e as exportações exigem empresa autorizada e permissão financeiro.consultar.

## Homologação
Validar empresa não autorizada, competência inválida, títulos cancelados, múltiplas parcelas, anexos arquivados, baixas estornadas e integridade dos arquivos exportados. Os testes unitários de proteção CSV não substituem esses testes de integração.

Não congela fechamento nem envia ao contador. Regime de caixa, conferência e histórico permanecem pendentes. Requer migração 013 e homologação.
