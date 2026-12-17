#!/bin/sh
set -eu
tmp=$(mktemp -d)
trap 'rm -rf "$tmp"' EXIT
touch "$tmp/trava"
exec 9<>"$tmp/trava"
flock -x -n 9
php -r '$f=fopen("php://fd/9","r"); if (!$f || !flock($f,LOCK_EX|LOCK_NB)) exit(1); $a=fstat($f); $b=stat($argv[1]); if ($a["ino"]!==$b["ino"] || $a["dev"]!==$b["dev"]) exit(2);' "$tmp/trava"
if flock -x -n "$tmp/trava" true; then exit 3; fi
echo "Descritor herdado e exclusividade: OK"
