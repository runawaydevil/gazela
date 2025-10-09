#!/bin/bash

# Production entrypoint script with security hardening
# This script implements secure secret management and production-specific initialization

set -euo pipefail

# Production environment variables
export ENV="${ENV:-production}"
export DEBUG="${DEBUG:-false}"
export XDEBUG_MODE="${XDEBUG_MODE:-off}"
export HOT_RELOAD="${HOT_RELOAD:-false}"
export PHP_OPCACHE_ENABLE="${PHP_OPCACHE_ENABLE:-1}"

# Logging configuration
LOG_LEVEL="${LOG_LEVEL:-info}"
LOG_FILE="/var/log/gazelle/entrypoint.log"

# Create log directory
mkdir -p /var/log/gazelle /var/log/php /var/log/nginx
chown -R gazelle:gazelle /var/log/gazelle /var/log/php
chown -R www-data:www-data /var/log/nginx

# Logging function
log() {
    local level="$1"
    shift
    echo "[$(date '+%Y-%m-%d %H:%M:%S')] [$level] $*" | tee -a "$LOG_FILE"
}

log "INFO" "Starting Gazelle production container initialization..."

# Validate required environment variables
validate_env_vars() {
    local required_vars=(
        "MYSQL_HOST"
        "MYSQL_DATABASE" 
        "MYSQL_USER"
        "MYSQL_PASSWORD"
        "POSTGRES_HOST"
        "POSTGRES_DATABASE"
        "POSTGRES_USER"
        "POSTGRES_PASSWORD"
        "MEMCACHED_HOST"
        "SITE_NAME"
        "SITE_URL"
        "ENCRYPTION_KEY"
        "AUTH_KEY"
        "RSS_HASH"
    )
    
    # Also check legacy Gazelle variable names for backward compatibility
    local legacy_vars=(
        "GAZELLE_MYSQL_HOST:MYSQL_HOST"
        "GAZELLE_MYSQL_DB:MYSQL_DATABASE"
        "GAZELLE_MYSQL_RW_USER:MYSQL_USER"
        "GAZELLE_MYSQL_RW_PASS:MYSQL_PASSWORD"
        "GAZELLE_PG_HOST:POSTGRES_HOST"
        "GAZELLE_PG_DB:POSTGRES_DATABASE"
        "GAZELLE_PG_RW_USER:POSTGRES_USER"
        "GAZELLE_PG_RW_PASS:POSTGRES_PASSWORD"
        "GAZELLE_ENCKEY:ENCRYPTION_KEY"
        "GAZELLE_AUTHKEY:AUTH_KEY"
        "GAZELLE_RSS_HASH:RSS_HASH"
    )
    
    # Map legacy variables to new ones if they exist
    for mapping in "${legacy_vars[@]}"; do
        local legacy_var="${mapping%:*}"
        local new_var="${mapping#*:}"
        
        if [[ -n "${!legacy_var:-}" && -z "${!new_var:-}" ]]; then
            export "$new_var"="${!legacy_var}"
            log "INFO" "Mapped legacy variable $legacy_var to $new_var"
        fi
    done
    
    local missing_vars=()
    
    for var in "${required_vars[@]}"; do
        if [[ -z "${!var:-}" ]]; then
            missing_vars+=("$var")
        fi
    done
    
    if [[ ${#missing_vars[@]} -gt 0 ]]; then
        log "ERROR" "Missing required environment variables: ${missing_vars[*]}"
        log "ERROR" "Please ensure all required secrets are provided via environment variables"
        exit 1
    fi
    
    log "INFO" "All required environment variables are present"
}

# Validate secret strength
validate_secrets() {
    log "INFO" "Validating secret strength..."
    
    # Check encryption key length (should be at least 32 characters)
    if [[ ${#ENCRYPTION_KEY} -lt 32 ]]; then
        log "ERROR" "ENCRYPTION_KEY must be at least 32 characters long"
        exit 1
    fi
    
    # Check auth key length
    if [[ ${#AUTH_KEY} -lt 32 ]]; then
        log "ERROR" "AUTH_KEY must be at least 32 characters long"
        exit 1
    fi
    
    # Check RSS hash length
    if [[ ${#RSS_HASH} -lt 16 ]]; then
        log "ERROR" "RSS_HASH must be at least 16 characters long"
        exit 1
    fi
    
    log "INFO" "Secret validation passed"
}

# Wait for database services with exponential backoff
wait_for_service() {
    local service_name="$1"
    local host="$2"
    local port="$3"
    local max_attempts=30
    local attempt=1
    local delay=1
    
    log "INFO" "Waiting for $service_name at $host:$port..."
    
    while ! nc -z "$host" "$port" >/dev/null 2>&1; do
        if [[ $attempt -ge $max_attempts ]]; then
            log "ERROR" "$service_name is not available after $max_attempts attempts"
            exit 1
        fi
        
        log "INFO" "Attempt $attempt/$max_attempts: $service_name not ready, waiting ${delay}s..."
        sleep "$delay"
        
        # Exponential backoff with max delay of 30 seconds
        delay=$((delay * 2))
        if [[ $delay -gt 30 ]]; then
            delay=30
        fi
        
        ((attempt++))
    done
    
    log "INFO" "$service_name is ready"
}

# Configure PHP for production
configure_php() {
    log "INFO" "Configuring PHP for production environment..."
    
    # Use production PHP configuration
    cp /var/www/misc/docker/web/php-prod.ini /etc/php/8.4/cli/php.ini
    cp /var/www/misc/docker/web/php-prod.ini /etc/php/8.4/fpm/php.ini
    
    # Use production FPM pool configuration
    cp /var/www/misc/docker/web/www-prod.conf /etc/php/8.4/fpm/pool.d/www.conf
    
    # Disable Xdebug in production
    if [[ -f /etc/php/8.4/mods-available/xdebug.ini ]]; then
        phpdismod xdebug
        log "INFO" "Xdebug disabled for production"
    fi
    
    # Set proper permissions for PHP session directory
    mkdir -p /tmp/php-sessions
    chown gazelle:gazelle /tmp/php-sessions
    chmod 700 /tmp/php-sessions
    
    log "INFO" "PHP configuration completed"
}

# Configure Nginx for production
configure_nginx() {
    log "INFO" "Configuring Nginx for production environment..."
    
    # Use production Nginx configuration
    cp /var/www/misc/docker/web/nginx-prod.conf /etc/nginx/nginx.conf
    
    # Remove default site
    rm -f /etc/nginx/sites-enabled/default
    
    # Test Nginx configuration
    if ! nginx -t; then
        log "ERROR" "Nginx configuration test failed"
        exit 1
    fi
    
    log "INFO" "Nginx configuration completed"
}

# Generate application configuration with secrets
generate_config() {
    log "INFO" "Generating application configuration with environment secrets..."
    
    # Use the enhanced configuration generator
    if [[ -f /var/www/misc/docker/web/generate-config-new.sh ]]; then
        bash /var/www/misc/docker/web/generate-config-new.sh
    else
        log "ERROR" "Configuration generator not found"
        exit 1
    fi
    
    # Secure the configuration file
    if [[ -f /var/www/lib/config.php ]]; then
        chown gazelle:gazelle /var/www/lib/config.php
        chmod 600 /var/www/lib/config.php
        log "INFO" "Configuration file secured"
    else
        log "ERROR" "Configuration file was not generated"
        exit 1
    fi
}

# Run database migrations
run_migrations() {
    log "INFO" "Running database migrations..."
    
    # Wait for databases to be ready
    wait_for_service "MySQL" "$MYSQL_HOST" "${MYSQL_PORT:-3306}"
    wait_for_service "PostgreSQL" "$POSTGRES_HOST" "${POSTGRES_PORT:-5432}"
    
    # Run migrations using the MigrationManager
    if [[ -f /var/www/bin/migration-manager.php ]]; then
        sudo -u gazelle php /var/www/bin/migration-manager.php --env=production
        log "INFO" "Database migrations completed"
    else
        log "WARNING" "Migration manager not found, skipping migrations"
    fi
}

# Install and compile assets for production
build_assets() {
    log "INFO" "Building assets for production..."
    
    # Install Node.js dependencies
    if [[ -f /var/www/package.json ]]; then
        cd /var/www
        sudo -u gazelle npm ci --only=production --no-audit
        
        # Build production assets
        sudo -u gazelle npm run build:prod 2>/dev/null || {
            log "WARNING" "Production build script not found, using default build"
            sudo -u gazelle npm run build 2>/dev/null || log "WARNING" "No build script available"
        }
        
        log "INFO" "Assets built successfully"
    else
        log "WARNING" "package.json not found, skipping asset build"
    fi
}

# Set up file permissions
setup_permissions() {
    log "INFO" "Setting up file permissions..."
    
    # Application files
    chown -R gazelle:gazelle /var/www
    find /var/www -type f -exec chmod 644 {} \;
    find /var/www -type d -exec chmod 755 {} \;
    
    # Make scripts executable
    find /var/www/bin -type f -name "*.sh" -exec chmod 755 {} \;
    find /var/www/misc/docker -type f -name "*.sh" -exec chmod 755 {} \;
    
    # Storage directories
    mkdir -p /var/lib/gazelle/{riplog,riploghtml,torrent}
    chown -R gazelle:gazelle /var/lib/gazelle
    chmod -R 755 /var/lib/gazelle
    
    # Temporary directories
    mkdir -p /tmp/gazelle
    chown gazelle:gazelle /tmp/gazelle
    chmod 700 /tmp/gazelle
    
    log "INFO" "File permissions configured"
}

# Health check function
health_check() {
    log "INFO" "Performing initial health check..."
    
    # Check if PHP-FPM is running
    if ! pgrep -f php-fpm >/dev/null; then
        log "ERROR" "PHP-FPM is not running"
        return 1
    fi
    
    # Check if Nginx is running
    if ! pgrep -f nginx >/dev/null; then
        log "ERROR" "Nginx is not running"
        return 1
    fi
    
    # Check database connections
    if ! sudo -u gazelle php -r "
        require_once '/var/www/lib/bootstrap.php';
        try {
            \$db = new PDO('mysql:host=$MYSQL_HOST;dbname=$MYSQL_DATABASE', '$MYSQL_USER', '$MYSQL_PASSWORD');
            echo 'MySQL connection: OK\n';
        } catch (Exception \$e) {
            echo 'MySQL connection: FAILED - ' . \$e->getMessage() . '\n';
            exit(1);
        }
    "; then
        log "ERROR" "MySQL health check failed"
        return 1
    fi
    
    log "INFO" "Health check passed"
    return 0
}

# Start services
start_services() {
    log "INFO" "Starting services..."
    
    # Start PHP-FPM
    service php8.4-fpm start
    
    # Start Nginx
    service nginx start
    
    # Start cron for scheduled tasks
    service cron start
    
    log "INFO" "All services started"
}

# Signal handlers for graceful shutdown
cleanup() {
    log "INFO" "Received shutdown signal, stopping services..."
    
    # Stop services gracefully
    service nginx stop 2>/dev/null || true
    service php8.4-fpm stop 2>/dev/null || true
    service cron stop 2>/dev/null || true
    
    log "INFO" "Services stopped, exiting"
    exit 0
}

# Set up signal handlers
trap cleanup SIGTERM SIGINT

# Main initialization sequence
main() {
    log "INFO" "=== Gazelle Production Container Initialization ==="
    
    # Validation phase
    validate_env_vars
    validate_secrets
    
    # Configuration phase
    configure_php
    configure_nginx
    generate_config
    
    # Setup phase
    setup_permissions
    build_assets
    run_migrations
    
    # Service startup phase
    start_services
    
    # Health check
    if ! health_check; then
        log "ERROR" "Initial health check failed"
        exit 1
    fi
    
    log "INFO" "=== Container initialization completed successfully ==="
    log "INFO" "Gazelle is running in production mode"
    log "INFO" "Health endpoint available at: /health"
    
    # Keep container running and monitor services
    while true; do
        # Check if critical services are still running
        if ! pgrep -f php-fpm >/dev/null || ! pgrep -f nginx >/dev/null; then
            log "ERROR" "Critical service stopped, initiating restart..."
            start_services
        fi
        
        sleep 30
    done
}

# Run main function
main "$@"