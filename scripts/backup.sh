#!/bin/sh
set -eu
umask 077
[ "$#" -eq 1 ] && [ "$1" = --confirmo-escritas-suspensas ] || { echo "Confirme a suspensao de tarefas externas com --confirmo-escritas-suspensas" >&2; exit 1; }
. "$(dirname "$0")/operacao_comum.sh"
saude
manutencao_iniciar
drenar_requisicoes
manutencao_verificar
sh "$REPO/scripts/backup_interno.sh" --confirmo-escritas-suspensas
saude
manutencao_finalizar
echo "Backup independente finalizado."
