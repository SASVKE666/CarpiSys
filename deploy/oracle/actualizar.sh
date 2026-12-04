#!/usr/bin/env bash
# Actualiza CarpiSys en el servidor a lo último de la rama (main por defecto):
#   sudo bash /var/www/carpisys/deploy/oracle/actualizar.sh
set -euo pipefail
DIR=/var/www/carpisys
RAMA="${CARPISYS_RAMA:-main}"
cd "$DIR"

/usr/local/bin/carpisys-respaldo          # respaldo antes de tocar nada
php artisan down --retry=30
trap 'php artisan up' EXIT

git fetch origin "$RAMA"
git checkout "$RAMA"
git pull --ff-only
export COMPOSER_ALLOW_SUPERUSER=1
composer install --no-dev --optimize-autoloader --no-interaction
npm ci
npm run build
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
chown -R www-data:www-data storage bootstrap/cache
systemctl reload php8.4-fpm
echo "Actualizado a $(git log --oneline -1)"
