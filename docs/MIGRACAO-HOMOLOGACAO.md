# Migração integrada de homologação

Exclusivamente para fulcrum_app_teste e proventus_app_teste, organização 1, bancos locais *_fulcrum_core_t e *_fulcrum_cli_t. Não utilizar em produção. O executor comercial de produção continua limitado.

## Pré-condições
- Fixar os SHAs aprovados de ambos os repositórios e instalar os candidatos privados e os pontos de entrada públicos correspondentes, verificando que apontam para os diretórios de teste.
- Confirmar que os usuários SQL possuem somente privilégios nos bancos de teste. Não divulgar SHOW GRANTS ou credenciais.
- Suspender cron, CLI e quaisquer outros escritores, inclusive integrações externas. Verificar que a rota de saúde não realiza escritas.
- Validar configuração compartilhada, MFA, recuperação e destinatários de e-mail controlados.
- Ensaiar restauração dos dois bancos em destinos descartáveis isolados antes de autorizar DDL.

## Operação
A partir do diretório privado fulcrum_app_teste, executar primeiro php scripts/migrar_homologacao.php --verificar.
O orquestrador aceita --confirmo-processos-cli-suspensos seguido de --preparar (backup sem DDL) ou --aplicar (backup novo, DDL e diagnóstico sob as mesmas travas).
Não executar --aplicar antes de cumprir as pré-condições e aprovar a CI do candidato. O modo preparar mantém os sinalizadores; após revisão e antes de iniciar uma nova operação, liberar a manutenção somente se nenhuma DDL ocorreu e não houver outra operação ativa.
Não apagar ou substituir arquivos .requisicoes.lock ou .homologacao.lock.

## Falhas e aceitação
Qualquer falha após a ativação da manutenção exige revisão manual. Se existir .migracao_homologacao_iniciada, não repetir a DDL. Conferir histórico, logs e backup, restaurar em ambiente isolado e definir recuperação antes de remover o marcador. A DDL não é atomicamente reversível.
Os backups ficam em fulcrum_backups_teste, com acesso privado; não publicar nem enviar sem criptografia.
Após sucesso, verificar ausência de pendências, diagnósticos, pontos de entrada e roteiro ACEITACAO-OPERACIONAL.md. A liberação dos sinalizadores é manual e exige ausência de execução concorrente. Aprovação da CI não substitui homologação real nem ensaio de restauração.
