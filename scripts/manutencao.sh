#!/bin/sh
set -eu
umask 077
BASE=$(CDPATH= cd -- "$(dirname "$0")/../.." && pwd)
APP="$BASE/fulcrum_app"
[ -f "$APP/.env" ] || exit 1
case "${1:-}" in
 ativar) touch "$APP/.manutencao"; echo "Manutencao ativada."; ;;
 desativar) rm -f "$APP/.manutencao"; echo "Manutencao desativada."; ;;
 status) if [ -f "$APP/.manutencao" ]; then echo "ATIVA"; else echo "INATIVA"; fi ;;
 *) echo "Uso: sh scripts/manutencao.sh ativar|desativar|status"; exit 1;;
esac
