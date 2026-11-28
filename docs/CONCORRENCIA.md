# Controle de concorrência — fase 1

O front controller mantém um bloqueio compartilhado em .requisicoes.lock até o fim da requisição PHP. A rota GET /saude não participa. Falha ao abrir ou adquirir o bloqueio resulta em HTTP 503. O marcador de manutenção é verificado novamente após aquisição.

Antes da primeira publicação, criar o arquivo privado de trava com touch e chmod 600, sem substituir seu inode. Nunca apagar, renomear ou restaurar esse arquivo enquanto houver processos ativos. Não incluir o arquivo em restauração de arquivos gerenciados.

Esta fase não modifica os scripts operacionais: a espera de dez segundos permanece até validar interoperabilidade web/CLI. Testar em homologação com manutenção inativa, bloqueio exclusivo CLI temporário e GET/POST HTTP 503; após liberar, GET login deve retornar 200. O teste não comprova ainda a drenagem de requisições web em andamento. Processos externos e saúde não são abrangidos. Não executar publicação simultânea ao teste.
