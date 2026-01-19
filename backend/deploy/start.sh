#!/bin/bash
set -e

echo "=== PaidFor.net Container Startup ==="
echo "MODE: ${APP_SERVICE:-web}"
echo "QUEUES: ${HORIZON_QUEUES:-default}"

# Create required directories
mkdir -p /tmp/nginx-client-body /tmp/nginx-proxy /tmp/nginx-fastcgi /tmp/nginx-uwsgi /tmp/nginx-scgi
mkdir -p /app/storage/logs /app/storage/framework/cache /app/storage/framework/sessions /app/storage/framework/views
mkdir -p /app/bootstrap/cache

# Set permissions
chmod -R 775 /app/storage /app/bootstrap/cache 2>/dev/null || true

# Run migrations (safe with --force)
echo "Running migrations..."
php /app/artisan migrate --force

# Link storage if not linked
php /app/artisan storage:link 2>/dev/null || true

# Determine startup mode
if [ "${APP_SERVICE}" = "scraper" ]; then
    echo "Starting Horizon (Scraper Mode)..."
    exec php /app/artisan horizon
else
    echo "Starting Supervisor (Web + Horizon)..."
    exec supervisord -c /app/deploy/supervisord.conf
fi
