#!/bin/sh
set -eu

if [ -z "${APP_KEY:-}" ]; then
    php artisan key:generate --force --no-interaction
fi

php artisan migrate --force --no-interaction
exec "$@"
