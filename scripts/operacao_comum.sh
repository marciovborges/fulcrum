# Funcoes compartilhadas; executar somente pelos scripts operacionais.
BASE=$(CDPATH= cd -- "$(dirname "$0")/../.." && pwd)
REPO="$BASE/fulcrum_repositorio"
APP="$BASE/fulcrum_app"
PUB="$BASE/public_html/fulcrum"
DEST="$BASE/fulcrum_backups"
[ -f "$APP/.env" ] && [ -f "$PUB/index.php" ] && [ -d "$REPO/.git" ] || exit 1
mkdir -p "$DEST"
LOCK="$DEST/.publicacao-lock"
mkdir "$LOCK" || { echo "Operacao concorrente ou trava residual." >&2; exit 1; }
TMP=''
cleanup(){ [ -z "$TMP" ] || rm -rf -- "$TMP"; rmdir "$LOCK"; }
trap cleanup EXIT
trap 'exit 1' HUP INT TERM
TMP=$(mktemp -d "$DEST/.publicacao.XXXXXXXX")
# Somente caminhos gerenciados; .env e .htaccess nunca sao publicados.
aplicar(){
 origem="$1"
 for d in app bootstrap database vendor; do
  if [ -d "$origem/fulcrum_app/$d" ]; then
   mkdir -p "$APP/$d"
   rsync -a --delete "$origem/fulcrum_app/$d/" "$APP/$d/" || return 1
  elif [ "$d" = vendor ]; then
   rm -rf -- "$APP/vendor" || return 1
  else return 1
  fi
 done
 for f in composer.json composer.lock; do
  if [ -f "$origem/fulcrum_app/$f" ]; then cp "$origem/fulcrum_app/$f" "$APP/$f" || return 1
  else rm -f -- "$APP/$f" || return 1; fi
 done
 mkdir -p "$PUB/assets" || return 1
 rsync -a --chmod=D755,F644 --delete "$origem/public_html/fulcrum/assets/" "$PUB/assets/" || return 1
 cp "$origem/public_html/fulcrum/index.php" "$PUB/index.php" || return 1
 chmod 644 "$PUB/index.php" || return 1
}
saude(){
 url=https://fulcrum.mxminformatica.com.br
 curl --fail --silent --show-error --max-time 20 "$url/saude" > "$TMP/saude.json" || return 1
 grep -q '"estado":"disponivel"' "$TMP/saude.json" || return 1
 for recurso in css/estilo.css js/interface.js; do
  hash=$(sha256sum "$PUB/assets/$recurso") || return 1
  hash=${hash%% *}
  versao=$(printf '%s' "$hash" | cut -c1-16)
  tipo=$(curl --fail --silent --show-error --max-time 20 -o "$TMP/recurso" -w '%{content_type}' "$url/assets/$recurso?v=$versao") || return 1
  case "$recurso:$tipo" in css/*:text/css*|js/*:application/javascript*|js/*:application/x-javascript*|js/*:text/javascript*) ;; *) echo "Tipo invalido: $recurso" >&2; return 1;; esac
  cmp -s "$PUB/assets/$recurso" "$TMP/recurso" || { echo "Recurso HTTP divergente: $recurso" >&2; return 1; }
 done
}
extrair(){
 b="$1"
 (cd "$b" && sha256sum -c SHA256SUMS) || return 1
 mkdir -p "$TMP/anterior"
 tar -xzf "$b/arquivos.tar.gz" -C "$TMP/anterior" || return 1
 [ -f "$TMP/anterior/fulcrum_app/bootstrap/iniciar.php" ] && [ -f "$TMP/anterior/public_html/fulcrum/index.php" ] && [ -d "$TMP/anterior/public_html/fulcrum/assets" ]
}

# Preserva manutencao manual preexistente; falhas deixam o marcador ativo.
manutencao_iniciar(){
 MANUTENCAO_PROPRIA=0
 if [ ! -f "$APP/.manutencao" ]; then
  touch "$APP/.manutencao" || return 1
  MANUTENCAO_PROPRIA=1
 fi
 manutencao_verificar
}
manutencao_verificar(){
 codigo=$(curl --silent --show-error --max-time 20 -o "$TMP/manutencao.html" -w '%{http_code}' https://fulcrum.mxminformatica.com.br/login) || return 1
 [ "$codigo" = 503 ] && grep -q 'Manutenção temporária' "$TMP/manutencao.html"
}
manutencao_finalizar(){
 manutencao_verificar || return 1
 if [ "$MANUTENCAO_PROPRIA" = 1 ]; then rm -f "$APP/.manutencao" || return 1; fi
}
# Recusa arquivos anteriores ao mecanismo de bloqueio.
suporta_manutencao(){
 grep -Fq "is_file(\$manutencao)" "$1/public_html/fulcrum/index.php"
}

# Trava estavel, mantida pelo descritor 9 ate a saida do processo.
drenar_requisicoes(){
 grep -Fq '.requisicoes.lock' "$PUB/index.php" || { echo "Versao instalada sem controle de concorrencia." >&2; return 1; }
 [ -f "$APP/.requisicoes.lock" ] || return 1
 exec 9<>"$APP/.requisicoes.lock"
 flock -x -w 120 9 || { echo "Tempo limite de drenagem; manutencao preservada." >&2; return 1; }
 echo "Bloqueio exclusivo adquirido."
}
suporta_concorrencia(){
 suporta_manutencao "$1" && grep -Fq '.requisicoes.lock' "$1/public_html/fulcrum/index.php"
}
