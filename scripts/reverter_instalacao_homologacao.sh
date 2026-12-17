#!/bin/bash
set -euo pipefail
umask 077
[[ $# == 3 && "$3" == --confirmo-acessos-suspensos-e-bancos-compativeis && ! -L "$2" ]] || exit 2
BASE=$(cd "$1" && pwd -P)
R=$(cd "$2" && pwd -P)
[[ "$(dirname "$R")" == "$BASE" && "$(basename "$R")" == .reversao_homologacao.* ]] || exit 2
[[ -f "$R/estado" && ! -L "$R/estado" && ! -L "$BASE/.homologacao.lock" ]] || exit 1
exec 7>>"$BASE/.homologacao.lock"
flock -n 7
estado=$(cat "$R/estado")
[[ "$estado" == iniciada || "$estado" == concluida || "$estado" == revertendo ]] || exit 1
for nome in fulcrum proventus; do
 A="$BASE/${nome}_app_teste"
 V="$R/${nome}_app_teste"
 D="$R/${nome}_substituido"
 for p in "$A" "$V" "$D"; do
  [[ ! -L "$p" ]] || exit 1
  if [[ -e "$p" ]]; then
   [[ -d "$p" && -f "$p/.manutencao" && ! -L "$p/.manutencao" && ! -e "$p/.migracao_homologacao_iniciada" && ! -L "$p/.migracao_homologacao_iniciada" ]] || exit 1
  fi
 done
 [[ -d "$A" || -d "$V" ]] || exit 1
 if [[ -d "$V" && -d "$A" && -e "$D" ]]; then exit 1; fi
done
printf 'revertendo\n' > "$R/estado"
for nome in fulcrum proventus; do
 A="$BASE/${nome}_app_teste"
 V="$R/${nome}_app_teste"
 D="$R/${nome}_substituido"
 if [[ -d "$V" ]]; then
  if [[ -d "$A" ]]; then mv -T -- "$A" "$D"; fi
  mv -T -- "$V" "$A"
 fi
done
printf 'revertida\n' > "$R/estado"
echo 'Arquivos anteriores restaurados em manutencao. Bancos nao alterados.'
