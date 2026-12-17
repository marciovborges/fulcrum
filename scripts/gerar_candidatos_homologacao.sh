#!/bin/bash
set -euo pipefail
umask 077
[[ $# == 3 ]] || exit 2
BASE=$(cd "$1" && pwd -P)
[[ "$2" =~ ^[a-f0-9]{40}$ && "$3" =~ ^[a-f0-9]{40}$ ]] || exit 2
DEST="$BASE/fulcrum_candidatos_teste"
[[ ! -L "$DEST" ]] || exit 1
mkdir -p -m 700 "$DEST"
chmod 700 "$DEST"
STAGE=$(mktemp -d "$DEST/.preparacao.XXXXXX")
trap 'rm -rf -- "$STAGE"' EXIT
for nome in fulcrum proventus; do
 repo="$BASE/${nome}_repositorio"
 sha="$2"
 [[ "$nome" != proventus ]] || sha="$3"
 [[ -d "$repo" && ! -L "$repo" ]] || exit 1
 [[ "$(git -C "$repo" rev-parse "$sha^{commit}")" == "$sha" ]] || exit 1
 git -C "$repo" archive --format=tar "$sha" | gzip > "$STAGE/$nome.tar.gz"
 gzip -t "$STAGE/$nome.tar.gz"
 tar -tzf "$STAGE/$nome.tar.gz" > "$STAGE/$nome.lista"
 grep -qx 'public/index.php' "$STAGE/$nome.lista"
 if grep -Eq '(^|/)\.env$|(^|/)\.git(/|$)' "$STAGE/$nome.lista"; then exit 1; fi
 printf '%s %s\n' "$nome" "$sha" >> "$STAGE/commits.txt"
done
(cd "$STAGE"; sha256sum fulcrum.tar.gz proventus.tar.gz fulcrum.lista proventus.lista commits.txt > SHA256SUMS; sha256sum -c --strict SHA256SUMS)
FINAL="$DEST/candidato_$(date -u +%Y%m%d_%H%M%S)_$$"
mv -T -- "$STAGE" "$FINAL"
printf 'Candidatos preparados: %s\n' "$FINAL"
