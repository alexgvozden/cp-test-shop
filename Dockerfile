FROM composer:2 AS vendor

WORKDIR /app

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --no-progress --prefer-dist

COPY . .
RUN composer dump-autoload --no-dev --optimize --classmap-authoritative --no-scripts


FROM php:8.4-fpm

RUN apt-get update \
    && apt-get install -y --no-install-recommends nginx \
    && rm -rf /var/lib/apt/lists/* \
    && docker-php-ext-install pdo_mysql pcntl

COPY docker/php.ini /usr/local/etc/php/conf.d/zz-app.ini
COPY docker/php-fpm.conf /app/docker/php-fpm.conf
COPY docker/nginx.conf.tpl /app/docker/nginx.conf.tpl
COPY docker/entrypoint.sh /app/docker/entrypoint.sh
COPY worker /app/worker

WORKDIR /app
COPY --from=vendor /app /app

# Let the CLI and nginx run as uid 1000; the app is served from /app and
# runtime files live under /data (or APP_STORAGE).
RUN groupadd --gid 1000 app \
    && useradd --uid 1000 --gid 1000 --no-create-home --shell /bin/sh app \
    && chmod +x /app/docker/entrypoint.sh /app/worker \
    && mkdir -p /data /app/storage/framework/cache/data /app/storage/framework/sessions /app/storage/framework/views /app/storage/logs \
    && APP_KEY="base64:$(php -r 'echo base64_encode(random_bytes(32));')" php artisan package:discover --ansi \
    && chown -R 1000:1000 /app /data

LABEL cp-try=1

ARG RELEASE=dev
ENV RELEASE=${RELEASE} \
    CP_RELEASE=${RELEASE} \
    APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    DB_CONNECTION=mysql \
    SESSION_DRIVER=database \
    CACHE_STORE=database \
    QUEUE_CONNECTION=database \
    APP_STORAGE=/data/storage \
    PORT=8080

USER 1000:1000

EXPOSE 8080

CMD ["/app/docker/entrypoint.sh"]
