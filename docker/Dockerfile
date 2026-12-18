# Vendigo in Docker (one image, used by the web app, queue, scheduler, Reverb and the simulator).
# Built by docker-compose.yml. See docker/README.md.

# 1) PHP packages (vendor/). Tailwind also reads vendor's pagination views, so assets need this first.
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-interaction --no-progress --no-scripts --no-autoloader --prefer-dist --ignore-platform-reqs

# 2) Front-end build (public/build). Reverb settings are baked into the JS here: the browser talks to localhost:8080.
FROM node:22-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY . .
COPY --from=vendor /app/vendor ./vendor
ENV VITE_APP_NAME=Vendigo \
    VITE_REVERB_APP_KEY=vendigo-local-key \
    VITE_REVERB_HOST=localhost \
    VITE_REVERB_PORT=8080 \
    VITE_REVERB_SCHEME=http
RUN npm run build

# 3) The app: PHP 8.4 (the lock file needs >= 8.4.1) with the MySQL driver.
FROM php:8.4-cli
RUN apt-get update \
 && apt-get install -y --no-install-recommends libzip-dev libicu-dev unzip \
 && docker-php-ext-install pdo_mysql zip intl pcntl bcmath \
 && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
COPY . .
COPY --from=vendor /app/vendor ./vendor
COPY --from=assets /app/public/build ./public/build
RUN composer dump-autoload --optimize --no-interaction --ignore-platform-reqs \
 && php artisan package:discover --ansi \
 && mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
 && chmod -R ug+rwX storage bootstrap/cache

COPY docker/entrypoint.sh /usr/local/bin/vendigo-entrypoint
# Strip Windows line endings (a clone on Windows can turn LF into CRLF and break the script).
RUN sed -i 's/\r$//' /usr/local/bin/vendigo-entrypoint && chmod +x /usr/local/bin/vendigo-entrypoint

ENTRYPOINT ["vendigo-entrypoint"]
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000"]
