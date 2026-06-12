#!/bin/sh
set -e

git config --global --add safe.directory /var/www/html

mkdir -p /var/www/html/public/bundles

echo "==> Installing dependencies..."
composer install --no-interaction --prefer-dist --no-scripts

echo "==> Generating JWT keys if needed..."
if [ ! -f config/jwt/private.pem ]; then
    mkdir -p config/jwt
    php bin/console lexik:jwt:generate-keypair --skip-if-exists
fi

echo "==> Publishing assets..."
php bin/console assets:install --no-interaction

echo "==> Running migrations..."
php bin/console doctrine:migrations:migrate --no-interaction

echo "==> Loading fixtures (dev only)..."
if [ "$APP_ENV" = "dev" ]; then
    php bin/console doctrine:fixtures:load --no-interaction --append || true
fi

echo "==> Starting PHP-FPM..."
exec "$@"
