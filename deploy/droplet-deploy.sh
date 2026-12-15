#!/usr/bin/env bash
set -euo pipefail

cd "$(dirname "${BASH_SOURCE[0]}")/.."
test -f .env || { echo 'Configure the production .env before deploying.' >&2; exit 1; }

mkdir -p storage/app/public storage/framework/{cache/data,sessions,views} storage/logs bootstrap/cache
composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader
php artisan optimize:clear
php artisan migrate --force
if [[ ! -e public/storage && ! -L public/storage ]]; then
    php artisan storage:link
fi
php artisan optimize
php artisan queue:restart
