#!/bin/sh
set -e

if [ ! -f .env ]; then
    cp .env.example .env
fi

if [ ! -f vendor/autoload.php ]; then
    composer install --no-interaction --prefer-dist
fi

if ! grep -q '^APP_KEY=base64:' .env; then
    php artisan key:generate --force
fi

php artisan storage:link >/dev/null 2>&1 || true

if php artisan migrate:status >/dev/null 2>&1; then
    php artisan migrate --force
else
    php artisan migrate --force --seed
fi

exec php artisan serve --host=0.0.0.0 --port=8000 --no-reload
