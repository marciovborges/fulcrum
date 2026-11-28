#!/bin/sh
set -eu
cd "$(dirname "$0")/.."
find app bootstrap public tests -type f -name '*.php' -exec php -l {} \;
# O lint acima é complementado por um laço que interrompe em qualquer falha.
find app bootstrap public tests -type f -name '*.php' | while IFS= read -r arquivo; do php -l "$arquivo" >/dev/null || exit 1; done
php tests/verificar.php
php tests/contexto.php
php tests/financeiro.php
