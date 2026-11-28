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
 mkdir -p "$PUB/assets"
 rsync -a --delete "$origem/public_html/fulcrum/assets/" "$PUB/assets/" || return 1
 cp "$origem/public_html/fulcrum/index.php" "$PUB/index.php" || return 1
}
saude(){ curl --fail --silent --show-error --max-time 20 https://fulcrum.mxminformatica.com.br/saude | grep -q '"estado":"disponivel"'; }
extrair(){
 b="$1"
 (cd "$b" && sha256sum -c SHA256SUMS) || return 1
 mkdir -p "$TMP/anterior"
 tar -xzf "$b/arquivos.tar.gz" -C "$TMP/anterior" || return 1
 [ -f "$TMP/anterior/fulcrum_app/bootstrap/iniciar.php" ] && [ -f "$TMP/anterior/public_html/fulcrum/index.php" ] && [ -d "$TMP/anterior/public_html/fulcrum/assets" ]
}
