#!/usr/bin/env bash
set -e

mkdir -p \
  /var/www/html/core/storage/framework/cache/data \
  /var/www/html/core/storage/framework/sessions \
  /var/www/html/core/storage/framework/views \
  /var/www/html/core/storage/logs \
  /var/www/html/core/bootstrap/cache \
  /var/www/html/assets/agent_applications \
  /var/www/html/assets/agent_chat \
  /var/www/html/assets/support \
  /var/www/html/assets/images/cms

chown -R www-data:www-data \
  /var/www/html/core/storage \
  /var/www/html/core/bootstrap/cache \
  /var/www/html/assets/agent_applications \
  /var/www/html/assets/agent_chat \
  /var/www/html/assets/support \
  /var/www/html/assets/images/cms

chmod -R ug+rwX \
  /var/www/html/assets/agent_applications \
  /var/www/html/assets/agent_chat \
  /var/www/html/assets/support \
  /var/www/html/assets/images/cms

cd /var/www/html/core

php artisan package:discover --ansi
php artisan config:cache
php artisan view:cache

exec "$@"
