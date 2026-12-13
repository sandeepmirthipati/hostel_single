#!/usr/bin/env sh
set -eu

export PORT="${PORT:-10000}"
export APP_ENV="${APP_ENV:-production}"
export APP_DEBUG="${APP_DEBUG:-false}"

# Default to file/cookie drivers when no database is configured so the public
# homepage, sessions, and cache work without database tables.
if [ -z "${DB_URL:-}" ] && [ -z "${DB_HOST:-}" ] && [ "${DB_CONNECTION:-none}" = "none" ]; then
    export SESSION_DRIVER="${SESSION_DRIVER:-cookie}"
    export CACHE_STORE="${CACHE_STORE:-file}"
fi

# Substitute Render's dynamic PORT into Nginx config
envsubst '${PORT}' < /etc/nginx/templates/default.conf.template > /etc/nginx/sites-available/default

# Ensure writable Laravel runtime directories
mkdir -p /var/www/html/storage/framework/cache \
         /var/www/html/storage/framework/sessions \
         /var/www/html/storage/framework/views \
         /var/www/html/storage/logs \
         /var/www/html/bootstrap/cache

chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache
chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

# Clear any stale caches and rebuild production caches
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Only run migrations when a database is explicitly configured
if [ -n "${DB_URL:-}" ] || [ -n "${DB_HOST:-}" ]; then
    php artisan migrate --force
elif [ "${DB_CONNECTION:-}" = "sqlite" ]; then
    DB_PATH="${DB_DATABASE:-/var/www/html/database/database.sqlite}"
    mkdir -p "$(dirname "$DB_PATH")"
    touch "$DB_PATH"
    chown www-data:www-data "$DB_PATH"
    php artisan migrate --force
else
    echo "SHMS Demo Mode: No database configured; skipping migrations."
fi

# Start PHP-FPM in background and Nginx in foreground
php-fpm -D
exec nginx -g 'daemon off;'
