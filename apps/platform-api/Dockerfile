# syntax=docker/dockerfile:1

FROM php:8.5.12-cli AS base

RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip libpq-dev libzip-dev libicu-dev \
    && docker-php-ext-install pdo_pgsql pcntl zip intl \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app
COPY packages/php-contracts /packages/php-contracts
COPY apps/platform-api /app

FROM base AS development

RUN composer install --no-interaction --prefer-dist

EXPOSE 8000 9002

CMD ["sh", "-c", "php grpc-server.php & exec php artisan serve --host=0.0.0.0 --port=8000"]

FROM base AS production

RUN composer install --no-interaction --prefer-dist --no-dev --optimize-autoloader \
    && php artisan package:discover --ansi \
    && mkdir -p storage/framework/{cache,sessions,views} storage/logs bootstrap/cache \
    && chmod -R ug+rwx storage bootstrap/cache

ENV APP_ENV=production \
    PLATFORM_API_GRPC_LISTEN=tcp://[::]:9002

EXPOSE 8000 9002

# Railway private networking is IPv6 — bind HTTP and gRPC on ::.
# Clear caches before serving so Redis/bootstrap never keep a prior deploy.
CMD ["sh", "-c", "php artisan optimize:clear && php grpc-server.php & exec php artisan serve --host='[::]' --port=8000"]
