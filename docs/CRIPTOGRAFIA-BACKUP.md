# Criptografia de backups

Gerar chave de recuperação em computador confiável fora da hospedagem, com senha forte e cópia privada offline. Exportar somente chave pública e conferir fingerprint integral por canal confiável. Nunca enviar chave privada ou senha ao GitHub ou à hospedagem.

Usar diretório GPG dedicado privado na hospedagem, importar somente chave pública, verificar fingerprint e ausência de chaves secretas. Testar primeiro com arquivo sem dados reais; descriptografar localmente e comparar SHA256. Só depois integrar ao backup. Não excluir backups originais até testar restauração e cópia externa.

GPG 2.2.20 disponível no ambiente de homologação. RSA 3072 e AES256 propostos. A criptografia não substitui integridade, cópia externa, retenção e testes de recuperação.

## Cifragem de backup existente
Executar `bash scripts/backup_criptografar.sh backup_NOME` no repositório. Usa Bash pipefail, subchave pública fixada por fingerprint, verifica manifesto original e publica diretório cifrado com manifesto próprio em fulcrum_backups_cifrados. Não altera original nem ativa manutenção. Não executar simultaneamente com manipulação manual dos arquivos de origem. Não integrado ao Cron até homologação de recuperação. A chave expira em 27/11/2028; renovar antes dessa data e preservar chaves históricas. O manifesto externo não é assinatura digital.

## Integração agendada
O script backup_agendado.sh agora cifra exatamente o backup identificado na saída da execução corrente, após liberação da manutenção. SUCESSO somente após ambas as etapas; FALHA_BACKUP, FALHA_IDENTIFICACAO e FALHA_CRIPTOGRAFIA distinguem falhas. Originais preservados. Cron e cópia externa ainda pendentes. Não executar retenção ou manipulação manual concorrente.
