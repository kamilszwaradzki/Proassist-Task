#!/bin/sh
set -e

git config --global --add safe.directory /var/www/html

echo "==> Installing dependencies (worker)..."
composer install --no-interaction --prefer-dist --no-scripts

echo "==> Starting Messenger worker..."
exec "$@"
