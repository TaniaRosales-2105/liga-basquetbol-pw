#!/usr/bin/env bash
set -e

mkdir -p /app/storage/app/public/logos
mkdir -p /app/bootstrap/cache

php artisan package:discover --ansi || true
php artisan storage:link || true
php artisan migrate --force
php artisan db:seed --class=AdminSeeder --force
php artisan config:cache
php artisan route:cache
php artisan view:cache

exec php artisan serve --host=0.0.0.0 --port=${PORT:-8000}
