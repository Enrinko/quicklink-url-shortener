# syntax=docker/dockerfile:1

########################################
# Base: PHP-FPM + extensions
########################################
FROM php:8.5-fpm-alpine AS base

# Zend OPcache already ships enabled in php:8.5; only pdo_pgsql and pcntl need compiling.
RUN apk add --no-cache postgresql-libs \
    && apk add --no-cache --virtual .build-deps postgresql-dev linux-headers \
    && docker-php-ext-install -j"$(nproc)" pdo_pgsql pcntl \
    && apk del .build-deps

COPY docker/php/php.ini /usr/local/etc/php/conf.d/zz-app.ini

WORKDIR /var/www/html

########################################
# Dev: composer + zero-step entrypoint
########################################
FROM base AS dev

# OPcache revalidation over Windows/macOS bind mounts is unreliable (stale
# timestamps after mount hiccups produce blank 500s); dev runs without it.
# The prod stage keeps OPcache on - code is baked into the image there.
RUN echo "opcache.enable=0" > /usr/local/etc/php/conf.d/zz-dev-opcache.ini

RUN apk add --no-cache git unzip
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY docker/php/entrypoint.dev.sh /usr/local/bin/entrypoint.dev.sh
RUN chmod +x /usr/local/bin/entrypoint.dev.sh

ENTRYPOINT ["entrypoint.dev.sh"]
CMD ["php-fpm"]

########################################
# Assets: build the Vite bundle
########################################
FROM node:24-alpine AS assets

WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY vite.config.js ./
COPY resources ./resources
RUN npm run build

########################################
# Prod: optimized image, non-root
########################################
FROM base AS prod

ENV APP_ENV=production \
    APP_DEBUG=false

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY composer.json composer.lock ./
RUN apk add --no-cache --virtual .composer-deps git unzip \
    && composer install --no-dev --no-interaction --no-progress --no-scripts --prefer-dist \
    && apk del .composer-deps

COPY . .
COPY --from=assets /app/public/build ./public/build

RUN composer dump-autoload --optimize --classmap-authoritative --no-dev --no-interaction \
    && rm /usr/bin/composer \
    && chown -R www-data:www-data storage bootstrap/cache

USER www-data

CMD ["php-fpm"]
