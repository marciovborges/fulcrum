#!/bin/bash
set -euo pipefail
umask 077
[[ $# == 1 && ! -L "$1" ]] || exit 2
BASE=$(cd "$(dirname "$0")/../.." && pwd -P)
[[ "$(basename "$(cd "$(dirname "$0")/.." && pwd -P)")" == fulcrum_app_teste ]] || exit 2
I=$(cd "$1" && pwd -P)
[[ "$(dirname "$I")" == "$BASE/fulcrum_instalacoes_teste" ]] || exit 2
for nome in fulcrum proventus; do
 A="$I/${nome}_app_teste"
 [[ -d "$A" && ! -L "$A" && -f "$A/.manutencao" && ! -L "$A/.manutencao" ]] || exit 1
 if [[ -f "$A/composer.json" ]]; then
  [[ -f "$A/composer.lock" && ! -L "$A/composer.lock" && ! -L "$A/composer.json" && ! -L "$A/vendor" ]] || exit 1
  (cd "$A"; composer install --no-dev --no-interaction --prefer-dist --no-plugins --no-scripts; composer check-platform-reqs --no-dev --no-interaction --no-plugins)
 fi
done
bash "$(dirname "$0")/verificar_preparacao_homologacao.sh" "$I"
