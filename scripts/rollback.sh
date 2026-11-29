#!/bin/sh
set -eu
umask 077
[ "$#" -eq 2 ] && [ "$1" = --confirmo-manutencao ] || { echo "Uso: sh scripts/rollback.sh --confirmo-manutencao backup_NOME"; exit 1; }
. "$(dirname "$0")/operacao_comum.sh"
[ ! -e "$DEST/migracao-comercial-pendente.txt" ] || { echo "Migracao pendente: rollback independente recusado. Avalie recuperacao estrutural." >&2; exit 1; }
case "$2" in backup_*) ;; *) exit 1;; esac
case "$2" in */*|*..*) exit 1;; esac
B="$DEST/$2"
extrair "$B"
suporta_concorrencia "$TMP/anterior" || { echo "Backup anterior a barreira de manutencao; rollback recusado." >&2; exit 1; }
manutencao_iniciar
drenar_requisicoes
manutencao_verificar
# Preserva estado atual antes de qualquer retorno.
sh "$REPO/scripts/backup_interno.sh" --confirmo-escritas-suspensas
printf '%s\n%s\n' "ROLLBACK_EM_ANDAMENTO" "$B" > "$DEST/ultima-publicacao.txt"
aplicar "$TMP/anterior"
manutencao_verificar
saude
printf '%s\n%s\n' "ROLLBACK_SEM_COMMIT_IDENTIFICADO" "$B" > "$DEST/ultima-publicacao.txt"
manutencao_finalizar
echo "Rollback de arquivos concluido; bancos e .env preservados. Confira compatibilidade das migracoes e testes funcionais."
