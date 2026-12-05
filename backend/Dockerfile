FROM composer:2 AS dependencias
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --prefer-dist --ignore-platform-req=ext-*
COPY app app
COPY database database
RUN composer dump-autoload --no-dev --no-scripts --optimize

FROM php:8.5-fpm-alpine AS producao

RUN apk add --no-cache libpng libjpeg-turbo libwebp \
    && apk add --no-cache --virtual .build $PHPIZE_DEPS libpng-dev libjpeg-turbo-dev libwebp-dev \
    && docker-php-ext-configure gd --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" gd exif pdo_mysql \
    && apk del .build \
    && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

COPY php.ini "$PHP_INI_DIR/conf.d/zz-palabraria.ini"

WORKDIR /app
COPY artisan composer.json ./
COPY app app
COPY bootstrap bootstrap
COPY config config
COPY database database
COPY lang lang
COPY public public
COPY routes routes
COPY --from=dependencias /app/vendor vendor

# Os caches do framework são gerados agora, porque o sistema de arquivos fica somente leitura.
RUN mkdir -p /tmp/storage/framework/views \
    && LARAVEL_STORAGE_PATH=/tmp/storage php artisan package:discover \
    && LARAVEL_STORAGE_PATH=/tmp/storage php artisan route:cache \
    && rm -rf /tmp/storage \
    && mkdir -p /var/uploads && chown www-data:www-data /var/uploads

ENV LARAVEL_STORAGE_PATH=/tmp/storage

USER www-data
CMD ["sh", "-c", "mkdir -p /tmp/storage/framework/views && php artisan migrate --force && php artisan db:seed --class=AdminInicialSeeder --force && exec php-fpm"]

# Hospedagem de um container só (ex.: Render): nginx entrega /api (via php-fpm) e /uploads,
# escutando na porta da variável PORT. O docker-compose usa o estágio "producao".
FROM producao AS render
USER root
RUN apk add --no-cache nginx && mkdir -p /run/nginx
COPY docker/render-nginx.conf /etc/nginx/http.d/default.conf
COPY docker/render-start.sh /usr/local/bin/render-start
RUN chmod +x /usr/local/bin/render-start
CMD ["render-start"]
