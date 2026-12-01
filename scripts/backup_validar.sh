#!/bin/bash
set -euo pipefail
[[ $# == 1 && -d "$1" && ! -L "$1" ]] || exit 1
(
 cd "$1"
 [[ -f SHA256SUMS && ! -L SHA256SUMS && -s SHA256SUMS ]]
 declare -A vistos=()
 while IFS= read -r linha || [[ -n "$linha" ]]; do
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
 while IFS= read -r linha || [[ -n "$linha" ]]; do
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
 lista=$(tar -tzf arquivos.tar.gz) || exit 1
 [[ -n "$lista" ]] || exit 1
 grep -Fxq 'fulcrum_app/' <<< "$lista" || exit 1
 grep -Fxq 'public_html/fulcrum/' <<< "$lista" || exit 1
 sha256sum -c --strict SHA256SUMS
)
