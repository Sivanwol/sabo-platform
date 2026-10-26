# syntax=docker/dockerfile:1

FROM php:8.5.12-cli AS base

RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip libpq-dev libzip-dev \
    && docker-php-ext-install pdo_pgsql pcntl zip \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app
COPY packages/php-contracts /packages/php-contracts
COPY apps/domain /app

FROM base AS development

RUN composer install --no-interaction --prefer-dist

EXPOSE 9001

CMD ["sh", "-c", "php artisan migrate --force && exec php grpc-server.php"]

# Final stage = Railway default. PR and develop must not migrate shared Postgres.
FROM base AS production

RUN composer install --no-interaction --prefer-dist --no-dev --optimize-autoloader \
    && php artisan package:discover --ansi \
    && mkdir -p storage/framework/{cache,sessions,views} storage/logs bootstrap/cache \
    && chmod -R ug+rwx storage bootstrap/cache

ENV APP_ENV=production \
    DOMAIN_GRPC_LISTEN=tcp://[::]:9001

EXPOSE 9001

# Migrations stay intentional/manual. Clear caches on every boot (CD + restart).
CMD ["sh", "-c", "php artisan optimize:clear && exec php grpc-server.php"]
