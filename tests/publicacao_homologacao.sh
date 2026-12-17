#!/bin/bash
set -euo pipefail
umask 077
S=$(cd "$(dirname "$0")/../scripts" && pwd)
T=$(mktemp -d)
trap 'rm -rf -- "$T"' EXIT
F="$T/fulcrum_app_teste"
I="$T/fulcrum_instalacoes_teste/candidato"
mkdir -p "$F/scripts" "$T/public_html/fulcrum-teste"
cp "$S/preparar_publicacao_homologacao.sh" "$F/scripts/"
printf 'original\n' > "$T/public_html/fulcrum-teste/index.php"
for nome in fulcrum proventus; do
 P="$I/${nome}_app_teste/public"
 mkdir -p "$P/assets"
 printf '<?php\n' > "$P/index.php"
 printf 'body {}\n' > "$P/assets/estilo.css"
 printf 'Options -Indexes\n' > "$P/.htaccess"
done
run(){ bash "$F/scripts/preparar_publicacao_homologacao.sh" "$I"; }
touch "$I/fulcrum_app_teste/public/.env"
if run; then exit 1; fi
[[ ! -e "$I/publicacao" ]]
rm "$I/fulcrum_app_teste/public/.env"
# Arquivo privado descartavel, fora da raiz publica, sem depender de /etc.
printf 'segredo ficticio\n' > "$T/privado.txt"
ln -s "$T/privado.txt" "$I/proventus_app_teste/public/segredo.css"
if run; then exit 1; fi
[[ ! -e "$I/publicacao" ]]
rm "$I/proventus_app_teste/public/segredo.css"
run
for nome in fulcrum proventus; do
 D="$I/publicacao/$nome-teste"
 cmp "$D/assets/estilo.css" "$I/${nome}_app_teste/public/assets/estilo.css"
 grep -Fq "/${nome}_app_teste/public/index.php" "$D/index.php"
 [[ -f "$D/.htaccess" && ! -e "$D/.env" ]]
done
grep -qx original "$T/public_html/fulcrum-teste/index.php"
if run; then exit 1; fi
echo 'Publicacao isolada e rejeicao de arquivos indevidos: OK.'
