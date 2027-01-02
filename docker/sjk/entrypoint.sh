#!/bin/sh
set -eu

# Pengaman dan migrasi otomatis hanya berlaku di mode SJK (SJK_MODE=true di .env.sjk).
if [ "${SJK_MODE:-}" != "true" ]; then
    exec docker-php-entrypoint "$@"
fi

# Migrasi berjalan otomatis, jadi hanya boleh ke container database SJK.
if [ "${DB_CONNECTION:-}" != "pgsql" ] || [ "${DB_HOST:-}" != "db" ] || [ -n "${DB_URL:-}" ]; then
    echo "DIHENTIKAN: aplikasi SJK hanya boleh memakai DB_CONNECTION=pgsql, DB_HOST=db, dan DB_URL kosong." >&2
    exit 1
fi

if [ -z "${APP_KEY:-}" ]; then
    echo "DIHENTIKAN: APP_KEY di .env.sjk masih kosong." >&2
    exit 1
fi

echo "Menunggu database siap..."
attempt=0
until php -r 'new PDO("pgsql:host=".getenv("DB_HOST").";port=".getenv("DB_PORT").";dbname=".getenv("DB_DATABASE"), getenv("DB_USERNAME"), getenv("DB_PASSWORD"));' >/dev/null 2>&1; do
    attempt=$((attempt + 1))
    if [ "$attempt" -ge 30 ]; then
        echo "DIHENTIKAN: database tidak dapat dihubungi setelah 30 percobaan." >&2
        exit 1
    fi
    sleep 2
done

php artisan config:cache
php artisan migrate --force
php artisan route:cache
php artisan view:cache

exec docker-php-entrypoint "$@"
