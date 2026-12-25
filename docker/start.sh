#!/bin/sh
set -e

export PORT="${PORT:-10000}"

# Render Nginx config with runtime $PORT
envsubst '${PORT}' < /etc/nginx/templates/default.conf.template > /etc/nginx/conf.d/default.conf

# Ensure runtime directories are present and writable
mkdir -p storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache
chmod -R 775 storage bootstrap/cache

# Clear config cache first so env() works during migrations & seeding
php artisan config:clear

# Optional database migration & seeding on boot (controlled via env vars)
if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
    echo "Running database migrations..."
    php artisan migrate --force
fi

if [ "${RUN_SEED:-false}" = "true" ]; then
    echo "Running database seeders..."
    php artisan db:seed --force
fi

# Cache Laravel config, routes, and views with runtime environment variables
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Validate configs before starting services
php-fpm -t
nginx -t

echo "Starting PHP-FPM and Nginx on port ${PORT}..."
php-fpm -D
exec nginx -g "daemon off;"
