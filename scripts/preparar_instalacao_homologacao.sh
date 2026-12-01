#!/bin/bash
set -euo pipefail
umask 077
[[ $# == 1 && ! -L "$1" ]] || exit 2
BASE=$(cd "$(dirname "$0")/../.." && pwd -P)
[[ "$(basename "$(cd "$(dirname "$0")/.." && pwd -P)")" == fulcrum_app_teste ]] || exit 2
PACOTE=$(cd "$1" && pwd -P)
[[ "$(dirname "$PACOTE")" == "$BASE/fulcrum_candidatos_teste" ]] || exit 2
DEST="$BASE/fulcrum_instalacoes_teste"
[[ ! -L "$DEST" ]] || exit 1
mkdir -p -m 700 "$DEST"
chmod 700 "$DEST"
STAGE=$(mktemp -d "$DEST/.preparacao.XXXXXX")
trap 'rm -rf -- "$STAGE"' EXIT
mkdir -m 700 "$STAGE/pacote"
cp -- "$PACOTE"/{fulcrum.tar.gz,proventus.tar.gz,fulcrum.lista,proventus.lista,commits.txt,SHA256SUMS} "$STAGE/pacote/"
mkdir "$STAGE/fulcrum_candidatos_teste"
mv "$STAGE/pacote" "$STAGE/fulcrum_candidatos_teste/pacote"
COPIA="$STAGE/fulcrum_candidatos_teste/pacote"
bash "$(dirname "$0")/verificar_conteudo_candidatos.sh" "$COPIA"
for nome in fulcrum proventus; do
 origem="$BASE/${nome}_app_teste"
 alvo="$STAGE/${nome}_app_teste"
 [[ -d "$origem" && ! -L "$origem" && -f "$origem/.env" && ! -L "$origem/.env" ]] || exit 1
 mkdir "$alvo"
 tar --extract --gzip --file="$COPIA/$nome.tar.gz" --directory="$alvo" --no-same-owner --no-same-permissions
 [[ -f "$alvo/public/index.php" && ! -e "$alvo/.env" ]] || exit 1
 install -m 600 "$origem/.env" "$alvo/.env"
 mkdir -p -m 700 "$alvo/sessoes"
 printf 'homologacao\n' > "$alvo/.manutencao"
 find "$alvo" -type f -name '*.php' -print0 > "$STAGE/$nome.php-lista"
 while IFS= read -r -d '' arquivo; do php -l "$arquivo"; done < "$STAGE/$nome.php-lista" > "$STAGE/$nome.lint"
 rm "$STAGE/$nome.php-lista"
 if grep -v '^No syntax errors detected in ' "$STAGE/$nome.lint" | grep -q .; then exit 1; fi
done
cp "$COPIA/commits.txt" "$STAGE/commits.txt"
rm -rf -- "$STAGE/fulcrum_candidatos_teste"
FINAL="$DEST/instalacao_$(date -u +%Y%m%d_%H%M%S)_$$"
mv -T -- "$STAGE" "$FINAL"
printf 'Instalacao preparada, sem ativacao: %s\n' "$FINAL"
