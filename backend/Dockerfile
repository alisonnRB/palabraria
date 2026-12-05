FROM php:8.5-fpm-alpine

RUN apk add --no-cache libpng libjpeg-turbo libwebp \
    && apk add --no-cache --virtual .build $PHPIZE_DEPS libpng-dev libjpeg-turbo-dev libwebp-dev \
    && docker-php-ext-configure gd --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" gd exif pdo_mysql \
    && apk del .build \
    && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

COPY php.ini "$PHP_INI_DIR/conf.d/zz-palabraria.ini"

WORKDIR /app
COPY bin bin
COPY database database
COPY public public
COPY src src

# O volume de imagens herda este dono na primeira vez que é criado.
RUN mkdir -p /var/uploads && chown www-data:www-data /var/uploads

USER www-data
CMD ["sh", "-c", "php bin/preparar.php && exec php-fpm"]
