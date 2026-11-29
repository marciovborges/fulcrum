#!/bin/sh
set -eu
umask 077
modo="${1:-}"
case "$modo" in --verificar|--confirmo-manutencao) ;; *) echo "Uso: sh scripts/publicar.sh --verificar|--confirmo-manutencao"; exit 1;; esac
. "$(dirname "$0")/operacao_comum.sh"
cd "$REPO"
[ "$(git branch --show-current)" = desenvolvimento/core-0.1.0 ]
[ -z "$(git status --porcelain)" ] || { echo "Repositorio com alteracoes locais."; exit 1; }
# Uma atualizacao estrutural fixa o candidato ate a publicacao.
if [ -f "$DEST/migracao-comercial-pendente.txt" ]; then
 [ -f "$APP/.manutencao" ] || { echo "Migracao pendente sem manutencao." >&2; exit 1; }
 [ "$(sed -n '1p' "$DEST/migracao-comercial-pendente.txt")" = "$(git rev-parse HEAD)" ] || { echo "Commit diferente do candidato migrado." >&2; exit 1; }
else
 git pull --ff-only origin desenvolvimento/core-0.1.0
fi
git rev-parse HEAD > "$TMP/commit"
[ ! -e "$DEST/migracao-comercial-pendente.txt" ] || [ -f "$APP/.manutencao" ]
composer validate --no-check-publish
composer install --no-interaction --prefer-dist
composer check-platform-reqs
composer audit
sh tests/executar.sh
mkdir "$TMP/cred"
php scripts/backup_inventario.php "$APP" "$TMP/cred" > "$TMP/lista"
# Usa configuracao instalada com codigo candidato em diretorio privado.
mkdir -p "$TMP/candidato"
git archive HEAD | tar -x -C "$TMP/candidato"
cp "$APP/.env" "$TMP/candidato/.env"
while read -r rotulo banco; do
 if [ "$rotulo" = central ]; then
  php "$TMP/candidato/scripts/migracoes.php" central listar > "$TMP/migracoes"
 else
  php "$TMP/candidato/scripts/migracoes.php" organizacao listar "${rotulo#org_}" > "$TMP/migracoes"
 fi
 awk -F '\t' 'NF!=2 || $2!="REGISTRADA"{erro=1} END{exit(erro || NR==0)}' "$TMP/migracoes"
done < "$TMP/lista"
echo "Pre-validacao concluida: $(cat "$TMP/commit")"
[ "$modo" = --confirmo-manutencao ] || exit 0
echo "Confirme que operacoes em andamento e tarefas externas foram encerradas."
saude
manutencao_iniciar
drenar_requisicoes
manutencao_verificar
sh scripts/backup_interno.sh --confirmo-escritas-suspensas > "$TMP/backup.log"
cat "$TMP/backup.log"
B=$(sed -n 's/^Backup concluido: //p' "$TMP/backup.log")
case "$B" in "$DEST"/backup_*) ;; *) exit 1;; esac
extrair "$B"
suporta_concorrencia "$TMP/anterior" || { echo "Backup sem barreira de manutencao; interrompido." >&2; exit 1; }
mkdir -p "$TMP/novo/fulcrum_app" "$TMP/novo/public_html/fulcrum"
cp -a app bootstrap database vendor composer.json composer.lock "$TMP/novo/fulcrum_app/"
cp -a public/assets public/index.php "$TMP/novo/public_html/fulcrum/"
printf '%s\n%s\n' "PUBLICACAO_EM_ANDAMENTO" "$B" > "$DEST/ultima-publicacao.txt"
suporta_concorrencia "$TMP/novo" || exit 1
if aplicar "$TMP/novo" && manutencao_verificar && saude; then
 printf '%s\n%s\n' "$(cat "$TMP/commit")" "$B" > "$DEST/ultima-publicacao.txt"
 manutencao_finalizar
 if [ -f "$DEST/migracao-comercial-pendente.txt" ]; then
  historico="$DEST/migracao-comercial-publicada-$(date -u +%Y%m%dT%H%M%SZ)-$(cat "$TMP/commit").txt"
  [ ! -e "$historico" ] || exit 1
  mv "$DEST/migracao-comercial-pendente.txt" "$historico"
 fi
 echo "Publicacao concluida."
else
 echo "Falha na publicacao; tentando retorno dos arquivos." >&2
 if aplicar "$TMP/anterior" && manutencao_verificar && saude; then printf '%s\n%s\n' "ROLLBACK_SEM_COMMIT_IDENTIFICADO" "$B" > "$DEST/ultima-publicacao.txt"; echo "Retorno concluido." >&2; else echo "Retorno falhou. Mantenha manutencao e restaure manualmente: $B" >&2; fi
 exit 1
fi
