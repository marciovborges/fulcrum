#!/bin/bash
set -euo pipefail
export LC_ALL=C
[[ $# == 1 ]] || exit 2
DIR=$(cd "$1" && pwd -P)
php "$(dirname "$0")/validar_candidatos_homologacao.php" "$DIR"
TMP=$(mktemp -d)
trap 'rm -rf -- "$TMP"' EXIT
for nome in fulcrum proventus; do
 arquivo="$DIR/$nome.tar.gz"
 gzip -t "$arquivo"
 tar --quoting-style=escape -tzf "$arquivo" > "$TMP/lista"
 cmp "$TMP/lista" "$DIR/$nome.lista"
 tar --quoting-style=escape -tvzf "$arquivo" > "$TMP/tipos"
 awk 'substr($0,1,1)!="-" && substr($0,1,1)!="d" {exit 1}' "$TMP/tipos"
 if grep -Fq '\' "$TMP/lista"; then exit 1; fi
 if sort "$TMP/lista" | uniq -d | grep -q .; then exit 1; fi
 echo "Conteudo e tipos de $nome: OK"
done
