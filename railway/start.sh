#!/usr/bin/env sh
set -eu

PORT="${PORT:-8080}"

php artisan storage:link --quiet || true

if [ "${APP_ENV:-production}" = "production" ]; then
    php artisan config:cache --quiet
    php artisan route:cache --quiet
    php artisan view:cache --quiet
fi

exec php artisan serve --host=0.0.0.0 --port="${PORT}"
