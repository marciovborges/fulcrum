#!/bin/bash
set -euo pipefail
[[ $# == 1 && ! -L "$1" ]] || exit 2
BASE=$(cd "$(dirname "$0")/../.." && pwd -P)
I=$(cd "$1" && pwd -P)
[[ "$(dirname "$I")" == "$BASE/fulcrum_instalacoes_teste" ]] || exit 2
for nome in fulcrum proventus; do
 atual="$BASE/${nome}_app_teste"
 novo="$I/${nome}_app_teste"
 [[ -d "$atual" && ! -L "$atual" && -d "$novo" && ! -L "$novo" ]] || exit 1
 for app in "$atual" "$novo"; do
  [[ -f "$app/.env" && ! -L "$app/.env" ]] || exit 1
 done
 cmp -s "$atual/.env" "$novo/.env" || { echo "Configuracao alterada: $nome" >&2; exit 1; }
 [[ "$(stat -c %a "$novo/.env")" == 600 && -f "$novo/.manutencao" && ! -L "$novo/.manutencao" ]] || exit 1
 [[ -f "$novo/public/index.php" && ! -L "$novo/public/index.php" ]] || exit 1
 if [[ -f "$novo/composer.json" ]]; then
  [[ -f "$novo/composer.lock" && -f "$novo/vendor/autoload.php" ]] || { echo "Dependencias ainda nao preparadas: $nome" >&2; exit 1; }
  (cd "$novo"; composer check-platform-reqs --no-dev --no-interaction)
 fi
 echo "Pre-requisitos locais: $nome OK"
done
