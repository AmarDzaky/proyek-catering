#!/bin/sh
set -e
cd /var/www/html

# Vercel tidak menyediakan .env dan filesystem container ephemeral.
# Runtime mod_php: env proses dari Vercel tidak masuk ke $_SERVER yang
# dibaca Laravel (APP_URL/APP_KEY/DB_* jadi terabaikan dan url()
# jatuh ke skema http internal). Karena itu tulis env yang relevan
# ke .env agar terbaca oleh Laravel saat melayani request web.
: > .env
printenv | grep -E '^(APP_|DB_|LOG_|SESSION_|CACHE_|QUEUE_|MAIL_|VITE_|ASSET_)' | sort >> .env || true

# Tanpa APP_KEY dari env, pakai kunci sekali-jalan agar aplikasi bisa boot
# (set APP_KEY yang tetap di Environment Variables Vercel untuk permanen).
if [ -z "${APP_KEY:-}" ]; then
  generated="$(php artisan key:generate --show --no-interaction 2>/dev/null || true)"
  if [ -n "$generated" ]; then
    echo "APP_KEY=$generated" >> .env
    export APP_KEY="$generated"
    echo "APP_KEY kosong di env - memakai kunci sekali-jalan"
  fi
fi

# Siapkan file sqlite bila memakai sqlite (default lokal).
if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ]; then
  file="${DB_DATABASE:-/var/www/html/database/database.sqlite}"
  case "$file" in
    /*) ;;
    *) file="/var/www/html/$file" ;;
  esac
  mkdir -p "$(dirname "$file")"
  touch "$file"
fi

php artisan migrate --force --no-interaction || echo "migrasi gagal/dilewati - cek konfigurasi DB"

chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true
if [ -f /var/www/html/database/database.sqlite ]; then
  chown www-data:www-data /var/www/html/database/database.sqlite || true
fi

exec "$@"
