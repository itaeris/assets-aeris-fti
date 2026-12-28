#!/bin/sh
set -e

cd /var/www/html

php artisan migrate --force
php artisan config:cache
php artisan route:cache

mkdir -p /DATA/AppData/space-asset/stock-laptop /DATA/AppData/space-asset/hardware-asset /DATA/AppData/space-asset/part-stock /DATA/AppData/space-asset/subscriptions
chown -R www-data:www-data /DATA/AppData/space-asset
chmod -R ug+rwX /DATA/AppData/space-asset

exec supervisord -c /etc/supervisor/conf.d/supervisord.conf
