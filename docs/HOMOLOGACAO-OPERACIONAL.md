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
