#!/usr/bin/env bash
# Run from the application root on the server, as the deploy user, after the new code is in place.
set -euo pipefail
cd "$(dirname "$0")/.."

if [ -z "${APP_URL:-}" ] && [ -f .env ]; then
  APP_URL="$(grep -E '^APP_URL=' .env | tail -1 | cut -d= -f2- | tr -d "\"'" || true)"
fi
: "${APP_URL:?APP_URL is not set in the environment or .env}"

php artisan down --retry=30 --refresh=15 || true
# If anything fails while in maintenance, reopen the previous code so the site does not stay down.
trap 'echo "Deploy failed; bringing the application back up" >&2; php artisan up || true' ERR

composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader
php artisan migrate --force
php artisan storage:link 2>/dev/null || true
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache
php artisan queue:restart

trap - ERR
php artisan up

if curl --fail --silent --show-error --max-time 10 "${APP_URL%/}/health" | grep -q '"ok": *true'; then
  echo "Deployment health check OK"
else
  echo "DEPLOY WARNING: the site is up but ${APP_URL%/}/health is failing." >&2
  echo "Check storage/logs/laravel.log and 'php artisan cantinho:readiness'; restore the previous release if needed." >&2
  exit 1
fi
