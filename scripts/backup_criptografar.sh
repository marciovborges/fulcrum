#!/bin/bash
set -euo pipefail
umask 077
BASE=$(CDPATH= cd -- "$(dirname "$0")/../.." && pwd)
DEST="$BASE/fulcrum_backups"
OUT="$BASE/fulcrum_backups_cifrados"
export GNUPGHOME="$BASE/fulcrum_gpg"
FPR=775BDC160AF84895FC2598FAA4501BE5C486D1C0
[[ $# == 1 && "$1" =~ ^backup_[0-9]{8}T[0-9]{6}Z_[0-9]+$ ]] || { echo "Informe o nome do backup." >&2; exit 1; }
NOME="$1"
SRC="$DEST/$NOME"
[[ -d "$SRC" && ! -L "$SRC" && -d "$GNUPGHOME" ]] || exit 1
mkdir -p "$OUT"
chmod 700 "$OUT"
exec 7>"$OUT/.cifragem.lock"
flock -n 7
[[ ! -e "$OUT/$NOME" ]] || { echo "Backup cifrado ja existe." >&2; exit 1; }
gpg --batch --no-tty --with-colons --list-secret-keys > /dev/null
SECRET=$(gpg --batch --no-tty --with-colons --list-secret-keys)
if grep -q '^sec:' <<< "$SECRET"; then echo "Chave privada presente; abortando." >&2; exit 1; fi
(cd "$SRC" && test -s SHA256SUMS && sha256sum -c SHA256SUMS)
STAGE=$(mktemp -d "$OUT/.cifra.XXXXXXXX")
trap 'rm -rf -- "$STAGE"' EXIT
trap 'exit 1' HUP INT TERM
tar -czf - -C "$DEST" "$NOME" | gpg --batch --no-tty --trust-model always --cipher-algo AES256 --recipient "$FPR!" --output "$STAGE/$NOME.tar.gz.gpg" --encrypt
test -s "$STAGE/$NOME.tar.gz.gpg"
(cd "$STAGE" && sha256sum "$NOME.tar.gz.gpg" > SHA256SUMS && sha256sum -c SHA256SUMS)
mv -T -- "$STAGE" "$OUT/$NOME"
echo "Backup cifrado: $OUT/$NOME"
