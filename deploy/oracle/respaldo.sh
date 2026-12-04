#!/usr/bin/env bash
# Respaldo comprimido de la base de CarpiSys en /var/backups/carpisys (se conservan 14 días).
# instalar.sh lo copia a /usr/local/bin/carpisys-respaldo y lo programa a diario.
# Bájalos a tu computadora de vez en cuando: si la VM se pierde, se pierden con ella.
set -euo pipefail
DIR=/var/www/carpisys
DEST=/var/backups/carpisys
mkdir -p "$DEST"
chmod 700 "$DEST"
leer() { grep "^$1=" "$DIR/.env" | cut -d= -f2- | tr -d '"'; }
ARCHIVO="$DEST/carpisys-$(date +%F_%H%M).sql.gz"
MYSQL_PWD="$(leer DB_PASSWORD)" mysqldump --single-transaction --no-tablespaces \
  -u "$(leer DB_USERNAME)" -h 127.0.0.1 "$(leer DB_DATABASE)" | gzip > "$ARCHIVO"
find "$DEST" -name 'carpisys-*.sql.gz' -mtime +14 -delete

# Copia del más reciente en la carpeta del usuario ubuntu, para bajarlo con scp
if id ubuntu >/dev/null 2>&1; then
  install -m 600 -o ubuntu -g ubuntu "$ARCHIVO" /home/ubuntu/ultimo-respaldo.sql.gz
fi
