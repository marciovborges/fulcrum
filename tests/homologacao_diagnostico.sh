#!/bin/bash
set -euo pipefail
base=$(cd "$(dirname "$0")/.." && pwd)
tmp=$(mktemp -d)
trap 'rm -rf "$tmp"' EXIT
mkdir -p "$tmp/f/scripts" "$tmp/p/scripts" "$tmp/runner"
cp "$base/scripts/homologacao_diagnostico.sh" "$tmp/runner/"
printf '<?php echo "FULCRUM_EXECUTADO\\n"; exit((int)getenv("F_STATUS"));\n' > "$tmp/f/scripts/diagnostico.php"
printf '<?php echo "PROVENTUS_EXECUTADO\\n"; exit((int)getenv("P_STATUS"));\n' > "$tmp/p/scripts/verificar_instalacao.php"
printf '<?php echo "CONFIG_EXECUTADA\\n"; exit((int)getenv("C_STATUS"));\n' > "$tmp/runner/homologacao_configuracao.php"
mkdir "$tmp/bin"
for t in bash gzip tar sha256sum gpg flock mysqldump mysql; do printf '#!/bin/sh\nexit 0\n' > "$tmp/bin/$t"; chmod +x "$tmp/bin/$t"; done
ln -s "$(command -v php)" "$tmp/bin/php"
ln -s "$(command -v dirname)" "$tmp/bin/dirname"
run(){ PATH="$tmp/bin" /bin/sh "$tmp/runner/homologacao_diagnostico.sh" "$tmp/f" "$tmp/p" "${1:-1}" > "$tmp/out"; }
export F_STATUS=0 P_STATUS=0 C_STATUS=0
run
for marker in FULCRUM_EXECUTADO PROVENTUS_EXECUTADO CONFIG_EXECUTADA; do grep -q "$marker" "$tmp/out"; done
echo 'OK: diagnostico conjunto'
for var in F_STATUS P_STATUS C_STATUS; do
 export "$var=1"
 if run; then exit 1; fi
 for marker in FULCRUM_EXECUTADO PROVENTUS_EXECUTADO CONFIG_EXECUTADA; do grep -q "$marker" "$tmp/out"; done
 export "$var=0"
 echo "OK: falha propagada $var"
done
rm "$tmp/bin/gpg"
if run; then exit 1; fi
grep -q 'gpg: FALHA' "$tmp/out"
echo 'OK: ferramenta ausente'
if run 01; then exit 1; else [[ $? == 2 ]]; fi
echo 'OK: identificador invalido'
