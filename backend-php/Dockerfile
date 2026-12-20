# syntax=docker/dockerfile:1

# --- Stage 1: install production Composer dependencies -----------------------
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-progress --prefer-dist --no-scripts --no-autoloader \
        --ignore-platform-req=php
COPY src/ ./src/
RUN composer dump-autoload --no-dev --optimize --classmap-authoritative

# --- Stage 2: PHP-FPM + Nginx runtime ----------------------------------------
FROM php:8.4-fpm-alpine

RUN apk add --no-cache nginx \
    && mkdir -p /run/nginx /var/www/html/var \
    && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

COPY docker/nginx.conf /etc/nginx/http.d/default.conf
COPY docker/php-fpm.conf /usr/local/etc/php-fpm.d/zz-app.conf
COPY docker/entrypoint.sh /usr/local/bin/entrypoint

WORKDIR /var/www/html
COPY --from=vendor /app/vendor ./vendor
COPY public/ ./public/
COPY src/ ./src/
RUN chmod +x /usr/local/bin/entrypoint && chown -R www-data:www-data var

ENV DB_PATH=/var/www/html/var/app.sqlite
EXPOSE 8080
CMD ["entrypoint"]
