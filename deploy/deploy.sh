#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
php artisan down --retry=60
trap 'php artisan up' EXIT
composer install --no-dev --optimize-autoloader --no-interaction
npm ci
npm run build
php artisan migrate --force
php artisan optimize
php artisan queue:restart
php artisan up
trap - EXIT
