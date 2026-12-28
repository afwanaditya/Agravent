FROM php:8.3-fpm-alpine

ARG UID=1000
ARG GID=1000

# Ekstensi PHP yang dibutuhkan Laravel + PostgreSQL (Supabase) + ekspor PDF
COPY --from=mlocati/php-extension-installer /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions pdo_pgsql pgsql zip gd intl bcmath opcache

# Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Versi mayor postgresql-client harus sama atau lebih baru dari server Supabase (17)
RUN apk add --no-cache git unzip postgresql17-client

# Pengaturan PHP (batas unggah berkas izin, memori)
COPY docker/php/php.ini /usr/local/etc/php/conf.d/agravent.ini

# User non-root agar file yang dibuat container tidak dimiliki root
RUN addgroup -g ${GID} app && adduser -D -u ${UID} -G app app

# Titik mount volume arsip backup; pemilik folder diwarisi volume saat pertama dibuat
RUN mkdir /backups && chown app:app /backups && chmod 700 /backups

WORKDIR /var/www/html
USER app

EXPOSE 9000
CMD ["php-fpm"]
