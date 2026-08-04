#!/usr/bin/env sh
set -eu

php artisan config:clear --quiet
php artisan migrate --force
