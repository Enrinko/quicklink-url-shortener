#!/bin/sh
# Dev entrypoint: makes `docker compose up` a zero-step first run.
set -e

cd /var/www/html

if [ ! -f vendor/autoload.php ]; then
    echo "[entrypoint] vendor/ missing - running composer install..."
    composer install --no-interaction --no-progress
fi

if [ ! -f .env ]; then
    echo "[entrypoint] .env missing - copying .env.example..."
    cp .env.example .env
fi

if ! grep -Eq '^APP_KEY=.+$' .env; then
    echo "[entrypoint] generating APP_KEY..."
    php artisan key:generate --force --no-interaction
fi

# Bind mounts on some hosts come with odd permissions; make sure Laravel can write.
chmod -R ug+rwX storage bootstrap/cache 2>/dev/null || true

echo "[entrypoint] running migrations..."
php artisan migrate --force --no-interaction

exec "$@"
