#!/bin/bash
set -euo pipefail
umask 077
APP=$(cd "$(dirname "$0")/.." && pwd -P)
[[ $# == 1 && "$1" == --confirmo-escritas-suspensas ]] || exit 2
[[ "$(basename "$APP")" == fulcrum_app_teste ]] || exit 2
BASE=$(dirname "$APP")
DEST="$BASE/fulcrum_backups_teste"
mkdir -p -m 700 "$DEST"
[[ ! -L "$DEST" && -d "$DEST" ]] || exit 1
chmod 700 "$DEST"
exec 6>"$DEST/.backup.lock"
flock -n 6
php "$APP/scripts/migrar_homologacao.php" --verificar >&2
TMP=$(mktemp -d "$DEST/.credenciais.XXXXXX")
STAGE=''
trap 'rm -rf -- "$TMP"; if [[ -n "$STAGE" ]]; then rm -rf -- "$STAGE"; fi' EXIT
STAGE=$(mktemp -d "$DEST/.preparacao.XXXXXX")
php "$APP/scripts/backup_inventario.php" "$APP" "$TMP" > "$STAGE/inventario.txt"
mapfile -t linhas < "$STAGE/inventario.txt"
[[ ${#linhas[@]} == 2 ]] || exit 1
[[ "${linhas[0]}" =~ ^central\ ([a-zA-Z0-9]+)_fulcrum_core_t$ ]] || exit 1
prefixo="${BASH_REMATCH[1]}"
[[ "${linhas[1]}" == "org_1 ${prefixo}_fulcrum_cli_t" ]] || exit 1
dump=$(command -v mariadb-dump || command -v mysqldump)
opcoes=()
"$dump" --help > "$TMP/ajuda"
if grep -Fq -- '--column-statistics' "$TMP/ajuda"; then opcoes+=(--column-statistics=0); fi
while read -r rotulo banco; do
 "$dump" --defaults-extra-file="$TMP/$rotulo.cnf" "${opcoes[@]}" --single-transaction --quick --no-tablespaces "$banco" > "$STAGE/$rotulo.sql"
 test -s "$STAGE/$rotulo.sql"
 gzip "$STAGE/$rotulo.sql"
 gzip -t "$STAGE/$rotulo.sql.gz"
done < "$STAGE/inventario.txt"
date -u +%FT%TZ > "$STAGE/data-utc.txt"
(cd "$STAGE"; sha256sum central.sql.gz org_1.sql.gz inventario.txt data-utc.txt > SHA256SUMS; sha256sum -c --strict SHA256SUMS >&2)
FINAL="$DEST/backup_$(date -u +%Y%m%d_%H%M%S)_$$"
mv -T -- "$STAGE" "$FINAL"
STAGE=''
printf 'Backup de homologacao: %s\n' "$FINAL" >&2
printf '%s\n' "$FINAL"
