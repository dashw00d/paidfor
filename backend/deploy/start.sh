#!/bin/bash
set -e

echo "=== PaidFor.net Container Startup ==="
echo "MODE: ${APP_SERVICE:-web}"
echo "QUEUES: ${HORIZON_QUEUES:-default}"

# Create required directories
mkdir -p /tmp/nginx-client-body /tmp/nginx-proxy /tmp/nginx-fastcgi /tmp/nginx-uwsgi /tmp/nginx-scgi
mkdir -p /app/storage/logs /app/storage/framework/cache /app/storage/framework/sessions /app/storage/framework/views
mkdir -p /app/storage/app/public
mkdir -p /app/bootstrap/cache

# Set ownership and permissions for php-fpm (runs as nobody:nogroup)
chown -R nobody:nogroup /app/storage /app/bootstrap/cache 2>/dev/null || true
chmod -R 775 /app/storage /app/bootstrap/cache 2>/dev/null || true

# Run migrations (safe with --force)
echo "Running migrations..."
php /app/artisan migrate --force

# Link storage if not linked
php /app/artisan storage:link 2>/dev/null || true

# Cache Laravel config/routes/views (must be at runtime for env vars)
echo "Caching Laravel..."
php /app/artisan config:cache
php /app/artisan event:cache
php /app/artisan route:cache
php /app/artisan view:cache
php /app/artisan filament:cache-components || true

# Re-chown after caching (cache commands create files as root)
chown -R nobody:nogroup /app/storage /app/bootstrap/cache 2>/dev/null || true

# Determine startup mode
if [ "${APP_SERVICE}" = "scraper" ]; then
    echo "Starting Horizon (Scraper Mode)..."
    exec php /app/artisan horizon
else
    echo "Starting Supervisor (Web + Horizon)..."
    exec supervisord -c /app/deploy/supervisord.conf
fi
