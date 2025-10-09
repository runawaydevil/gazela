#!/bin/bash

set -euo pipefail

run_service()
{
    service "$1" start || exit 1
}

if [ ! -e .docker-init-done ] ; then
    echo "First time setup - generating config..."
    
    # Generate basic config if it doesn't exist
    if [ ! -f /var/www/lib/override.config.php ]; then
        echo "Creating basic override config..."
        cat > /var/www/lib/override.config.php << 'EOF'
<?php
define('SITE_LAUNCH_YEAR', 2024);
define('TOP_TEN_HISTORY_BEGIN', '2024-01-01');
EOF
    fi
    
    echo "Installing PHP dependencies..."
    composer install --no-progress --optimize-autoloader
    
    echo "Installing Node dependencies..."
    npm install
    
    echo "Building assets..."
    npm run build || echo "Asset build failed, continuing..."
    
    touch .docker-init-done
fi

echo "Waiting for MySQL..."
while ! nc -z mysql 3306; do
    echo "Still waiting for MySQL..."
    sleep 5
done

echo "Running database migrations..."
PHINXBIN=/var/www/vendor/bin/phinx

echo "Phase 1 MySQL migrations..."
FKEY_MY_DATABASE=1 LOCK_MY_DATABASE=1 $PHINXBIN migrate -e gazelle || echo "Phase 1 migrations failed, continuing..."

echo "PostgreSQL migrations..."
$PHINXBIN migrate -c ./misc/phinx-pg.php || echo "PostgreSQL migrations failed, continuing..."

echo "Phase 2 MySQL migrations..."
$PHINXBIN migrate -c ./misc/my2-phinx.php || echo "Phase 2 migrations failed, continuing..."

echo "Starting services..."
run_service cron
run_service nginx
run_service php${PHP_VER}-fpm

echo "Gazela is ready! Access at http://localhost:7001"
tail -f /var/log/nginx/access.log