# Candidata à homologação comercial

Base validada: 1be7dc1, execuções 46314197594 e 46314193506. PHP 8.2, MariaDB 11.8, testes unitários, concorrência, permissões, migrações com dados fictícios e barreira de manutenção. Alteração posterior preserva registros históricos de publicação sem sobrescrita. Confirmar CI do HEAD antes de usar.

## Critérios de entrada
- Repositório limpo, branch desenvolvimento/core-0.1.0, commit aprovado.
- Backup integral verificável e restauração ensaiada em bancos isolados, nunca sobre bancos ativos.
- Conferir identidade e histórico de cada organização. Suspender cron e demais escritores externos.
- Ensaiar a atualização 010–015 sobre cópia da instalação anterior. Conferir contagens, valores, documentos e vínculos.

## Procedimento na Hostinger
No diretório ~/domains/mxminformatica.com.br/fulcrum_repositorio, conferir git status e git rev-parse HEAD. Não trocar de commit se houver registro de migração pendente.
Executar sh scripts/migrar_comercial.sh --verificar 1. Para cada organização existente, repetir com seu identificador. Não presumir que só exista uma organização.
Após critérios de entrada, executar sh scripts/migrar_comercial.sh --confirmo-manutencao ID para cada organização. Em falha, parar, preservar manutenção e backup anterior ao DDL; não reaplicar SQL parcialmente executado.
Executar sh scripts/publicar.sh --verificar e sh scripts/publicar.sh --confirmo-manutencao. Conferir ultima-publicacao.txt, histórico migracao-comercial-publicada-* e ausência do registro pendente. Não remover manualmente o registro pendente.
A manutenção impede login normal. Homologar HTTP funcional em instalação isolada antes de liberar a instalação atual. Conferir saúde e assets durante manutenção. Liberar com sh scripts/manutencao.sh desativar somente após aprovação operacional.

## Aceitação funcional em ambiente isolado
- Login, seleção multiempresa, revogação e CSRF.
- Contratos: criação com anexo, reajuste, suspensão, reativação, renovação, feriados, emissão manual e lote, duplicidade, indicadores consolidados com cobertura parcial.
- Financeiro: título, parcelas, edição, baixa parcial, estorno, anexos, fechamento CSV e ZIP.
- Ajuda contextual em cada tela, modal e navegação responsiva.
- Executor automático apenas --verificar; manter COBRANCAS_AUTOMATICAS_HABILITADAS desativado e sem cron.
- Conferir ausência de alterações em empresas não autorizadas.

## Recuperação
Rollback de arquivos não reverte DDL. Em falha estrutural manter manutenção e avaliar restauração integral do primeiro backup pré-DDL, após preservar estado atual. Não automatizar restauração destrutiva. Não liberar acesso com migração pendente. A aprovação CI não substitui ensaio completo de backup, publicação e recuperação na infraestrutura alvo.

## Evidência de aprovação
Commit 28b5e86: execuções 46314290162 e 46314284277 concluídas com sucesso. Executor de cobranças revisado: usa aplicação instalada, trava compartilhada, permissões e habilitação explícita. Não houve execução na Hostinger. Antes de aplicar DDL, é obrigatório ensaiar a restauração e atualização em cópia isolada; a CI não comprova o ciclo integral na hospedagem.
