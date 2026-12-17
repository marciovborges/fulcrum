# Homologação 0.9.0 — não é liberação comercial
## Pré-requisitos
PHP 8.2+, PDO MySQL, mbstring, sodium, HTTPS, acesso privado, backup verificável, ambiente sem dados reais. Confirmar acesso SSH/CLI e Composer. Manter recuperação e ativação MFA desabilitadas até testes específicos. Rotacionar credenciais previamente expostas antes de produção.
## Ordem
1. Preservar código, .env, .htaccess e exportar central e operacional. Testar restauração em bancos descartáveis.
2. Em cópia de homologação, executar sh tests/executar.sh antes de publicar. Resolver qualquer falha.
3. Conferir migrações já aplicadas. Central: 006_recuperacao.sql, 007_limites_recuperacao.sql, 008_mfa.sql, 009_controle_migracoes.sql. Operacional: 007_identidade.sql, 008_indices_financeiros.sql, 009_controle_migracoes.sql. Aplicar somente as ausentes em ordem, sem repetir DDL. Inserir identidade confirmada: INSERT INTO identidade_organizacao(id,organizacao_id) VALUES(1,1); apenas para organização MXM cujo ID central confirmado seja 1. Não usar esse ID para outros clientes.
4. Atualizar app, bootstrap, database, docs, scripts, tests, composer.json e conteúdo de public, preservando .env e configuração de hospedagem. Instalar dependências em ambiente privado e validar compatibilidade antes de habilitar SMTP. Registrar migrações após verificação individual.
5. Executar diagnóstico, testar login, permissões, cadastros, finanças, relatórios, SaaS, paginação e endpoint de saúde. Testar dois tenants descartáveis, concorrência e recuperação.
6. Configurar SMTP e MFA separadamente, gerar chave privada e preservar backup cifrado; testar antes de habilitar para usuários.
## Bloqueadores comerciais
Testes unitários e integração ainda sem execução confirmada; auditoria de isolamento e concorrência; revisão de transações com PDO compartilhado; desempenho medido; recuperação SMTP; backup restaurado; logs e alertas; credenciais rotacionadas; dependências verificadas; revisão LGPD e condições comerciais. Não mesclar ou etiquetar 1.0.0 antes da aprovação.
## Retorno
Em caso de falha, bloquear escritas, preservar evidências, restaurar conjunto compatível de código e bancos a partir do backup verificado. Não executar rollback destrutivo improvisado. Se houve novas escritas, avaliar perda e reconciliação antes de restaurar.
