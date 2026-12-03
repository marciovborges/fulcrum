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
RUN=$(mktemp "$DEST/.execucao.XXXXXXXX")
trap 'rm -f -- "$RUN"' EXIT
trap 'exit 1' HUP INT TERM
falhar(){
 registrar "$1" "$2"
 printf '%s %s %s\n' "$(date -u +%FT%TZ)" "$1" "$2" >> "$LOG"
 echo "Falha no backup agendado; consulte $LOG" >&2
 exit "$2"
}
if sh "$BASE/fulcrum_repositorio/scripts/backup.sh" --confirmo-escritas-suspensas > "$RUN" 2>&1; then
 cat "$RUN" >> "$LOG"
else
 rc=$?
 cat "$RUN" >> "$LOG"
 falhar FALHA_BACKUP "$rc"
fi
CAMINHO=$(sed -n 's/^Backup concluido: //p' "$RUN")
NOME=${CAMINHO##*/}
[ "$CAMINHO" = "$DEST/$NOME" ] && [ -d "$CAMINHO" ] || falhar FALHA_IDENTIFICACAO 1
registrar CIFRANDO -
if bash "$BASE/fulcrum_repositorio/scripts/backup_criptografar.sh" "$NOME" >> "$LOG" 2>&1; then
 registrar SUCESSO 0
 printf '%s Sucesso %s\n' "$(date -u +%FT%TZ)" "$NOME" >> "$LOG"
else
 rc=$?
 falhar FALHA_CRIPTOGRAFIA "$rc"
fi
