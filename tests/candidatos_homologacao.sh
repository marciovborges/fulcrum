#!/bin/bash
set -euo pipefail
umask 077
S=$(cd "$(dirname "$0")/../scripts" && pwd)
T=$(mktemp -d)
trap 'rm -rf -- "$T"' EXIT
for nome in fulcrum proventus; do
 R="$T/${nome}_repositorio"
 A="$T/${nome}_app_teste"
 mkdir -p "$R/public" "$A/scripts"
 printf '<?php echo "teste";\n' > "$R/public/index.php"
 printf 'CONFIG_TESTE=%s\n' "$nome" > "$A/.env"
 git -C "$R" init -q
 git -C "$R" add .
 git -C "$R" -c user.name=Teste -c user.email=teste@example.invalid commit -qm inicial
done
F="$T/fulcrum_app_teste"
cp "$S"/{preparar_instalacao_homologacao.sh,verificar_conteudo_candidatos.sh,validar_candidatos_homologacao.php} "$F/scripts/"
bash "$S/gerar_candidatos_homologacao.sh" "$T" "$(git -C "$T/fulcrum_repositorio" rev-parse HEAD)" "$(git -C "$T/proventus_repositorio" rev-parse HEAD)"
P=$(find "$T/fulcrum_candidatos_teste" -mindepth 1 -maxdepth 1 -type d)
bash "$S/verificar_conteudo_candidatos.sh" "$P"
bash "$F/scripts/preparar_instalacao_homologacao.sh" "$P"
I=$(find "$T/fulcrum_instalacoes_teste" -mindepth 1 -maxdepth 1 -type d)
for nome in fulcrum proventus; do
 A="$I/${nome}_app_teste"
 cmp "$A/.env" "$T/${nome}_app_teste/.env"
 [[ "$(stat -c %a "$A/.env")" == 600 && -f "$A/.manutencao" && -d "$A/sessoes" ]]
 [[ ! -e "$T/${nome}_app_teste/public/index.php" ]]
done
printf 'adulterado' >> "$P/fulcrum.tar.gz"
if bash "$S/verificar_conteudo_candidatos.sh" "$P"; then exit 1; fi
if bash "$F/scripts/preparar_instalacao_homologacao.sh" "$P"; then exit 1; fi
[[ "$(find "$T/fulcrum_instalacoes_teste" -mindepth 1 -maxdepth 1 -type d | wc -l)" == 1 ]]
echo 'Candidatos: geracao, preparacao, configuracoes e rejeicao de adulteracao OK.'
