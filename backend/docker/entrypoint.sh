#!/bin/sh
set -e

cd /var/www/html

php artisan migrate --force
php artisan config:cache
php artisan route:cache

exec supervisord -c /etc/supervisor/conf.d/supervisord.conf
