#!/bin/sh
set -eu

cd /var/www/html

mkdir -p \
    storage/app/public \
    storage/app/private \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

if [ -z "${APP_URL:-}" ] && [ -n "${RENDER_EXTERNAL_URL:-}" ]; then
    export APP_URL="$RENDER_EXTERNAL_URL"
fi

if [ "${1:-}" = "supervisord" ]; then
    if [ -z "${APP_KEY:-}" ]; then
        echo "APP_KEY est vide. Dans Environment, collez le résultat de : php artisan key:generate --show" >&2
        exit 1
    fi

    if [ -z "${DB_URL:-}" ] && [ -z "${DB_HOST:-}" ]; then
        echo "DB_URL est vide. Collez l'URL interne PostgreSQL (postgresql://...) dans Environment." >&2
        exit 1
    fi

    php artisan migrate --force
    php artisan vigimarches:admin
    php artisan storage:link --force
    php artisan optimize
fi

chown -R www-data:www-data storage bootstrap/cache
chmod -R a+rwX storage bootstrap/cache

exec "$@"
