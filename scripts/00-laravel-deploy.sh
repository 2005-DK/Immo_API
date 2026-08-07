#!/usr/bin/env bash
echo "===> [deploy] composer install"
composer install --no-dev --working-dir=/var/www/html

echo "===> [deploy] config:cache"
php artisan config:cache

echo "===> [deploy] route:cache"
php artisan route:cache

echo "===> [deploy] migrate --force"
php artisan migrate --force

echo "===> [deploy] done"
