#!/bin/bash
set -euo pipefail
T=$(mktemp -d)
trap 'rm -rf -- "$T"' EXIT
F="$T/fulcrum_app_teste"
P="$T/proventus_app_teste"
mkdir -p "$F/scripts" "$F/public" "$P/public" "$T/bin" "$T/fulcrum_backups_teste/backup_fake"
cp "$(dirname "$0")/../scripts/preparar_migracao_homologacao.sh" "$F/scripts/"
for app in "$F" "$P"; do printf '.requisicoes.lock\n.manutencao\n' > "$app/public/index.php"; done
cat > "$T/bin/php" <<'SH'
#!/bin/bash
set -eu
if [[ "$2" == --aplicar ]]; then
 [[ -d "$FULCRUM_BACKUP_HOMOLOGACAO" ]]
 for n in 7 8 9; do flock -n "$n"; done
 echo aplicar >> "$LOG"
 [[ "${FALHAR:-0}" == 0 ]]
else
 echo verificar >> "$LOG"
fi
SH
chmod +x "$T/bin/php"
cat > "$F/scripts/backup_homologacao.sh" <<'SH'
#!/bin/bash
set -eu
echo backup >> "$LOG"
printf '%s\n' "$DESTINO"
SH
printf 'echo diagnostico >> "$LOG"\n' > "$F/scripts/homologacao_diagnostico.sh"
export PATH="$T/bin:$PATH" LOG="$T/log" DESTINO="$T/fulcrum_backups_teste/backup_fake"
run(){ bash "$F/scripts/preparar_migracao_homologacao.sh" --confirmo-processos-cli-suspensos "$1"; }
limpar(){ rm -f "$F/.manutencao" "$P/.manutencao"; : > "$LOG"; }
run --preparar
[[ -f "$F/.manutencao" && -f "$P/.manutencao" ]]
! grep -qx aplicar "$LOG"
if run --aplicar; then exit 1; fi
 : > "$LOG"
bash "$F/scripts/preparar_migracao_homologacao.sh" --confirmo-processos-cli-suspensos --aplicar --manutencao-existente
[[ "$(cat "$LOG")" == 
[[ "$(cat "$LOG")" == $'verificar\nbackup\naplicar\ndiagnostico' ]]
limpar
export FALHAR=1
if run --aplicar; then exit 1; fi
[[ -f "$F/.manutencao" && -f "$P/.manutencao" ]]
! grep -qx diagnostico "$LOG"
limpar
exec 5>"$T/.homologacao.lock"
flock -n 5
if run --aplicar; then exit 1; fi
[[ ! -e "$F/.manutencao" && ! -e "$P/.manutencao" ]]
echo 'Orquestrador: preparacao, aplicacao simulada, falha e concorrencia OK.'
verificar\nbackup\naplicar\ndiagnostico' ]]
limpar
run --aplicar
[[ "$(cat "$LOG")" == $'verificar\nbackup\naplicar\ndiagnostico' ]]
limpar
export FALHAR=1
if run --aplicar; then exit 1; fi
[[ -f "$F/.manutencao" && -f "$P/.manutencao" ]]
! grep -qx diagnostico "$LOG"
limpar
exec 5>"$T/.homologacao.lock"
flock -n 5
if run --aplicar; then exit 1; fi
[[ ! -e "$F/.manutencao" && ! -e "$P/.manutencao" ]]
echo 'Orquestrador: preparacao, aplicacao simulada, falha e concorrencia OK.'
