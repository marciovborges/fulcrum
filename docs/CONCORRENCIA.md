# Controle de concorrência — fase 1

O front controller mantém um bloqueio compartilhado em .requisicoes.lock até o fim da requisição PHP. A rota GET /saude não participa. Falha ao abrir ou adquirir o bloqueio resulta em HTTP 503. O marcador de manutenção é verificado novamente após aquisição.

Antes da primeira publicação, criar o arquivo privado de trava com touch e chmod 600, sem substituir seu inode. Nunca apagar, renomear ou restaurar esse arquivo enquanto houver processos ativos. Não incluir o arquivo em restauração de arquivos gerenciados.

Esta fase não modifica os scripts operacionais: a espera de dez segundos permanece até validar interoperabilidade web/CLI. Testar em homologação com manutenção inativa, bloqueio exclusivo CLI temporário e GET/POST HTTP 503; após liberar, GET login deve retornar 200. O teste não comprova ainda a drenagem de requisições web em andamento. Processos externos e saúde não são abrangidos. Não executar publicação simultânea ao teste.

## Fase 2
Publicação e rollback adquirem LOCK_EX no descritor 9 após ativar manutenção, com limite de 120 segundos. A trava permanece até saída do script, inclusive durante backup e validação. Em falha mantém marcador. Recusa versões de retorno sem controle de concorrência. A verificação textual é uma proteção de compatibilidade, não prova semântica. Backup independente ainda não integrado. Saúde e processos externos não participam. Não remover arquivo de trava. A primeira publicação desta fase exige versão web da fase 1 já instalada.

## Backup independente
O comando público backup.sh usa a mesma trava administrativa de publicação e rollback, ativa manutenção, drena requisições e executa backup_interno.sh. Publicação e rollback chamam somente o script interno, sob travas já adquiridas. Nunca executar o script interno diretamente. Falhas preservam manutenção; manutenção manual preexistente é preservada. Arquivo de trava e marcador excluídos de novos arquivos tar. Atualizar repositório antes de iniciar qualquer operação, evitando atualização de scripts durante execução. Tarefas externas devem estar suspensas. Cron ainda não autorizado/configurado.
