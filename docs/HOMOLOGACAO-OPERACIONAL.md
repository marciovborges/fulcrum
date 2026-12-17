# Registro de homologação operacional

## 28/11/2026 — Hostinger
- Backup SQL manual: restauração isolada de 12 tabelas centrais e 19 operacionais; comparação dos dumps normalizados idêntica.
- Commit f1dbd96: nove verificações automatizadas e sintaxe shell aprovadas.
- Backup automatizado backup_20261128T215255Z_2942280: retorno 0; central e organização 1 identificados; cinco entradas SHA-256 aprovadas; três arquivos gzip íntegros; listagem TAR aprovada; arquivos modo 600.
- Evidência: saídas SSH fornecidas pelo operador, sem acesso independente ao servidor.
- Pendências: restauração do arquivo TAR em área isolada, restauração dos dumps automatizados, cópia externa cifrada, publicação e rollback. A geração do backup não comprova recuperação integral.

## Primeira publicação automatizada — 28/11/2026
- Commit publicado: 2d90792a3b4815b291004fa1c67410f3cafdc788.
- Pré-validação aprovada; nove testes, Composer e migrações aprovados.
- Simulação rsync: exclusões restritas a dois arquivos .DS_Store; vendor adicionado.
- Endpoint de saúde HTTP 200 antes da publicação; verificação posterior aprovada pelo script.
- Backup preventivo backup_20261128T215934Z_2985054, cinco checksums aprovados.
- Mensagem final: Publicacao concluida.
- Evidência fornecida pelo operador. Suspensão efetiva de escritas, testes funcionais posteriores e rollback ainda não verificados.

### Verificação posterior
- Operador confirmou registro do commit e backup, .env modo 600, autoload instalado, .htaccess preservado e endpoint disponível.
- Operador confirmou funcionamento dos testes de navegação solicitados (login/logout, seleção de empresas, menus, cadastros, financeiro, relatórios e administração).
- Publicação homologada para esse escopo; testes de escrita, recuperação de senha, MFA e rollback permanecem pendentes.

### Primeiro rollback — 28/11/2026
- Origem backup_20261128T215934Z_2985054; backup preventivo backup_20261128T220320Z_3036821.
- Checksums aprovados, retorno 0, saúde disponível, .env modo 600 e .htaccess preservados, vendor ausente conforme esperado.
- Evidência fornecida pelo operador. Comparação integral dos arquivos e navegação após rollback ainda pendentes.
- Corrigido registro operacional para indicar rollback sem atribuir commit desconhecido; publicação interrompida fica marcada como em andamento.

### Republicação — 28/11/2026
- Commit 8eebd5606b7ec27853d98ede36aefd7b6707450c registrado, backup backup_20261128T220556Z_3050760, nove testes aprovados, vendor reinstalado e saúde disponível. Evidência do operador.

### Manutenção integrada — fase 1 — 28/11/2026
- Publicação do commit 63ca2597bc027810b6148085655be930232f8273, backup backup_20261128T220919Z_3075464, nove verificações automatizadas aprovadas.
- Operador confirmou status INATIVA, ativação ATIVA, GET /login HTTP 503 com Retry-After 300 e no-store, GET /saude HTTP 200, desativação INATIVA e GET /login HTTP 200.
- Homologação técnica da barreira manual para o login; integração automática, drenagem de requisições, demais rotas e validação visual do menu pendentes.

### Publicação com manutenção automática — 28/11/2026
- Operador confirmou publicação dfe74ad28b53e88ff0d630bba3f47a6a6245cb50, backup backup_20261128T222043Z_3169956, nove verificações aprovadas, manutenção inicialmente e finalmente INATIVA, CSS e JS modo 644, saúde disponível, login e CSS HTTP 200.
- Falhas iniciais de autenticação SSH ocorreram antes da publicação bem-sucedida. Correção manual do CSS e posição do usuário confirmadas anteriormente por HTTP e captura de tela.
- Caminho de sucesso homologado; falhas durante aplicação, rollback integrado, manutenção preexistente e drenagem efetiva ainda não homologados.

### Rollback com manutenção automática — 28/11/2026
- Operador confirmou recuperação de backup_20261128T222043Z_3169956, backup preventivo backup_20261128T222158Z_3176368, checksums aprovados, retorno 0, manutenção INATIVA, registro ROLLBACK_SEM_COMMIT_IDENTIFICADO, saúde disponível e login/CSS HTTP 200.
- Caminho de sucesso homologado tecnicamente; comparação integral dos arquivos, testes funcionais após retorno, falhas críticas e drenagem efetiva permanecem pendentes.

### Preservação da manutenção manual — 28/11/2026
- Operador confirmou publicação 621ccc6198669c6b73e604fada71106afe3462bc, backup backup_20261128T222327Z_3186557, nove verificações aprovadas, manutenção ATIVA após publicação, login HTTP 503, saúde disponível, desativação manual INATIVA e login HTTP 200.
- Cenário de sucesso homologado. Drenagem efetiva, falhas simuladas e testes funcionais completos permanecem pendentes.

### Concorrência web/CLI — 28/11/2026
Operador confirmou publicação d29d7ae, backup backup_20261128T222714Z_3215209, GET e POST 503 sob bloqueio exclusivo CLI, saúde disponível, GET 200 após liberação e manutenção INATIVA. Drenagem de requisições em andamento ainda não demonstrada.

### Drenagem e operações integradas — 28/11/2026
- Teste CLI: bloqueio compartilhado de 30 segundos, exclusivo aguardou 29 segundos e foi adquirido após liberação.
- Publicação 699f42e com bloqueio exclusivo, nove testes aprovados, backup backup_20261128T223047Z_3255921, manutenção INATIVA e saúde disponível.
- Rollback desse backup com bloqueio exclusivo, backup preventivo backup_20261128T223145Z_3261887, retorno 0, manutenção INATIVA, saúde disponível e login HTTP 200.
- Drenagem web real, timeout operacional, falhas críticas e backup independente ainda pendentes.

### Tempo limite de drenagem — 28/11/2026
Teste isolado retornou 1 com mensagem de timeout, manutenção ATIVA, saúde disponível e login 503. Após término da operação simulada, operador desativou manutenção e confirmou INATIVA, login 200 e saúde disponível. Instante exato do timeout não registrado.

### Backup independente integrado — 28/11/2026
Commit cd27a0e: cinco scripts com sintaxe aprovada, nove testes automatizados aprovados. Backup backup_20261128T224204Z_3330475 com bloqueio exclusivo, cinco hashes OK, retorno 0, manutenção INATIVA, saúde disponível e login HTTP 200. Pendentes: exclusão efetiva dos marcadores no arquivo tar, disputa entre operações administrativas, restauração do arquivo completo, criptografia e cópia externa.

### Verificação complementar — 28/11/2026
Backup backup_20261128T224204Z_3330475: cinco hashes OK, gzip e tar legíveis, marcadores operacionais ausentes, arquivos modo 600. Cron disponível via alias, sem tarefas cadastradas; relógio UTC. GPG, OpenSSL, flock, PHP e timeout disponíveis; rclone e quota não localizados. Cota individual e fuso efetivo do Cron pendentes.

### Execução agendada manual — 28/11/2026
Commit bd33b63, sintaxe e nove testes aprovados. Backup backup_20261128T224639Z_3376735, cinco hashes OK, status SUCESSO 0, manutenção INATIVA e saúde disponível. GPG 2.2.20 disponível com RSA e AES256. Cron efetivo ainda não testado.

### Interoperabilidade GPG — 28/11/2026
Operador confirmou importação pública RSA3072, ausência de chaves secretas no ambiente dedicado, cifragem AES256 na Hostinger 2.2.20 e recuperação no Mac 2.5.24, ambos retorno 0. SHA256 original e recuperado 352a66abd4750b899736ecddbf7f8af000e251c239f8a2d664b96b2ef273a526; cifrado em ambos 8b775afdfaea2de1087bdbcb2bceb8b3abaefe85f04dda58a7ad1cb52aae21be. Teste com texto sem dados reais; recuperação de backup integral e cópia offline da chave pendentes.

### Primeiro backup real cifrado — 28/11/2026
Commit 9b0dedf: sintaxe Bash e nove testes aprovados. Backup backup_20261128T224639Z_3376735 cifrado com retorno 0, cinco hashes originais e manifesto cifrado aprovados. Arquivo GPG 213K, modo 600, original preservado e saúde disponível. Evidência fornecida pelo operador. Descriptografia integral, restauração isolada e cópia offline da chave ainda pendentes.

### Recuperação do backup cifrado — 28/11/2026
Operador confirmou transferência SCP ao Mac, manifesto externo OK, descriptografia retorno 0, TAR externo legível, cinco hashes internos OK, três gzip OK e 231 entradas no TAR da aplicação. Recuperação de arquivos homologada; restauração funcional e recuperação de chave offline ainda pendentes.

### Backup agendado com cifragem — 28/11/2026
Commit 91a036d: sintaxe e nove testes aprovados. Execução manual 23:15:03–23:15:05 UTC, retorno 0, SUCESSO, backup original e cifrado backup_20261128T231505Z_3580833, hashes aprovados, manutenção INATIVA e saúde disponível. Evidência do operador. Cron efetivo, caminhos de falha, retenção, cópia externa automatizada e restauração funcional pendentes.
