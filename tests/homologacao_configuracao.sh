#!/bin/bash
set -euo pipefail
umask 077
base=$(cd "$(dirname "$0")/.." && pwd)
tmp=$(mktemp -d)
trap 'rm -rf "$tmp"' EXIT
f="$tmp/f"; p="$tmp/p"
mkdir -p "$f/bootstrap" "$p/bootstrap"
for app in Fulcrum Proventus; do
 if [[ "$app" == Fulcrum ]]; then d="$f"; else d="$p"; fi
 cp "$base/app/Nucleo/Ambiente.php" "$d/Ambiente.php"
 sed -i "s/namespace Fulcrum/namespace $app/" "$d/Ambiente.php"
 printf '<?php require dirname(__DIR__)."/Ambiente.php"; \\%s\\Nucleo\\Ambiente::carregar(dirname(__DIR__)."/.env");\n' "$app" > "$d/bootstrap/iniciar.php"
done
for k in DB_CENTRAL_HOST DB_CENTRAL_NOME DB_CENTRAL_PORTA MFA_CHAVE PROVENTUS_HABILITADO RECUPERACAO_HABILITADA MFA_HABILITADA SESSAO_SEGURA; do unset "$k"; done
key=$(php -r 'echo base64_encode(str_repeat("a",32));')
cat > "$f/.env" <<EOF
DB_CENTRAL_HOST=localhost
DB_CENTRAL_NOME=teste
DB_CENTRAL_PORTA=3306
MFA_CHAVE=$key
PROVENTUS_HABILITADO=true
RECUPERACAO_HABILITADA=true
MFA_HABILITADA=true
SESSAO_SEGURA=true
EOF
cp "$f/.env" "$p/.env"
cp "$f/.env" "$tmp/original"
validar(){ php "$base/scripts/homologacao_configuracao.php" "$f" "$p" > "$tmp/saida"; }
validar
echo 'OK: configuracao compativel'
rejeitar(){ if validar; then echo 'Configuracao invalida aceita' >&2; exit 1; fi; grep -q 'FALHA' "$tmp/saida"; if grep -Fq "$key" "$tmp/saida"; then exit 1; fi; }
for par in 'DB_CENTRAL_HOST=outro' 'DB_CENTRAL_NOME=outro' 'DB_CENTRAL_PORTA=3307' 'MFA_CHAVE=invalida' 'SESSAO_SEGURA=false'; do
 cp "$tmp/original" "$p/.env"
 printf '%s\n' "$par" >> "$p/.env"
 rejeitar
 echo "OK: divergencia ${par%%=*}"
done
cp "$tmp/original" "$p/.env"
for k in PROVENTUS_HABILITADO RECUPERACAO_HABILITADA MFA_HABILITADA SESSAO_SEGURA; do
 cp "$tmp/original" "$f/.env"
 printf '%s=false\n' "$k" >> "$f/.env"
 rejeitar
 echo "OK: requisito $k"
done
cp "$tmp/original" "$f/.env"
validar
