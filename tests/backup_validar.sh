#!/bin/bash
set -euo pipefail
umask 077
base=$(CDPATH= cd -- "$(dirname "$0")/.." && pwd)
tmp=$(mktemp -d)
trap 'rm -rf -- "$tmp"' EXIT
mkdir "$tmp/original"
p="$tmp/original"
printf 'SELECT 1;\n' | gzip > "$p/central.sql.gz"
printf 'SELECT 2;\n' | gzip > "$p/org_1.sql.gz"
printf 'central central_teste\norg_1 org_teste\n' > "$p/inventario.txt"
printf '2026-12-01T00:00:00Z\n' > "$p/data-utc.txt"
mkdir -p "$tmp/arvore/fulcrum_app" "$tmp/arvore/public_html/fulcrum"
printf teste > "$tmp/arvore/fulcrum_app/exemplo.txt"
printf teste > "$tmp/arvore/public_html/fulcrum/index.php"
tar -czf "$p/arquivos.tar.gz" -C "$tmp/arvore" fulcrum_app public_html/fulcrum
manifesto(){ (cd "$1" && sha256sum ./*.gz inventario.txt data-utc.txt > SHA256SUMS); }
manifesto "$p"
validar(){ bash "$base/scripts/backup_validar.sh" "$1" > /dev/null 2>&1; }
validar "$p"
echo 'OK: pacote valido'
caso(){ q="$tmp/$1"; cp -a "$p" "$q"; }
rejeitar(){ if validar "$q"; then echo "Pacote invalido aceito: $q" >&2; exit 1; fi; echo "OK: rejeitado ${q##*/}"; }
caso corrompido; printf x >> "$q/central.sql.gz"; rejeitar
caso ausente; rm "$q/org_1.sql.gz"; manifesto "$q"; rejeitar
caso extra; cp "$q/org_1.sql.gz" "$q/org_2.sql.gz"; manifesto "$q"; rejeitar
caso oculto; touch "$q/.extra"; rejeitar
caso duplicado; head -n 1 "$q/SHA256SUMS" >> "$q/SHA256SUMS"; rejeitar
caso caminho; printf '%064d  ../fora\n' 0 >> "$q/SHA256SUMS"; rejeitar
caso link; rm "$q/central.sql.gz"; ln -s "$p/central.sql.gz" "$q/central.sql.gz"; rejeitar
caso gzip; printf invalido > "$q/central.sql.gz"; manifesto "$q"; rejeitar
caso tar; printf invalido | gzip > "$q/arquivos.tar.gz"; manifesto "$q"; rejeitar
caso inventario; printf 'org_2 outro' >> "$q/inventario.txt"; manifesto "$q"; rejeitar
caso inventario_duplicado; printf 'org_1 outro\n' >> "$q/inventario.txt"; manifesto "$q"; rejeitar
caso manifesto_sem_newline; printf '%064d  ../fora' 0 >> "$q/SHA256SUMS"; rejeitar
caso tar_vazio; tar -czf "$q/arquivos.tar.gz" --files-from /dev/null; manifesto "$q"; rejeitar
caso tar_incompleto; tar -czf "$q/arquivos.tar.gz" -C "$tmp/arvore" fulcrum_app; manifesto "$q"; rejeitar
