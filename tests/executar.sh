#!/bin/sh
set -eu
cd "$(dirname "$0")/.."
find app bootstrap public tests scripts -type f -name '*.php' | while IFS= read -r arquivo; do php -l "$arquivo" >/dev/null || exit 1; done
for teste in verificar contexto financeiro totp seguranca menu contratos parcelamento parcelas_individuais ajuda situacoes_contratuais indicadores_comerciais interface_cadastros previa_importacao estoque vendas_calculo valores_contratuais; do php "tests/$teste.php"; done
