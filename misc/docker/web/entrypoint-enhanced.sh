#!/bin/bash

# Enhanced entrypoint script with intelligent dependency management
# Implements exponential backoff retry logic and comprehensive logging

set -euo pipefail

# Get script directory for sourcing utilities
readonly SCRIPT_DIR="$(dirname "${BASH_SOURCE[0]}")"

# Source logging and error handling utilities
source "$SCRIPT_DIR/logging-utils.sh"
source "$SCRIPT_DIR/error-handler.sh"

# Configuration
readonly SCRIPT_NAME="$(basename "$0")"
readonly MAX_WAIT_TIME="${MAX_WAIT_TIME:-300}"  # 5 minutes max wait
readonly INITIAL_WAIT="${INITIAL_WAIT:-1}"      # 1 second initial wait

# Initialize error handling system
init_error_handling

# Validate environment before proceeding
if ! validate_environment; then
    log_fatal "ENTRYPOINT" "Environment validation failed, cannot continue"
    exit 1
fi

# Exponential backoff retry logic with enhanced logging
wait_for_service() {
    local service_name="$1"
    local host="$2"
    local port="$3"
    local timeout="${4:-$MAX_WAIT_TIME}"
    
    log_info "DEPENDENCY" "Waiting for $service_name at $host:$port..."
    start_timer "wait_$service_name"
    
    local wait_time=$INITIAL_WAIT
    local total_wait=0
    local attempt=1
    
    while ! nc -z "$host" "$port" >/dev/null 2>&1; do
        if [ $total_wait -ge $timeout ]; then
            end_timer "wait_$service_name"
            log_error "DEPENDENCY" "Timeout waiting for $service_name after ${timeout}s"
            log_error_with_suggestions "Service $service_name at $host:$port is not responding" "$service_name" "connection"
            return 1
        fi
        
        log_debug "DEPENDENCY" "Attempt $attempt: $service_name not ready, waiting ${wait_time}s..."
        sleep $wait_time
        
        total_wait=$((total_wait + wait_time))
        attempt=$((attempt + 1))
        
        # Exponential backoff with jitter and max cap
        wait_time=$((wait_time * 2))
        if [ $wait_time -gt 30 ]; then
            wait_time=30
        fi
        
        # Add jitter (random 0-20% of wait_time)
        local jitter=$((wait_time * RANDOM / 32768 / 5))
        wait_time=$((wait_time + jitter))
    done
    
    local duration=$(end_timer "wait_$service_name")
    log_info "DEPENDENCY" "$service_name is ready! (took ${duration}s, $attempt attempts)"
    return 0
}

# Health check validation before proceeding
validate_service_health() {
    local service_name="$1"
    local host="$2"
    local port="$3"
    local health_check_cmd="$4"
    
    log_debug "HEALTH" "Validating $service_name health..."
    start_timer "health_$service_name"
    
    # Basic connectivity check
    if ! nc -z "$host" "$port" >/dev/null 2>&1; then
        end_timer "health_$service_name"
        log_health_check "$service_name" "fail" "Connectivity check failed"
        return 1
    fi
    
    # Custom health check if provided
    if [ -n "$health_check_cmd" ]; then
        log_debug "HEALTH" "Running custom health check for $service_name: $health_check_cmd"
        if ! eval "$health_check_cmd" >/dev/null 2>&1; then
            local duration=$(end_timer "health_$service_name")
            log_health_check "$service_name" "warn" "Custom health check failed, but continuing" "${duration}ms"
            return 0  # Don't fail on custom health checks, just warn
        fi
    fi
    
    local duration=$(end_timer "health_$service_name")
    log_health_check "$service_name" "pass" "Health validation passed" "${duration}ms"
    return 0
}

# Enhanced service startup with proper error handling
run_service() {
    local service_name="$1"
    
    log_info "SERVICE" "Starting service: $service_name"
    start_timer "start_$service_name"
    
    add_error_context "service_name" "$service_name"
    add_error_context "operation" "service_start"
    
    if service "$service_name" start; then
        local duration=$(end_timer "start_$service_name")
        log_info "SERVICE" "Service $service_name started successfully (${duration}s)"
        
        # Give service a moment to fully initialize
        sleep 2
        
        # Verify service is actually running
        if service "$service_name" status >/dev/null 2>&1; then
            log_debug "SERVICE" "Service $service_name status check passed"
        else
            log_warn "SERVICE" "Service $service_name may not be fully ready"
        fi
    else
        end_timer "start_$service_name"
        log_error_with_suggestions "Failed to start service: $service_name" "$service_name" "startup"
        return 1
    fi
    
    clear_error_context
}

# Main initialization function
main() {
    log_info "ENTRYPOINT" "Starting enhanced Gazelle container initialization..."
    log_info "ENTRYPOINT" "Environment: ${ENV:-development}"
    log_info "ENTRYPOINT" "Debug mode: $DEBUG_MODE"
    log_info "ENTRYPOINT" "Log level: $LOG_LEVEL"
    log_info "ENTRYPOINT" "Max wait time: ${MAX_WAIT_TIME}s"
    
    start_progress 10 "Gazelle Container Initialization"
    
    # Phase 1: Wait for all service dependencies
    step_progress "Waiting for service dependencies"
    
    # Wait for MySQL with health check
    if ! wait_for_service "MySQL" "mysql" "3306"; then
        log_error "ENTRYPOINT" "MySQL dependency check failed"
        exit 1
    fi
    
    # Validate MySQL health
    mysql_health_check="mysql -h mysql -u ${MYSQL_USER:-gazelle} -p${MYSQL_PASSWORD:-password} -e 'SELECT 1' >/dev/null 2>&1"
    if ! validate_service_health "MySQL" "mysql" "3306" "$mysql_health_check"; then
        log_error "ENTRYPOINT" "MySQL health validation failed"
        exit 1
    fi
    
    # Wait for PostgreSQL
    if ! wait_for_service "PostgreSQL" "pg" "5432"; then
        log_error "ENTRYPOINT" "PostgreSQL dependency check failed"
        exit 1
    fi
    
    # Validate PostgreSQL health
    pg_health_check="PGPASSWORD=${POSTGRES_PASSWORD:-nyalapw} psql -h pg -U ${POSTGRES_USER:-nyala} -d ${POSTGRES_DB:-gz} -c 'SELECT 1' >/dev/null 2>&1"
    if ! validate_service_health "PostgreSQL" "pg" "5432" "$pg_health_check"; then
        log_error "ENTRYPOINT" "PostgreSQL health validation failed"
        exit 1
    fi
    
    # Wait for Memcached
    if ! wait_for_service "Memcached" "memcached" "11211"; then
        log_error "ENTRYPOINT" "Memcached dependency check failed"
        exit 1
    fi
    
    # Validate Memcached health
    memcached_health_check="echo 'version' | nc memcached 11211 | grep -q VERSION"
    if ! validate_service_health "Memcached" "memcached" "11211" "$memcached_health_check"; then
        log_error "ENTRYPOINT" "Memcached health validation failed"
        exit 1
    fi
    
    log_info "ENTRYPOINT" "All service dependencies are ready!"
    
    # Phase 2: Application initialization (if not already done)
    if [ ! -e .docker-init-done ]; then
        step_progress "First-time application initialization"
        
        # Generate configuration
        step_progress "Generating application configuration"
        if ! "$(dirname "$0")"/generate-config.sh; then
            log_error_with_suggestions "Configuration generation failed" "config" "generation"
            exit 1
        fi
        
        # Install PHP dependencies
        step_progress "Installing PHP dependencies with Composer"
        composer --version
        if ! composer install --no-progress --optimize-autoloader; then
            log_error_with_suggestions "Composer installation failed" "composer" "install"
            exit 1
        fi
        
        # Apply local patches
        step_progress "Applying local patches"
        if ! bin/local-patch; then
            log_error "ENTRYPOINT" "Local patch application failed"
            exit 1
        fi
        
        # Node.js and asset setup
        step_progress "Setting up Node.js environment and assets"
        log_info "ENTRYPOINT" "This may take a while, please be patient..."
        
        if ! bin/config-css /tmp/config-css.js; then
            log_error "ENTRYPOINT" "CSS configuration failed"
            exit 1
        fi
        
        if ! npm install -g npm@11.4.1; then
            log_error_with_suggestions "NPM global installation failed" "npm" "install"
            exit 1
        fi
        
        if ! npm install cypress; then
            log_error_with_suggestions "Cypress installation failed" "npm" "install"
            exit 1
        fi
        
        if ! npx update-browserslist-db@latest; then
            log_error_with_suggestions "Browserslist update failed" "npm" "install"
            exit 1
        fi
        
        if ! npx puppeteer browsers install chrome; then
            log_error_with_suggestions "Puppeteer Chrome installation failed" "npm" "install"
            exit 1
        fi
        
        if ! bin/config-css /tmp/config-css.js; then
            log_error "ENTRYPOINT" "CSS configuration (second pass) failed"
            exit 1
        fi
        
        if ! npm run dev; then
            log_error_with_suggestions "NPM development build failed" "npm" "install"
            exit 1
        fi
        
        touch .docker-init-done
        log_info "ENTRYPOINT" "First-time initialization completed successfully!"
    else
        step_progress "Application already initialized, skipping setup phase"
    fi
    
    # Phase 3: Database migrations
    step_progress "Running database migrations"
    
    PHINXBIN=/var/www/vendor/bin/phinx
    
    # Phase 1 MySQL migrations
    step_progress "Running Phase 1 MySQL migrations"
    if ! FKEY_MY_DATABASE=1 LOCK_MY_DATABASE=1 "$PHINXBIN" migrate -e gazelle; then
        log_error_with_suggestions "Phase 1 MySQL migrations failed" "mysql" "migration"
        exit 1
    fi
    
    # PostgreSQL migrations
    step_progress "Running PostgreSQL migrations"
    if ! "$PHINXBIN" migrate -c ./misc/phinx-pg.php; then
        log_error_with_suggestions "PostgreSQL migrations failed" "postgresql" "migration"
        exit 1
    fi
    
    # Phase 2 MySQL migrations
    step_progress "Running Phase 2 MySQL migrations"
    if ! "$PHINXBIN" migrate -c ./misc/my2-phinx.php; then
        log_error_with_suggestions "Phase 2 MySQL migrations failed" "mysql" "migration"
        exit 1
    fi
    
    log_info "ENTRYPOINT" "All database migrations completed successfully!"
    
    # Phase 4: Start application services
    step_progress "Starting application services"
    
    run_service cron
    run_service nginx
    run_service "php${PHP_VER}-fpm"
    
    # Set up crontab
    step_progress "Installing crontab"
    if ! crontab /var/www/misc/docker/web/crontab; then
        log_error "ENTRYPOINT" "Crontab installation failed"
        exit 1
    fi
    
    finish_progress "Gazelle Container Initialization"
    
    log_info "ENTRYPOINT" "All services started successfully!"
    log_info "ENTRYPOINT" "Gazelle application is ready!"
    log_info "ENTRYPOINT" "Access the application at: http://localhost:7001"
    
    # Phase 5: Keep container running and monitor logs
    log_info "ENTRYPOINT" "Monitoring application logs..."
    log_info "ENTRYPOINT" "Container initialization completed successfully!"
    
    # Generate final status report
    if [[ "$DEBUG_MODE" == "true" ]]; then
        generate_error_report >/dev/null
    fi
    
    # Tail logs to keep container running
    tail -f /var/log/nginx/access.log
}

# Script entry point
if [[ "${BASH_SOURCE[0]}" == "${0}" ]]; then
    main "$@"
fi