#!/bin/sh
set -eu

: "${APP_KEY:?Set APP_KEY in the Render environment before starting the service.}"
: "${PORT:=10000}"
export PORT

envsubst '${PORT}' < /etc/nginx/templates/default.conf > /etc/nginx/conf.d/default.conf

mkdir -p storage/app/private storage/app/public storage/framework/cache/data \
    storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache
chmod -R ug+rwX storage bootstrap/cache

php artisan config:cache
php artisan storage:link --force

exec /usr/bin/supervisord -c /etc/supervisor/supervisord.conf
