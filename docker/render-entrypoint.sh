#!/bin/sh
set -eu

if [ -n "${RENDER_EXTERNAL_HOSTNAME:-}" ]; then
    export APP_URL="${APP_URL:-https://${RENDER_EXTERNAL_HOSTNAME}}"
fi

if [ -n "${APP_KEY:-}" ] && [ "${APP_KEY#base64:}" = "$APP_KEY" ]; then
    app_key_bytes=$(printf '%s' "$APP_KEY" | base64 --decode 2>/dev/null | wc -c | tr -d '[:space:]')
    if [ "$app_key_bytes" = "32" ]; then
        export APP_KEY="base64:$APP_KEY"
    fi
fi

php artisan config:cache
php artisan migrate --force
php artisan db:seed --class=AdminUserSeeder --force

exec "$@"
