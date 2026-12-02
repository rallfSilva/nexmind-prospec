#!/usr/bin/env bash
# Publica a versão mais recente da branch main. Rode na pasta do sistema, na VPS.
set -euo pipefail
cd "$(dirname "$0")/.."

php artisan down --retry=30 || true
git fetch origin main
git reset --hard origin/main
composer install --no-dev --optimize-autoloader --no-interaction
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
chown -R www-data:www-data storage bootstrap/cache
php artisan up
echo "Sistema atualizado: $(git log -1 --format='%h %s')"
