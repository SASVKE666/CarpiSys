#!/usr/bin/env bash
# Instala CarpiSys en un servidor Ubuntu 24.04 (pensado para la VM Always Free de Oracle Cloud).
# Se corre UNA vez, como root, después de apuntar el dominio a la IP pública del servidor:
#
#   curl -fsSL https://raw.githubusercontent.com/SASVKE666/carpisys/main/deploy/oracle/instalar.sh -o instalar.sh
#   sudo bash instalar.sh carpisys-taller.duckdns.org tu-correo@ejemplo.com
#
# Deja: PHP 8.4 + Nginx + MySQL, CarpiSys en /var/www/carpisys, HTTPS con Let's Encrypt,
# puertos 80/443 abiertos en el firewall de la VM y un respaldo diario de la base de datos.
set -euo pipefail

DOMINIO="${1:-}"
CORREO="${2:-}"
REPO="${CARPISYS_REPO:-https://github.com/SASVKE666/carpisys.git}"
RAMA="${CARPISYS_RAMA:-main}"
DIR=/var/www/carpisys
DB=carpisys
DB_USER=carpisys

if [[ $EUID -ne 0 ]]; then echo "Córrelo con sudo."; exit 1; fi
if [[ -z "$DOMINIO" || -z "$CORREO" ]]; then
  echo "Uso: sudo bash instalar.sh <dominio> <correo para Let's Encrypt>"; exit 1
fi

paso() { echo; echo "==> $*"; }

# La VM gratuita más chica (VM.Standard.E2.1.Micro) tiene 1 GB de RAM: sin swap, compilar
# la interfaz (npm run build) se queda sin memoria.
if [[ $(free -m | awk '/^Mem:/{print $2}') -lt 2048 && ! -f /swapfile ]]; then
  paso "Memoria de intercambio de 2 GB (la VM tiene poca RAM)"
  fallocate -l 2G /swapfile && chmod 600 /swapfile && mkswap /swapfile && swapon /swapfile
  echo '/swapfile none swap sw 0 0' >> /etc/fstab
fi

paso "Paquetes del sistema (PHP 8.4, Nginx, MySQL, Node 22)"
export DEBIAN_FRONTEND=noninteractive
apt-get update -y
apt-get install -y software-properties-common ca-certificates curl git unzip iptables-persistent
add-apt-repository -y ppa:ondrej/php
apt-get update -y
apt-get install -y nginx mysql-server \
  php8.4-fpm php8.4-cli php8.4-mysql php8.4-mbstring php8.4-xml php8.4-curl \
  php8.4-zip php8.4-bcmath php8.4-intl php8.4-sqlite3
if ! command -v node >/dev/null || [[ "$(node -v | cut -c2- | cut -d. -f1)" -lt 22 ]]; then
  curl -fsSL https://deb.nodesource.com/setup_22.x | bash -
  apt-get install -y nodejs
fi
if ! command -v composer >/dev/null; then
  curl -fsSL https://getcomposer.org/installer -o /tmp/composer-setup.php
  php /tmp/composer-setup.php --install-dir=/usr/local/bin --filename=composer
fi

paso "Firewall de la VM: abrir 80 y 443 (además de la regla en la lista de seguridad de Oracle)"
for p in 443 80; do
  iptables -C INPUT -p tcp -m state --state NEW --dport "$p" -j ACCEPT 2>/dev/null \
    || iptables -I INPUT 6 -p tcp -m state --state NEW --dport "$p" -j ACCEPT
done
netfilter-persistent save

paso "Base de datos MySQL (solo accesible desde el propio servidor)"
if [[ -f "$DIR/.env" ]] && grep -q '^DB_PASSWORD=' "$DIR/.env"; then
  DB_PASS="$(grep '^DB_PASSWORD=' "$DIR/.env" | cut -d= -f2-)"
else
  DB_PASS="$(openssl rand -hex 16)"
fi
mysql <<SQL
CREATE DATABASE IF NOT EXISTS \`$DB\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '$DB_USER'@'localhost' IDENTIFIED BY '$DB_PASS';
ALTER USER '$DB_USER'@'localhost' IDENTIFIED BY '$DB_PASS';
GRANT ALL PRIVILEGES ON \`$DB\`.* TO '$DB_USER'@'localhost';
FLUSH PRIVILEGES;
SQL

paso "Código de CarpiSys en $DIR"
if [[ -d "$DIR/.git" ]]; then
  git -C "$DIR" fetch origin "$RAMA" && git -C "$DIR" checkout "$RAMA" && git -C "$DIR" pull --ff-only
else
  git clone --branch "$RAMA" "$REPO" "$DIR"
fi
cd "$DIR"

if [[ ! -f .env ]]; then
  cp .env.example .env
fi
ajustar() { # ajustar CLAVE valor  -> fija CLAVE=valor en .env
  if grep -qE "^#? ?$1=" .env; then sed -i -E "s|^#? ?$1=.*|$1=$2|" .env; else echo "$1=$2" >> .env; fi
}
ajustar APP_ENV production
ajustar APP_DEBUG false
ajustar APP_URL "https://$DOMINIO"
ajustar LOG_LEVEL warning
ajustar DB_CONNECTION mysql
ajustar DB_HOST 127.0.0.1
ajustar DB_PORT 3306
ajustar DB_DATABASE "$DB"
ajustar DB_USERNAME "$DB_USER"
ajustar DB_PASSWORD "$DB_PASS"
ajustar SESSION_SECURE_COOKIE true
chmod 640 .env

paso "Dependencias y compilación"
export COMPOSER_ALLOW_SUPERUSER=1
composer install --no-dev --optimize-autoloader --no-interaction
grep -q '^APP_KEY=base64' .env || php artisan key:generate --force
npm ci
npm run build
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
chown -R www-data:www-data storage bootstrap/cache
chgrp www-data .env

paso "Nginx"
sed "s|__DOMINIO__|$DOMINIO|g; s|__DIR__|$DIR|g" "$DIR/deploy/oracle/nginx-carpisys.conf" > /etc/nginx/sites-available/carpisys
ln -sf /etc/nginx/sites-available/carpisys /etc/nginx/sites-enabled/carpisys
rm -f /etc/nginx/sites-enabled/default
nginx -t
systemctl reload nginx

paso "HTTPS con Let's Encrypt"
apt-get install -y certbot python3-certbot-nginx
certbot --nginx -d "$DOMINIO" -m "$CORREO" --agree-tos --non-interactive --redirect

paso "Respaldo diario de la base de datos (03:30, se guardan 14 días)"
install -m 750 "$DIR/deploy/oracle/respaldo.sh" /usr/local/bin/carpisys-respaldo
echo "30 3 * * * root /usr/local/bin/carpisys-respaldo" > /etc/cron.d/carpisys-respaldo

echo
echo "Listo: https://$DOMINIO"
echo "Crea la primera carpintería y su administrador:"
echo "  cd $DIR && sudo -u www-data php artisan carpisys:crear-usuario --rol=admin"
