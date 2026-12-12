#!/usr/bin/env bash
set -e

PORT="${PORT:-8080}"

# Configure Apache to listen on Railway's injected $PORT
sed -ri "s/Listen 80/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -ri "s/:80>/:${PORT}>/g" /etc/apache2/sites-available/*.conf

# Ensure log directory is writable by Apache
mkdir -p /var/www/html/storage/logs
chown -R www-data:www-data /var/www/html/storage

# Initialize MySQL schema & seed data once if linked MySQL is ready
php /var/www/html/database/init_db.php || true

exec apache2-foreground
