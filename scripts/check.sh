#!/usr/bin/env sh

set -eu

mode="${1:-full}"

check_web_types() {
    npm run typecheck
}

check_web_build() {
    npm run build
}

check_mobile_types() {
    npm --prefix mobile run typecheck
    npm --prefix mobile run doctor
}

check_mobile_build() {
    npm --prefix mobile run export
}

check_backend() {
    docker compose exec -T app php artisan test
}

check_railway_image() {
    docker build --tag helpbridge-railway-check .
}

case "$mode" in
    fast)
        check_web_types
        check_mobile_types
        ;;
    web)
        check_web_types
        check_web_build
        ;;
    mobile)
        check_mobile_types
        check_mobile_build
        ;;
    backend)
        check_backend
        ;;
    railway)
        check_railway_image
        ;;
    full)
        check_web_types
        check_web_build
        check_mobile_types
        check_mobile_build
        check_backend
        ;;
    *)
        printf 'Usage: sh scripts/check.sh [fast|web|mobile|backend|railway|full]\n' >&2
        exit 2
        ;;
esac
