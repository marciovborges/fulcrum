#!/bin/sh
set -eu
[ "$FULCRUM_CI" = 1 ] && [ "$GITHUB_ACTIONS" = true ]
tmp=$(mktemp -d)
trap 'rm -rf "$tmp"' EXIT
app="$tmp/fulcrum_app"
backup="$tmp/fulcrum_backups/backup_teste"
candidato="$tmp/fulcrum_backups/.publicacao.teste/candidato"
mkdir -p "$app" "$backup" "$candidato"
cp -R app bootstrap database scripts "$candidato/"
touch "$app/.manutencao" "$app/.requisicoes.lock"
# Manifesto ficticio: testa executor, nao a rotina de backup.
touch "$backup/SHA256SUMS"
export FULCRUM_MIGRACAO_APP="$app" FULCRUM_MIGRACAO_BACKUP="$backup"
export DB_ORG_1_HOST=127.0.0.1 DB_ORG_1_PORTA=3306 DB_ORG_1_NOME=fulcrum_ci_organizacao DB_ORG_1_USUARIO=root DB_ORG_1_SENHA=fulcrum_ci_local DB_CENTRAL_NOME=fulcrum_ci_central
php "$candidato/scripts/migrar_comercial.php" 1 --verificar
exec 9<>"$app/.requisicoes.lock"
flock -x -n 9
php "$candidato/scripts/migrar_comercial.php" 1 --aplicar
php "$candidato/scripts/migrar_comercial.php" 1 --aplicar
