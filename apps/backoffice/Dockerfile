# syntax=docker/dockerfile:1

FROM php:8.5-cli AS base

RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip libpq-dev libzip-dev libicu-dev \
    && docker-php-ext-install pdo_pgsql pcntl zip intl \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app
COPY packages/php-contracts /packages/php-contracts
COPY apps/backoffice /app

FROM base AS development

RUN composer install --no-interaction --prefer-dist

EXPOSE 8001

CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8001"]

FROM base AS production

RUN composer install --no-interaction --prefer-dist --no-dev --optimize-autoloader \
    && php artisan package:discover --ansi \
    && mkdir -p storage/framework/{cache,sessions,views} storage/logs bootstrap/cache \
    && chmod -R ug+rwx storage bootstrap/cache

ENV APP_ENV=production

EXPOSE 8001

CMD ["sh", "-c", "exec php artisan serve --host='[::]' --port=8001"]
