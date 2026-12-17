#!/bin/sh
set -eu
cd "$(dirname "$0")/.."
find app bootstrap public tests scripts -type f -name '*.php' | while IFS= read -r arquivo; do php -l "$arquivo" >/dev/null || exit 1; done
for teste in assinatura_revisao composicao_snapshot periodo_consulta revisao_financeira formato verificar contexto financeiro totp seguranca menu contratos parcelamento parcelas_individuais ajuda situacoes_contratuais indicadores_comerciais interface_cadastros previa_importacao estoque vendas_calculo valores_contratuais migracoes_homologacao; do php "tests/$teste.php"; done

# Exercita os rótulos dinâmicos quando o Node.js está disponível (incluindo CI).
if command -v node >/dev/null 2>&1; then node tests/vencimento_financeiro.js; fi

# Exercita o verificador com arquivos descartáveis, sem bancos reais.
TMP_BACKUP=$(mktemp -d)
trap 'rm -rf -- "$TMP_BACKUP"' EXIT
printf 'backup de teste\n' > "$TMP_BACKUP/teste.sql"
php scripts/verificar_backup.php "$TMP_BACKUP/teste.sql" registrar
php scripts/verificar_backup.php "$TMP_BACKUP/teste.sql" verificar
if php scripts/verificar_backup.php "$TMP_BACKUP/teste.sql" registrar; then exit 1; fi
printf 'alteracao\n' >> "$TMP_BACKUP/teste.sql"
if php scripts/verificar_backup.php "$TMP_BACKUP/teste.sql" verificar; then exit 1; fi
rm -f "$TMP_BACKUP/teste.sql.sha256"
if php scripts/verificar_backup.php "$TMP_BACKUP/teste.sql" verificar; then exit 1; fi
ln -s "$TMP_BACKUP/teste.sql" "$TMP_BACKUP/link.sql"
if php scripts/verificar_backup.php "$TMP_BACKUP/link.sql" registrar; then exit 1; fi
echo 'Testes de integridade de backup aprovados.'

bash tests/orquestrador_homologacao.sh

bash tests/candidatos_homologacao.sh

bash tests/ativacao_homologacao.sh

bash tests/publicacao_homologacao.sh
