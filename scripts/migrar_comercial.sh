#!/bin/sh
set -eu
umask 077
[ "$#" -eq 2 ] || { echo "Uso: migrar_comercial.sh --verificar|--confirmo-manutencao ID" >&2; exit 2; }
modo="$1"
org="$2"
case "$modo" in --verificar|--confirmo-manutencao) ;; *) exit 2;; esac
case "$org" in ''|*[!0-9]*|0*) exit 2;; esac
. "$(dirname "$0")/operacao_comum.sh"
cd "$REPO"
[ -z "$(git status --porcelain)" ]
[ "$(git branch --show-current)" = desenvolvimento/core-0.1.0 ]
commit=$(git rev-parse HEAD)
registro="$DEST/migracao-comercial-pendente.txt"
if [ -f "$registro" ]; then
 [ "$(sed -n '1p' "$registro")" = "$commit" ] && [ -f "$APP/.manutencao" ] || { echo "Migracao anterior pendente: confira o registro." >&2; exit 1; }
fi
mkdir "$TMP/candidato"
git archive HEAD | tar -x -C "$TMP/candidato"
cp "$APP/.env" "$TMP/candidato/.env"
php "$TMP/candidato/scripts/migrar_comercial.php" "$org" --verificar
[ "$modo" = --confirmo-manutencao ] || exit 0
saude
manutencao_iniciar
drenar_requisicoes
manutencao_verificar
sh scripts/backup_interno.sh --confirmo-escritas-suspensas > "$TMP/backup.log"
cat "$TMP/backup.log"
B=$(sed -n 's/^Backup concluido: //p' "$TMP/backup.log")
case "$B" in "$DEST"/backup_*) ;; *) exit 1;; esac
(cd "$B" && sha256sum -c SHA256SUMS)
manutencao_verificar
# Preserva a referencia ao primeiro backup anterior ao DDL.
if [ ! -f "$registro" ]; then
 printf '%s\n%s\n' "$commit" "$B" > "$TMP/registro"
 mv "$TMP/registro" "$registro"
fi
FULCRUM_MIGRACAO_APP="$APP" FULCRUM_MIGRACAO_BACKUP="$B" php "$TMP/candidato/scripts/migrar_comercial.php" "$org" --aplicar
echo "Migracoes concluidas. Manutencao preservada para publicacao e verificacao."
