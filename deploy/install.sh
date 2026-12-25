#!/bin/bash
# 99yatra.in (99yatra v8.3) — one-time install / safe re-run on the Oracle server.
# Run from the unzipped folder:  bash 99yatra/deploy/install.sh
set -e
DOM=99yatra.in; ROOT=/var/www/99yatra.in; SRC="$(cd "$(dirname "$0")/.." && pwd)"
echo "== 99yatra.in install =="

FRESH=1; sudo test -f "$ROOT/config.php" && ! sudo grep -q "__DB_PASS__" "$ROOT/config.php" && FRESH=0

if [ $FRESH = 1 ]; then
  while true; do read -s -p "Choose the ADMIN password for 99yatra (min 8, admin phone 9826660155): " AP; echo; [ ${#AP} -ge 8 ] && break; echo "Too short."; done
  DBP=$(openssl rand -hex 16); SK=$(openssl rand -hex 16)
  sudo mysql -e "CREATE DATABASE IF NOT EXISTS yatra CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; CREATE USER IF NOT EXISTS 'yatra'@'localhost' IDENTIFIED BY '$DBP'; ALTER USER 'yatra'@'localhost' IDENTIFIED BY '$DBP'; GRANT ALL PRIVILEGES ON yatra.* TO 'yatra'@'localhost'; FLUSH PRIVILEGES;"
  echo "Database 'yatra' ready."
fi

php -m | grep -qi "^curl$" || { echo "Adding PHP curl (needed for online payments)…"; sudo apt-get install -y -qq php-curl >/dev/null && sudo systemctl restart "$(systemctl list-units --type=service --no-legend | grep -o 'php[0-9.]*-fpm.service' | head -1)"; }
sudo mkdir -p "$ROOT"
if [ $FRESH = 1 ]; then
  sudo rsync -a --exclude deploy/ --exclude .htaccess "$SRC/" "$ROOT/"
  export DBP SK AP
  sudo --preserve-env=DBP,SK,AP php -r '$f=$argv[1]; $q=function($v){return addcslashes((string)$v, "\\\x27");}; $s=file_get_contents($f); $s=str_replace(["__DB_PASS__","__SETUP_KEY__","__ADMIN_PASS__"],[$q(getenv("DBP")),$q(getenv("SK")),$q(getenv("AP"))],$s); file_put_contents($f,$s);' "$ROOT/config.php"
else
  echo "Existing install found: updating files only (config, uploads, private, backups kept)."
  sudo rsync -a --exclude deploy/ --exclude .htaccess --exclude config.php --exclude uploads/ --exclude private/ --exclude backups/ --exclude setup.php "$SRC/" "$ROOT/"
fi

sudo mkdir -p "$ROOT/uploads" "$ROOT/private" "$ROOT/backups"
sudo chown -R www-data:www-data "$ROOT/uploads" "$ROOT/private" "$ROOT/backups"
sudo chown root:www-data "$ROOT/config.php"; sudo chmod 640 "$ROOT/config.php"

if [ $FRESH = 1 ]; then
  ( cd "$ROOT" && sudo --preserve-env=SK -u www-data php -r '$_GET["key"]=getenv("SK"); include "setup.php";' ) && echo
  sudo rm -f "$ROOT/setup.php"; unset AP
  echo "Tables created, admin added. setup.php removed."
fi

SOCK=$(ls /run/php/php*-fpm.sock 2>/dev/null | sort -V | tail -1)
[ -z "$SOCK" ] && { echo "PHP-FPM socket not found"; exit 1; }
sudo sed "s#__PHP_SOCK__#$SOCK#" "$SRC/deploy/99yatra.nginx.conf" | sudo tee /etc/nginx/sites-available/$DOM >/dev/null
[ -L /etc/nginx/sites-enabled/$DOM ] || sudo ln -s /etc/nginx/sites-available/$DOM /etc/nginx/sites-enabled/$DOM
sudo nginx -t && sudo systemctl reload nginx
echo "nginx ready (PHP: $SOCK)."

# daily backup 3 am + reminders every 15 min
CK=$(sudo php -r 'include "/var/www/99yatra.in/config.php"; echo defined("CRON_KEY")?CRON_KEY:"";')
{ sudo crontab -u www-data -l 2>/dev/null | grep -v "99yatra" ; echo "0 3 * * * cd $ROOT && php backup.php >/dev/null 2>&1 # 99yatra"; [ -n "$CK" ] && echo "*/15 * * * * curl -s 'https://$DOM/api.php?a=v7_cron&key=$CK' >/dev/null 2>&1 # 99yatra"; } | sudo crontab -u www-data -
echo "Cron set (backup daily, reminders every 15 min)."

IP=$(getent ahostsv4 $DOM | awk 'NR==1{print $1}'); ME=$(curl -s -4 https://api.ipify.org || true)
if [ -n "$IP" ] && [ "$IP" = "$ME" ]; then
  sudo certbot --nginx -d $DOM -d www.$DOM --redirect --non-interactive --agree-tos -m dharmeshnilgade@gmail.com --keep-until-expiring && echo "SSL done."
  echo "DONE  ->  https://$DOM"
else
  echo "DNS of $DOM points to '$IP', this server is '$ME'. Fix the A records at Spaceship, wait, then run:"
  echo "  sudo certbot --nginx -d $DOM -d www.$DOM --redirect"
  echo "DONE (without SSL for now)"
fi
