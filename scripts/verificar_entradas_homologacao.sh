#!/bin/bash
set -euo pipefail
BASE=$(cd "$(dirname "$0")/../.." && pwd -P)
[[ "$(basename "$(cd "$(dirname "$0")/.." && pwd -P)")" == fulcrum_app_teste ]] || exit 2
for nome in fulcrum proventus; do
 app="$BASE/${nome}_app_teste"
 pub="$BASE/public_html/${nome}-teste"
 [[ -d "$app" && ! -L "$app" && -d "$pub" && ! -L "$pub" ]] || exit 1
 [[ -f "$app/public/index.php" && -f "$pub/index.php" && ! -L "$pub/index.php" ]] || exit 1
 esperado="<?php require dirname(__DIR__, 2) . '/${nome}_app_teste/public/index.php';"
 [[ "$(cat "$pub/index.php")" == "$esperado" ]] || { echo "Entrada publica divergente: $nome" >&2; exit 1; }
 [[ ! -e "$pub/.env" && ! -L "$pub/.env" && ! -e "$pub/bootstrap" && ! -e "$pub/vendor" && ! -e "$pub/.git" ]] || exit 1
 echo "Entrada exclusiva de homologacao: $nome OK"
done
