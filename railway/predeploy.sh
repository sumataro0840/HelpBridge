#!/usr/bin/env sh
set -eu

if [ -z "${APP_KEY:-}" ]; then
    printf 'APP_KEY is required for Railway deployment.\n' >&2
    exit 1
fi

if [ -z "${DATABASE_URL:-}${DB_URL:-}${PGHOST:-}" ]; then
    printf 'DATABASE_URL, DB_URL, or Railway PG* variables are required.\n' >&2
    exit 1
fi

php artisan config:clear --quiet
php artisan migrate --force
