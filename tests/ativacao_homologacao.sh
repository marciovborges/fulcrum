#!/bin/bash
set -euo pipefail
umask 077
S=$(cd "$(dirname "$0")/../scripts" && pwd)
T=$(mktemp -d)
trap 'rm -rf -- "$T"' EXIT
I="$T/fulcrum_instalacoes_teste/candidato"
mkdir -p "$I"
for nome in fulcrum proventus; do
 A="$T/${nome}_app_teste"
 N="$I/${nome}_app_teste"
 mkdir -p "$A/scripts" "$N/public"
 printf 'TESTE=1\n' > "$A/.env"
 cp "$A/.env" "$N/.env"
 touch "$A/.manutencao" "$N/.manutencao"
 printf 'anterior\n' > "$A/versao"
 printf 'nova\n' > "$N/versao"
 printf '<?php\n' > "$N/public/index.php"
done
F="$T/fulcrum_app_teste"
cp "$S"/{ativar_instalacao_homologacao.sh,verificar_preparacao_homologacao.sh} "$F/scripts/"
bash "$F/scripts/ativar_instalacao_homologacao.sh" "$I" --confirmo-acessos-e-processos-suspensos
R=$(find "$T" -maxdepth 1 -type d -name '.reversao_homologacao.*')
for nome in fulcrum proventus; do
 grep -qx nova "$T/${nome}_app_teste/versao"
 grep -qx anterior "$R/${nome}_app_teste/versao"
done
bash "$S/reverter_instalacao_homologacao.sh" "$T" "$R" --confirmo-acessos-suspensos-e-bancos-compativeis
for nome in fulcrum proventus; do
 grep -qx anterior "$T/${nome}_app_teste/versao"
 grep -qx nova "$R/${nome}_substituido/versao"
done
grep -qx revertida "$R/estado"
R2=$(mktemp -d "$T/.reversao_homologacao.XXXXXX")
printf 'iniciada\n' > "$R2/estado"
mv "$T/fulcrum_app_teste" "$R2/fulcrum_app_teste"
bash "$S/reverter_instalacao_homologacao.sh" "$T" "$R2" --confirmo-acessos-suspensos-e-bancos-compativeis
grep -qx anterior "$T/fulcrum_app_teste/versao"
grep -qx anterior "$T/proventus_app_teste/versao"
grep -qx revertida "$R2/estado"
echo 'Ativacao, reversao e recuperacao de troca interrompida: OK.'
