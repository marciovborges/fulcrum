# Homologação comercial — roteiro pendente de execução
1. Em ambiente isolado, aplicar migrações 010–015 e verificar registro e identidade do banco.
2. Executar `sh tests/executar.sh` e validar PHP 8.2 e MariaDB.
3. Criar duas empresas de teste, usuários com permissões distintas e contratos de mês próprio/seguinte, proporcionais, suspensos e renovados. Verificar acesso cruzado negado, CSRF inválido, anexos inválidos, rollback e histórico.
4. Diagnosticar sem gravar; emitir lote duas vezes; confirmar unicidade, valores, feriados e ausência de emissão de suspensos. Testar cancelamento, baixa parcial e estorno. Comparar indicadores individuais e consolidados com SQL independente.
5. Verificar paginação, pesquisa, ajuda e downloads. Conferir manutenção e bloqueios concorrentes.
6. Executor lê configuração e código da aplicação instalada e usa sua trava estável; executar apenas --verificar até homologação. Não ativar Cron nem habilitar emissão em banco real antes da aprovação operacional.
Nenhum teste de integração executado nesta revisão. O teste novo cobre apenas formatação monetária.
