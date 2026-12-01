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
(
 cd "$SRC"
 [[ -f SHA256SUMS && ! -L SHA256SUMS && -s SHA256SUMS ]]
 declare -A vistos=()
 while IFS= read -r linha; do
  [[ "$linha" =~ ^[a-f0-9]{64}\ \ (\./)?(central\.sql\.gz|org_[0-9]+\.sql\.gz|arquivos\.tar\.gz|inventario\.txt|data-utc\.txt)$ ]] || exit 1
  nome="${BASH_REMATCH[2]}"
  [[ -z "${vistos[$nome]+x}" && -f "$nome" && ! -L "$nome" ]] || exit 1
  vistos[$nome]=1
 done < SHA256SUMS
 for nome in central.sql.gz arquivos.tar.gz inventario.txt data-utc.txt; do
  [[ -n "${vistos[$nome]+x}" ]] || exit 1
 done
 for arquivo in ./* ./.[!.]* ./..?*; do
  [[ -e "$arquivo" || -L "$arquivo" ]] || continue
  nome="${arquivo#./}"
  [[ "$nome" == SHA256SUMS || -n "${vistos[$nome]+x}" ]] || exit 1
 done
 declare -A bancos=()
 while IFS= read -r linha; do
  [[ "$linha" =~ ^(central|org_[1-9][0-9]*)\ ([A-Za-z0-9_]+)$ ]] || exit 1
  rotulo="${BASH_REMATCH[1]}"
  [[ -z "${bancos[$rotulo]+x}" && -n "${vistos[$rotulo.sql.gz]+x}" ]] || exit 1
  bancos[$rotulo]=1
 done < inventario.txt
 [[ -n "${bancos[central]+x}" ]]
 for nome in "${!vistos[@]}"; do
  if [[ "$nome" == *.sql.gz ]]; then
   rotulo="${nome%.sql.gz}"
   [[ -n "${bancos[$rotulo]+x}" ]] || exit 1
   gzip -t -- "$nome"
  fi
 done
 gzip -t -- arquivos.tar.gz
 sha256sum -c --strict SHA256SUMS
)
STAGE=$(mktemp -d "$OUT/.cifra.XXXXXXXX")
trap 'rm -rf -- "$STAGE"' EXIT
trap 'exit 1' HUP INT TERM
tar -czf - -C "$DEST" "$NOME" | gpg --batch --no-tty --trust-model always --cipher-algo AES256 --recipient "$FPR!" --output "$STAGE/$NOME.tar.gz.gpg" --encrypt
test -s "$STAGE/$NOME.tar.gz.gpg"
(cd "$STAGE" && sha256sum "$NOME.tar.gz.gpg" > SHA256SUMS && sha256sum -c SHA256SUMS)
mv -T -- "$STAGE" "$OUT/$NOME"
echo "Backup cifrado: $OUT/$NOME"
