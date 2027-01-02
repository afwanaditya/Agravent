# Image produksi untuk infrastruktur SJK (docker-compose.sjk.yml). Dibangun dari folder utama repo.
# Terpisah dari docker/php/Dockerfile (development) dan src/Dockerfile (Vercel).

FROM php:8.3-fpm-bookworm AS base
COPY --from=mlocati/php-extension-installer:2 /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions pdo_pgsql gd zip intl opcache \
    && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY docker/sjk/php.ini /usr/local/etc/php/conf.d/zz-agravent.ini
WORKDIR /var/www/html

FROM base AS vendor
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
RUN apt-get update && apt-get install -y --no-install-recommends unzip && rm -rf /var/lib/apt/lists/*
ENV COMPOSER_ALLOW_SUPERUSER=1
COPY src/composer.json src/composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --no-progress --prefer-dist

FROM node:22-alpine AS assets
WORKDIR /app
COPY src/package.json src/package-lock.json src/.npmrc ./
RUN npm ci
COPY src/vite.config.js ./
COPY src/resources ./resources
# Dibaca Tailwind (lihat @source di resources/css/app.css).
COPY --from=vendor /var/www/html/vendor/laravel/framework/src/Illuminate/Pagination ./vendor/laravel/framework/src/Illuminate/Pagination
RUN npm run build

FROM vendor AS build
COPY src/ ./
COPY --from=assets /app/public/build ./public/build
# storage/ dan bootstrap/cache tidak ikut dari komputer lokal karena berisi data pribadi dan cache development.
RUN mkdir -p bootstrap/cache storage/app/private storage/app/public storage/fonts storage/logs \
        storage/framework/cache/data storage/framework/cache/locks storage/framework/sessions storage/framework/views \
    && composer install --no-dev --optimize-autoloader --no-interaction --no-progress

# Web Server: nginx beserta isi folder public.
FROM nginx:alpine AS web
COPY docker/sjk/nginx.conf /etc/nginx/conf.d/default.conf
COPY --from=build /var/www/html/public /var/www/html/public

# Aplikasi Laravel (php-fpm).
FROM base AS app
COPY --from=build /var/www/html /var/www/html
COPY docker/sjk/entrypoint.sh /usr/local/bin/agravent-entrypoint
# pg_dump untuk menu backup; versi mayornya sama dengan server db. Debian bookworm hanya menyediakan
# versi 15, jadi diambil dari repositori resmi PostgreSQL.
RUN apt-get update && apt-get install -y --no-install-recommends postgresql-common ca-certificates \
    && /usr/share/postgresql-common/pgdg/apt.postgresql.org.sh -y \
    && apt-get install -y --no-install-recommends postgresql-client-16 \
    && rm -rf /var/lib/apt/lists/*
# Pemilik folder ini diwarisi volume sjk-backup-data saat pertama kali dibuat.
RUN mkdir /backups && chown www-data:www-data /backups && chmod 700 /backups \
    && chmod 755 /usr/local/bin/agravent-entrypoint \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R ug+rwX storage bootstrap/cache
USER www-data
EXPOSE 9000
ENTRYPOINT ["agravent-entrypoint"]
CMD ["php-fpm"]
