# Política de backup — proposta inicial

- Execução diária às 06:00 UTC (03:00 Bahia), após confirmação do fuso do Cron e ausência de escritores externos.
- Objetivos RPO 24h e RTO 8h, ainda não comprovados.
- Retenção proposta: 7 diários, 4 semanais, 12 mensais. Nenhuma exclusão automática autorizada.
- Criptografia assimétrica GPG proposta, chave privada mantida fora da hospedagem. Não cadastrar Cron definitivo antes de avaliar proteção dos dados, cota e recuperação.
- Cópia externa e restauração integral pendentes.
- Teste manual: sh scripts/backup_agendado.sh --confirmo-escritas-suspensas
- Consultar backup-agendado.status e backup-agendado.log no diretório privado fulcrum_backups. Status EM_ANDAMENTO persistente pode indicar interrupção abrupta; investigar. Falhas podem preservar manutenção. Não remover travas ou marcadores automaticamente.
- O script não atualiza Git, não exclui backups e não envia e-mail. Rotação de logs e alertas pendentes.
