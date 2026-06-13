#!/bin/bash
set -e

# Install composer dependencies
echo "Installing Composer dependencies..."
composer install --optimize-autoloader

# Assign artisan permission
echo "Assign artisan permission..."
chmod +x artisan

# Create directory for log supervisor
echo "Create directory for log supervisor..."
mkdir -p /var/www/storage/logs/supervisor/stdout
mkdir -p /var/www/storage/logs/supervisor/stderr

# Jalankan supervisord sebagai root (supervisord butuh root untuk switch user)
echo "Starting Supervisor..."
exec /usr/bin/supervisord -c /etc/supervisor/conf.d/supervisord.conf
