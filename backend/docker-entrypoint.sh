#!/bin/sh
set -e

# Ensure writable storage directories exist (owned by non-root appuser)
mkdir -p /app/storage/framework/cache/data
mkdir -p /app/storage/framework/sessions
mkdir -p /app/storage/framework/views
mkdir -p /app/storage/logs
mkdir -p /app/bootstrap/cache

# If DB is configured, run migrations & seeders
if [ -n "$DB_HOST" ]; then
    echo "Running database migrations and seeders..."
    php artisan migrate --force --seed || true
fi

echo "Starting FrankenPHP server on port 8000 as $(whoami)..."
exec "$@"
