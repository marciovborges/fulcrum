#!/bin/bash
set -euo pipefail
umask 077
[[ $# == 2 && "$2" == --confirmo-acessos-e-processos-suspensos && ! -L "$1" ]] || exit 2
BASE=$(cd "$(dirname "$0")/../.." && pwd -P)
[[ "$(basename "$(cd "$(dirname "$0")/.." && pwd -P)")" == fulcrum_app_teste ]] || exit 2
I=$(cd "$1" && pwd -P)
[[ "$(dirname "$I")" == "$BASE/fulcrum_instalacoes_teste" ]] || exit 2
[[ ! -L "$BASE/.homologacao.lock" ]] || exit 1
exec 7>>"$BASE/.homologacao.lock"
flock -n 7
bash "$(dirname "$0")/verificar_preparacao_homologacao.sh" "$I"
for nome in fulcrum proventus; do
 A="$BASE/${nome}_app_teste"
 N="$I/${nome}_app_teste"
 [[ -f "$A/.manutencao" && ! -L "$A/.manutencao" && ! -L "$A/.requisicoes.lock" ]] || exit 1
 [[ ! -e "$A/.migracao_homologacao_iniciada" && ! -L "$A/.migracao_homologacao_iniciada" ]] || exit 1
 [[ "$(stat -c %d "$A")" == "$(stat -c %d "$N")" && "$(stat -c %d "$A")" == "$(stat -c %d "$BASE")" ]] || exit 1
done
exec 8>>"$BASE/fulcrum_app_teste/.requisicoes.lock"
exec 9>>"$BASE/proventus_app_teste/.requisicoes.lock"
flock -w 60 8
flock -w 60 9
R=$(mktemp -d "$BASE/.reversao_homologacao.XXXXXX")
printf '%s\n' "$I" > "$R/origem"
printf 'iniciada\n' > "$R/estado"
trap 'echo "Ativacao interrompida. Mantenha acessos suspensos e revise: $R" >&2' ERR
for nome in fulcrum proventus; do
 A="$BASE/${nome}_app_teste"
 N="$I/${nome}_app_teste"
 mv -T -- "$A" "$R/${nome}_app_teste"
 mv -T -- "$N" "$A"
done
printf 'concluida\n' > "$R/estado"
printf 'Aplicativos substituidos em manutencao. Versoes anteriores: %s\n' "$R"
echo 'Nenhuma migracao executada. Nao liberar acessos antes dos diagnosticos.'
