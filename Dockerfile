FROM composer:2 AS composer
WORKDIR /app
COPY composer.json composer.lock* ./
RUN composer install --no-dev --no-interaction --prefer-dist --no-scripts --ignore-platform-req=php
COPY app app
COPY bootstrap bootstrap
COPY database database
COPY bin bin
COPY public public
RUN composer dump-autoload --optimize --no-dev

FROM php:8.4-fpm-alpine
RUN apk add --no-cache --virtual .build-deps $PHPIZE_DEPS sqlite-dev libpng-dev libjpeg-turbo-dev \
    && apk add --no-cache sqlite libpng libjpeg-turbo \
    && docker-php-ext-configure gd --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" fileinfo gd pdo_sqlite \
    && apk del .build-deps

WORKDIR /var/www/html
COPY --from=composer /app/vendor /var/www/html/vendor
COPY app app
COPY bootstrap bootstrap
COPY database database
COPY bin bin
COPY public public
RUN mkdir -p /var/www/html/storage/database /var/www/html/storage/logs /var/www/html/storage/uploads \
    && chown -R www-data:www-data /var/www/html/storage \
    && chmod 0750 /var/www/html/storage \
    && chmod 0750 /var/www/html/storage/database /var/www/html/storage/logs /var/www/html/storage/uploads

EXPOSE 9000
