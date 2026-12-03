#!/bin/sh
set -eu

if [ -n "${RENDER_EXTERNAL_HOSTNAME:-}" ]; then
    export APP_URL="${APP_URL:-https://${RENDER_EXTERNAL_HOSTNAME}}"
fi

php artisan config:cache
php artisan migrate --force

exec "$@"
