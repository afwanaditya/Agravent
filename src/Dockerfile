# Image produksi khusus Vercel. Development lokal memakai ../docker/php/Dockerfile.

FROM dunglas/frankenphp:1-php8.3-bookworm AS base
WORKDIR /app
RUN install-php-extensions pdo_pgsql gd zip intl bcmath opcache \
    && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && printf '%s\n' \
        'expose_php = Off' \
        'upload_max_filesize = 20M' \
        'post_max_size = 25M' \
        'memory_limit = 256M' \
        'max_execution_time = 60' \
        'date.timezone = Asia/Jakarta' \
        'opcache.validate_timestamps = 0' \
        > "$PHP_INI_DIR/conf.d/zz-agravent.ini"

FROM base AS vendor
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
ENV COMPOSER_ALLOW_SUPERUSER=1
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --no-progress --prefer-dist

FROM node:22-bookworm-slim AS assets
WORKDIR /app
COPY package.json package-lock.json .npmrc ./
RUN npm ci
COPY vite.config.js ./
COPY resources ./resources
# Dibaca Tailwind (lihat @source di resources/css/app.css).
COPY --from=vendor /app/vendor/laravel/framework/src/Illuminate/Pagination ./vendor/laravel/framework/src/Illuminate/Pagination
RUN npm run build

FROM vendor AS build
COPY . .
COPY --from=assets /app/public/build ./public/build
# Folder ini tidak ikut dari komputer lokal karena berisi data pribadi dan cache development.
RUN mkdir -p bootstrap/cache storage/app/private storage/app/public storage/fonts storage/logs \
        storage/framework/cache/data storage/framework/cache/locks storage/framework/sessions storage/framework/views \
    && composer dump-autoload --no-dev --classmap-authoritative --no-interaction \
    && php artisan view:cache

FROM base AS runtime
COPY --from=build /app /app
COPY Caddyfile /etc/frankenphp/Caddyfile
RUN setcap CAP_NET_BIND_SERVICE=+eip /usr/local/bin/frankenphp \
    && mkdir -p /config/caddy /data/caddy \
    && chown -R www-data:www-data /config/caddy /data/caddy /app/storage /app/bootstrap/cache

# Nilai bawaan tanpa rahasia; semuanya dapat ditimpa dari dashboard Vercel.
ENV PORT=80 \
    APP_NAME=Agravent \
    APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    LOG_LEVEL=info \
    SESSION_DRIVER=cookie \
    SESSION_SECURE_COOKIE=true \
    CACHE_STORE=array \
    CACHE_LIMITER=file \
    QUEUE_CONNECTION=sync \
    DB_CONNECTION=pgsql \
    DB_SSLMODE=require \
    BACKUP_ENABLED=false \
    TRUSTED_PROXIES=*

USER www-data
EXPOSE 80
CMD ["frankenphp", "run", "--config", "/etc/frankenphp/Caddyfile"]
