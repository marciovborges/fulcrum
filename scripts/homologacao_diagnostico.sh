#!/bin/sh
set -eu
[ "$#" -eq 3 ] || { echo "Uso: sh homologacao_diagnostico.sh DIRETORIO_FULCRUM DIRETORIO_PROVENTUS ID_ORGANIZACAO" >&2; exit 2; }
F=$1
P=$2
ID=$3
case "$ID" in ''|0*|*[!0-9]*) exit 2;; esac
[ -f "$F/scripts/diagnostico.php" ] && [ -f "$P/scripts/verificar_instalacao.php" ] || exit 2
falha=0
echo '=== Fulcrum ==='
php "$F/scripts/diagnostico.php" "$ID" || falha=1
echo '=== Proventus ==='
php "$P/scripts/verificar_instalacao.php" || falha=1
echo '=== Configuracao compartilhada ==='
php "$(dirname "$0")/homologacao_configuracao.php" "$F" "$P" || falha=1
echo '=== Ferramentas operacionais ==='
for ferramenta in bash gzip tar sha256sum gpg flock; do
 if command -v "$ferramenta" >/dev/null 2>&1; then echo "$ferramenta: OK"; else echo "$ferramenta: FALHA"; falha=1; fi
done
if command -v mysqldump >/dev/null 2>&1 || command -v mariadb-dump >/dev/null 2>&1; then echo 'Cliente dump: OK'; else echo 'Cliente dump: FALHA'; falha=1; fi
if command -v mysql >/dev/null 2>&1 || command -v mariadb >/dev/null 2>&1; then echo 'Cliente SQL: OK'; else echo 'Cliente SQL: FALHA'; falha=1; fi
exit "$falha"
