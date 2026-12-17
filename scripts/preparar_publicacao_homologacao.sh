#!/bin/bash
set -euo pipefail
umask 077
[[ $# == 1 && ! -L "$1" ]] || exit 2
BASE=$(cd "$(dirname "$0")/../.." && pwd -P)
[[ "$(basename "$(cd "$(dirname "$0")/.." && pwd -P)")" == fulcrum_app_teste ]] || exit 2
I=$(cd "$1" && pwd -P)
[[ "$(dirname "$I")" == "$BASE/fulcrum_instalacoes_teste" ]] || exit 2
[[ ! -e "$I/publicacao" && ! -L "$I/publicacao" ]] || exit 1
T=$(mktemp -d "$I/.publicacao.XXXXXX")
trap 'rm -rf -- "$T"' EXIT
for nome in fulcrum proventus; do
 P="$I/${nome}_app_teste/public"
 D="$T/$nome-teste"
 [[ -d "$P" && ! -L "$P" && -f "$P/index.php" && ! -L "$P/index.php" ]] || exit 1
 mkdir "$D"
 printf "<?php require dirname(__DIR__, 2) . '/%s_app_teste/public/index.php';\n" "$nome" > "$D/index.php"
 printf 'Options -Indexes\nDirectoryIndex index.php\n' > "$D/.htaccess"
 if [[ "$nome" == fulcrum ]]; then
  [[ -f "$P/.htaccess" && ! -L "$P/.htaccess" ]] || exit 1
  cp "$P/.htaccess" "$D/.htaccess"
 fi
 find "$P" -mindepth 1 -print0 > "$T/lista"
 while IFS= read -r -d '' f; do
  [[ ! -L "$f" ]] || exit 1
  rel="${f#"$P/"}"
  [[ "$rel" != index.php && "$rel" != .htaccess ]] || continue
  [[ "$rel" =~ ^[a-zA-Z0-9_-]+(/[a-zA-Z0-9_-]+)*([.][a-zA-Z0-9_-]+)*$ ]] || exit 1
  if [[ -d "$f" ]]; then mkdir -p "$D/$rel"; continue; fi
  [[ -f "$f" ]] || exit 1
  case "$rel" in *.css|*.js|*.png|*.jpg|*.jpeg|*.svg|*.ico|*.webp|*.woff|*.woff2|*.ttf) ;; *) echo "Recurso publico nao previsto: $rel" >&2; exit 1;; esac
  mkdir -p "$(dirname "$D/$rel")"
  install -m 644 "$f" "$D/$rel"
 done < "$T/lista"
 chmod 644 "$D/index.php" "$D/.htaccess"
 php -l "$D/index.php"
done
rm "$T/lista"
mv -T "$T" "$I/publicacao"
trap - EXIT
echo 'Publicacao preparada em area privada; nenhum diretorio publico alterado.'
