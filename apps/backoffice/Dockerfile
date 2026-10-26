# syntax=docker/dockerfile:1

# Builds the Vite bundles (the Puck content editor) for the production image.
FROM node:24.22.1 AS assets

RUN corepack enable && corepack prepare pnpm@11.17.0 --activate

WORKDIR /app
COPY packages/content-blocks /packages/content-blocks
COPY apps/backoffice/package.json apps/backoffice/pnpm-lock.yaml apps/backoffice/.npmrc ./
RUN pnpm install --frozen-lockfile
COPY apps/backoffice/vite.config.js ./
COPY apps/backoffice/resources ./resources
RUN pnpm run build

FROM php:8.5.12-cli AS base

RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip libzip-dev libicu-dev \
    && docker-php-ext-install pcntl zip intl \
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

COPY --from=assets /app/public/build /app/public/build

RUN composer install --no-interaction --prefer-dist --no-dev --optimize-autoloader \
    && php artisan package:discover --ansi \
    && mkdir -p storage/framework/{cache,sessions,views} storage/logs bootstrap/cache \
    && chmod -R ug+rwx storage bootstrap/cache

ENV APP_ENV=production

EXPOSE 8001

# Clear caches before serving so Filament/Redis never keep a prior deploy.
CMD ["sh", "-c", "php artisan optimize:clear && exec php artisan serve --host='[::]' --port=8001"]
