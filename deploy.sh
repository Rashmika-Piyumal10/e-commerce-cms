#!/usr/bin/env bash
#
# ShopWave VPS deploy script.
#
# Usage on the VPS:
#   /var/www/shopwave/deploy.sh
#
# Or from your laptop:
#   ssh vps /var/www/shopwave/deploy.sh
#
# Pulls the latest main, installs deps, runs migrations, rebuilds the SPA,
# resets ownership to www-data. Idempotent — safe to run repeatedly.

set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$ROOT"

say() { printf "\n\033[1;36m▸ %s\033[0m\n" "$*"; }

say "git pull origin main"
git pull --ff-only origin main

say "composer install (backend)"
cd "$ROOT/backend"
composer install --no-dev --optimize-autoloader --no-interaction

say "migrate"
php artisan migrate --force

say "rebuild config + route cache"
php artisan config:clear >/dev/null
php artisan route:clear >/dev/null
php artisan config:cache
php artisan route:cache

say "npm ci + build (frontend)"
cd "$ROOT/frontend"
npm ci
npm run build

say "chown back to www-data"
if [ "$(id -u)" -eq 0 ]; then
  chown -R www-data:www-data "$ROOT"
else
  sudo chown -R www-data:www-data "$ROOT"
fi

say "Done. HEAD = $(git -C "$ROOT" rev-parse --short HEAD)"
