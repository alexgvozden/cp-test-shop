#!/bin/sh
set -eu

export APP_STORAGE="${APP_STORAGE:-/data/storage}"
PORT="${PORT:-8080}"

mkdir -p \
    "$APP_STORAGE/framework/cache/data" \
    "$APP_STORAGE/framework/sessions" \
    "$APP_STORAGE/framework/views" \
    "$APP_STORAGE/logs" \
    /tmp/nginx/client_body \
    /tmp/nginx/proxy \
    /tmp/nginx/fastcgi \
    /tmp/nginx/uwsgi \
    /tmp/nginx/scgi

# Apply database changes (and seed on an empty database) before serving.
# The lock keeps the web and worker containers from racing on the same start.
if [ -d /data ] && [ -w /data ]; then
    LOCK=/data/.migrate.lock
else
    LOCK=/tmp/.migrate.lock
fi
flock -w 120 "$LOCK" php artisan shop:setup --no-interaction

sed "s/__PORT__/${PORT}/g" /app/docker/nginx.conf.tpl > /tmp/nginx.conf

php-fpm --fpm-config /app/docker/php-fpm.conf &

# nginx runs in the foreground (daemon off) as the container's main process.
exec nginx -c /tmp/nginx.conf
