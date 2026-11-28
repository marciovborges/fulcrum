#!/bin/sh
set -eu
umask 077
[ "$#" -eq 1 ] && [ "$1" = --confirmo-escritas-suspensas ] || { echo "Confirme que tarefas externas estao suspensas." >&2; exit 1; }
BASE=$(CDPATH= cd -- "$(dirname "$0")/../.." && pwd)
DEST="$BASE/fulcrum_backups"
mkdir -p "$DEST"
chmod 700 "$DEST"
exec 8>"$DEST/.agendamento.lock"
flock -n 8 || { echo "Backup agendado concorrente." >&2; exit 1; }
LOG="$DEST/backup-agendado.log"
STATUS="$DEST/backup-agendado.status"
registrar(){
 tmp=$(mktemp "$DEST/.status.XXXXXXXX")
 printf '%s\t%s\t%s\n' "$(date -u +%FT%TZ)" "$1" "$2" > "$tmp"
 mv "$tmp" "$STATUS"
}
registrar EM_ANDAMENTO -
printf '\n%s Inicio\n' "$(date -u +%FT%TZ)" >> "$LOG"
if sh "$BASE/fulcrum_repositorio/scripts/backup.sh" --confirmo-escritas-suspensas >> "$LOG" 2>&1; then
 registrar SUCESSO 0
 printf '%s Sucesso\n' "$(date -u +%FT%TZ)" >> "$LOG"
else
 rc=$?
 registrar FALHA "$rc"
 printf '%s Falha %s; verificar manutencao\n' "$(date -u +%FT%TZ)" "$rc" >> "$LOG"
 echo "Falha no backup; consulte $LOG" >&2
 exit "$rc"
fi
