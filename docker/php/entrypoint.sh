#!/bin/sh
set -eu

mkdir -p \
    storage/app/private \
    storage/app/public \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

if [ "$(id -u)" = "0" ]; then
    chown -R www-data:www-data storage bootstrap/cache

    # PHP-FPM's master process must remain root so it can manage the pool and
    # write to Docker's standard error stream. The pool workers themselves run
    # as www-data (the image default). Artisan workers do not need that master
    # process, so drop their privileges explicitly.
    if [ "$1" = "php-fpm" ]; then
        exec "$@"
    fi

    exec gosu www-data "$@"
fi

exec "$@"

