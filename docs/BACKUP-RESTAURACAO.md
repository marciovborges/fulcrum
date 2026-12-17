# Backup e recuperação — política proposta

## Escopo
- Banco central: usuários, organizações, permissões, assinaturas, MFA e auditoria.
- Cada banco operacional: dados financeiros, identidade da organização, permissões e migrações.
- Código: commit exato, dependências instaladas ou lockfile, configuração de publicação.
- Segredos: .env, chave MFA e credenciais em cofre ou backup cifrado separado. Nunca no GitHub nem na raiz pública.

## Frequência proposta
Backup diário de todos os bancos; adicional antes de migrações. Retenção inicial de 7 diários, 4 semanais e 12 mensais, sujeita à capacidade e política de privacidade. Meta inicial RPO 24h e RTO 8h, não garantias. Manter cópia cifrada fora da hospedagem, com acesso restrito e teste trimestral de restauração.

## Hostinger
Confirmar disponibilidade de backups e exportação no hPanel. Exportar cada banco separadamente pelo phpMyAdmin ou ferramenta nativa. Para exportação CLI, quando disponível, usar mysqldump ou mariadb-dump com --single-transaction --quick e credenciais em arquivo privado de permissões restritas, nunca em argumentos. Verificar código de saída e incluir objetos adicionais se utilizados. Suspender escritas durante exportações coordenadas de central e operacionais; snapshots separados não são atomicamente consistentes. Registrar horário UTC, organização, banco, versão do código e migrações. Não copiar arquivos SQL para public_html.

## Integridade
Executar php scripts/verificar_backup.php /caminho/privado/backup.sql registrar após exportação bem-sucedida. Verificar com php scripts/verificar_backup.php /caminho/privado/backup.sql verificar. Guardar manifesto em armazenamento protegido; hash não autentica origem nem comprova consistência SQL.

## Restauração
1. Isolar ambiente de homologação e bloquear escritas. Preservar backup do estado atual.
2. Conferir identidade da organização, data, checksum, versão e disponibilidade da chave MFA correspondente.
3. Criar banco vazio separado e importar a cópia; não sobrescrever produção.
4. Conferir identidade_organizacao, migrações, contagens, totais financeiros, permissões e vínculos com usuários centrais. Não restaurar central indiscriminadamente para recuperar apenas um cliente.
5. Testar login, isolamento, saldos, baixas, estornos e conciliação. Revogar sessões e tokens de recuperação conforme plano de incidente; impedir envio de e-mails de teste.
6. Somente após aprovação, trocar configuração privada para banco restaurado em janela de manutenção; preservar banco anterior para retorno.
7. Registrar duração, perdas, responsável e resultado. Não considerar backup validado até restauração testada.

Automação de exportação, criptografia externa, retenção e agendamento dependem de recursos do plano Hostinger e ainda não foram configurados. Não há backup real executado por esta alteração.

## Evidência automatizada de recuperação

A CI 783 (commit 660652e) aprovou a exportação SQL, compactação gzip, importação em bancos isolados e comparação dos dumps do banco central e operacional de teste. A suíte também inclui cópia lógica de tabelas financeiras e validação da identidade organizacional. Essa evidência não equivale à restauração de dados reais na Hostinger nem à recuperação de um pacote GPG. Antes da liberação operacional, registrar teste de descriptografia fora da hospedagem, restauração isolada, verificação funcional, duração e responsável. Não ativar retenção destrutiva ou Cron sem homologação.
