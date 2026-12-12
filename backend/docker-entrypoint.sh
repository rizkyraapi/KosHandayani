#!/usr/bin/env bash
set -euo pipefail

mkdir -p \
  /var/www/html/storage/app/public \
  /var/www/html/storage/app/private/rental_documents \
  /var/www/html/storage/app/private/expense_receipts \
  /var/www/html/storage/framework/cache/data \
  /var/www/html/storage/framework/sessions \
  /var/www/html/storage/framework/views \
  /var/www/html/storage/logs

chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache

# Ensure public storage symlink exists
php artisan storage:link --force >/dev/null 2>&1 || true

if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
  echo "[Backend] Waiting for MySQL database..."
  until php -r "new PDO('mysql:host=' . getenv('DB_HOST') . ';port=' . (getenv('DB_PORT') ?: '3306') . ';dbname=' . getenv('DB_DATABASE'), getenv('DB_USERNAME'), getenv('DB_PASSWORD'));" >/dev/null 2>&1; do
    sleep 2
  done

  echo "[Backend] Running database migrations..."
  php artisan migrate --force --no-interaction

  if [ "${RUN_SEEDERS:-false}" = "true" ]; then
    echo "[Backend] Running database seeders..."
    php artisan db:seed --force --no-interaction || true
  fi
fi

php artisan config:clear >/dev/null 2>&1 || true
php artisan route:clear >/dev/null 2>&1 || true
php artisan view:clear >/dev/null 2>&1 || true

exec "$@"
