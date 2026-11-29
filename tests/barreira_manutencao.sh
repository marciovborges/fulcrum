#!/bin/sh
set -eu
tmp=$(mktemp -d)
trap 'rm -rf "$tmp"' EXIT
mkdir -p "$tmp/fulcrum_repositorio/scripts" "$tmp/fulcrum_app" "$tmp/fulcrum_backups"
cp scripts/manutencao.sh "$tmp/fulcrum_repositorio/scripts/"
s="$tmp/fulcrum_repositorio/scripts/manutencao.sh"
touch "$tmp/fulcrum_app/.env" "$tmp/fulcrum_app/.manutencao"
touch "$tmp/fulcrum_backups/migracao-comercial-pendente.txt"
if sh "$s" desativar; then exit 1; fi
test -f "$tmp/fulcrum_app/.manutencao"
rm "$tmp/fulcrum_backups/migracao-comercial-pendente.txt"
mkdir "$tmp/fulcrum_backups/.publicacao-lock"
if sh "$s" desativar; then exit 1; fi
test -f "$tmp/fulcrum_app/.manutencao"
rmdir "$tmp/fulcrum_backups/.publicacao-lock"
sh "$s" desativar
test ! -e "$tmp/fulcrum_app/.manutencao"
echo "Barreira de manutencao: OK"
