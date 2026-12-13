#!/bin/sh
set -e

# Ensure storage directories exist
mkdir -p /var/www/html/storage/framework/cache/data \
         /var/www/html/storage/framework/sessions \
         /var/www/html/storage/framework/views \
         /var/www/html/storage/app/public/recipes \
         /var/www/html/bootstrap/cache

# Configuration comes from container environment; keep an empty .env so
# artisan commands that read the file don't fail.
[ -f /var/www/html/.env ] || touch /var/www/html/.env

# Fix permissions
chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache
chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

# Create storage link if missing
if [ ! -L /var/www/html/public/storage ]; then
    php artisan storage:link || true
fi

# Execute main process
exec "$@"

