#!/bin/bash
set -euo pipefail
umask 077
F=$(cd "$(dirname "$0")/.." && pwd -P)
BASE=$(dirname "$F")
P="$BASE/proventus_app_teste"
[[ ( $# == 2 || $# == 3 ) && "$1" == --confirmo-processos-cli-suspensos && ( "$2" == --preparar || "$2" == --aplicar ) ]] || exit 2
[[ $# == 2 || "$3" == --manutencao-existente ]] || exit 2
[[ "$(basename "$F")" == fulcrum_app_teste && -d "$P" && ! -L "$P" ]] || exit 2
php "$F/scripts/migrar_homologacao.php" --verificar
for app in "$F" "$P"; do
 [[ -f "$app/public/index.php" && ! -L "$app/public/index.php" ]] || exit 1
 grep -Fq '.requisicoes.lock' "$app/public/index.php"
 grep -Fq '.manutencao' "$app/public/index.php"
 [[ ! -L "$app/.requisicoes.lock" ]] || exit 1
done
[[ ! -L "$BASE/.homologacao.lock" ]] || exit 1
exec 7>"$BASE/.homologacao.lock"
flock -n 7
for app in "$F" "$P"; do
 [[ ! -e "$app/.migracao_homologacao_iniciada" && ! -L "$app/.migracao_homologacao_iniciada" ]] || exit 1
 if [[ $# == 3 ]]; then
  [[ -f "$app/.manutencao" && ! -L "$app/.manutencao" ]] || exit 1
  [[ "$(cat "$app/.manutencao")" == homologacao ]] || exit 1
 else
  [[ ! -e "$app/.manutencao" && ! -L "$app/.manutencao" ]] || exit 1
 fi
done
trap 'echo "Procedimento interrompido; confira os sinalizadores de manutencao antes de liberar os aplicativos." >&2' ERR
if [[ $# == 2 ]]; then
 (set -o noclobber; printf 'homologacao\n' > "$F/.manutencao")
 (set -o noclobber; printf 'homologacao\n' > "$P/.manutencao")
fi
exec 8>>"$F/.requisicoes.lock"
exec 9>>"$P/.requisicoes.lock"
flock -w 60 8
flock -w 60 9
BACKUP=$(bash "$F/scripts/backup_homologacao.sh" --confirmo-escritas-suspensas)
[[ -d "$BACKUP" && "$(dirname "$BACKUP")" == "$BASE/fulcrum_backups_teste" ]] || exit 1
if [[ "$2" == --aplicar ]]; then
 FULCRUM_BACKUP_HOMOLOGACAO="$BACKUP" php "$F/scripts/migrar_homologacao.php" --aplicar
 sh "$F/scripts/homologacao_diagnostico.sh" "$F" "$P" 1
 echo "Migracoes e diagnosticos concluidos."
else
 php "$F/scripts/migrar_homologacao.php" --verificar
 echo "Backup concluido. Nenhuma migracao aplicada."
fi
echo "Manutencao mantida para revisao operacional; nao remover arquivos de trava."
