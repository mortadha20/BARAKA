FROM composer:2 AS vendor

WORKDIR /app
COPY backend/composer.json backend/composer.lock ./
RUN composer install --no-dev --no-scripts --prefer-dist --optimize-autoloader

FROM php:8.4-fpm-alpine

RUN apk add --no-cache libpq libzip icu \
    && apk add --no-cache --virtual .build-deps $PHPIZE_DEPS postgresql-dev libzip-dev icu-dev \
    && docker-php-ext-install pdo_pgsql intl zip opcache \
    && apk del .build-deps

WORKDIR /var/www/html
COPY backend/ .
COPY --from=vendor /app/vendor ./vendor

RUN mkdir -p var/cache var/log public/uploads \
    && chown -R www-data:www-data var public/uploads

EXPOSE 9000
CMD ["php-fpm"]
