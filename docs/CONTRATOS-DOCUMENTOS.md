# Documentos contratuais

Migração 012. Anexos múltiplos em PDF, JPEG e PNG, até 10 MiB cada. Conteúdo original em MEDIUMBLOB no banco da organização, sujeito a backup, sem exposição em diretório público. SHA-256 para integridade, não valida assinatura digital nem substitui antivírus.

A interface permite anexação opcional durante cadastro, edição e renovação, e anexação avulsa com arquivo e descrição obrigatórios. O serviço valida extensão, MIME, tamanho, nome e classificação. Listagem limitada a 200 documentos por contrato; arquivamento e restauração lógica são auditados. Consulta e obtenção exigem autorização no contexto empresarial.

Verificar fileinfo, upload_max_filesize, post_max_size, memory_limit e max_allowed_packet, além de restauração e limites de armazenamento. Homologar uploads reais e downloads antes de publicar em produção.
