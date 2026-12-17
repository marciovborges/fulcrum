#!/bin/sh
set -eu
umask 077
BASE=$(CDPATH= cd -- "$(dirname "$0")/../.." && pwd)
APP="$BASE/fulcrum_app"
PUBLICO="$BASE/public_html/fulcrum"
DEST="$BASE/fulcrum_backups"
[ "${1:-}" = "--confirmo-escritas-suspensas" ] || { echo "Suspenda escritas e confirme com --confirmo-escritas-suspensas" >&2; exit 1; }
[ -f "$APP/.env" ] && [ -f "$PUBLICO/index.php" ] || exit 1
mkdir -p "$DEST"
chmod 700 "$DEST"
LOCK="$DEST/.backup-lock"
mkdir "$LOCK" || { echo "Backup em andamento ou trava residual." >&2; exit 1; }
TMP=''
STAGE=''
cleanup(){ [ -z "$TMP" ] || rm -rf -- "$TMP"; [ -z "$STAGE" ] || rm -rf -- "$STAGE"; rmdir "$LOCK"; }
trap cleanup EXIT
trap 'exit 1' HUP INT TERM
TMP=$(mktemp -d "$DEST/.cred.XXXXXXXX")
STAGE=$(mktemp -d "$DEST/.backup.XXXXXXXX")
php "$(dirname "$0")/backup_inventario.php" "$APP" "$TMP" > "$TMP/lista"
[ -s "$TMP/lista" ]
DUMP=$(command -v mysqldump || command -v mariadb-dump)
"$DUMP" --help > "$TMP/dump-help"
set --
if grep -q -- '--column-statistics' "$TMP/dump-help"; then set -- --column-statistics=0; fi
while read -r rotulo banco; do
 "$DUMP" --defaults-extra-file="$TMP/$rotulo.cnf" "$@" --single-transaction --quick --no-tablespaces "$banco" > "$STAGE/$rotulo.sql"
 [ -s "$STAGE/$rotulo.sql" ]
 gzip "$STAGE/$rotulo.sql"
done < "$TMP/lista"
cp "$TMP/lista" "$STAGE/inventario.txt"
tar --exclude=fulcrum_app/.requisicoes.lock --exclude=fulcrum_app/.manutencao -czf "$STAGE/arquivos.tar.gz" -C "$BASE" fulcrum_app public_html/fulcrum
date -u +%FT%TZ > "$STAGE/data-utc.txt"
(cd "$STAGE" && sha256sum ./*.gz inventario.txt data-utc.txt > SHA256SUMS && sha256sum -c SHA256SUMS)
bash "$(dirname "$0")/backup_validar.sh" "$STAGE"
FINAL="$DEST/backup_$(date -u +%Y%m%dT%H%M%SZ)_$$"
mv "$STAGE" "$FINAL"
STAGE=''
echo "Backup concluido: $FINAL"
