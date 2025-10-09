#!/bin/bash

# Enhanced error handling system for Docker container initialization
# Provides detailed error reporting with context and recovery suggestions

# Source logging utilities
source "$(dirname "${BASH_SOURCE[0]}")/logging-utils.sh"

# Error handling configuration
readonly ERROR_LOG_FILE="${ERROR_LOG_FILE:-/var/log/gazelle-init-errors.log}"
readonly ENABLE_ERROR_RECOVERY="${ENABLE_ERROR_RECOVERY:-true}"
readonly MAX_RECOVERY_ATTEMPTS="${MAX_RECOVERY_ATTEMPTS:-3}"

# Error recovery tracking
declare -A RECOVERY_ATTEMPTS

# Initialize error logging
init_error_handling() {
    # Create error log directory if it doesn't exist
    mkdir -p "$(dirname "$ERROR_LOG_FILE")"
    
    # Set up error trapping
    set -eE  # Exit on error, inherit ERR trap in functions
    trap 'handle_script_error $? $LINENO "$BASH_COMMAND" "${FUNCNAME[*]}" "${BASH_SOURCE[*]}"' ERR
    
    log_debug "ERROR_HANDLER" "Error handling initialized"
    log_debug "ERROR_HANDLER" "Error log file: $ERROR_LOG_FILE"
    log_debug "ERROR_HANDLER" "Recovery enabled: $ENABLE_ERROR_RECOVERY"
}

# Enhanced error handler with context and recovery
handle_script_error() {
    local exit_code=$1
    local line_number=$2
    local failed_command="$3"
    local function_stack="$4"
    local source_stack="$5"
    
    # Disable error trapping to prevent recursive errors
    set +eE
    trap - ERR
    
    # Log the error with full context
    log_error "ERROR_HANDLER" "Script error occurred!"
    log_error "ERROR_HANDLER" "Exit code: $exit_code"
    log_error "ERROR_HANDLER" "Line number: $line_number"
    log_error "ERROR_HANDLER" "Failed command: $failed_command"
    log_error "ERROR_HANDLER" "Function stack: $function_stack"
    log_error "ERROR_HANDLER" "Source stack: $source_stack"
    
    # Add error context
    add_error_context "exit_code" "$exit_code"
    add_error_context "line_number" "$line_number"
    add_error_context "failed_command" "$failed_command"
    add_error_context "timestamp" "$(date -u '+%Y-%m-%dT%H:%M:%SZ')"
    add_error_context "pid" "$$"
    add_error_context "user" "$(whoami)"
    add_error_context "pwd" "$(pwd)"
    
    # Log to error file
    log_error_to_file "$exit_code" "$line_number" "$failed_command" "$function_stack"
    
    # Analyze error and provide specific guidance
    analyze_and_suggest_fix "$failed_command" "$exit_code"
    
    # Attempt recovery if enabled
    if [[ "$ENABLE_ERROR_RECOVERY" == "true" ]]; then
        attempt_error_recovery "$failed_command" "$exit_code"
    fi
    
    # Final cleanup and exit
    cleanup_on_error
    exit $exit_code
}

# Log error details to file for debugging
log_error_to_file() {
    local exit_code=$1
    local line_number=$2
    local failed_command="$3"
    local function_stack="$4"
    
    {
        echo "=== ERROR REPORT ==="
        echo "Timestamp: $(date -u '+%Y-%m-%dT%H:%M:%SZ')"
        echo "Exit Code: $exit_code"
        echo "Line Number: $line_number"
        echo "Failed Command: $failed_command"
        echo "Function Stack: $function_stack"
        echo "Process ID: $$"
        echo "User: $(whoami)"
        echo "Working Directory: $(pwd)"
        echo "Environment Variables:"
        env | grep -E '^(ENV|DEBUG_MODE|LOG_LEVEL|MYSQL_|POSTGRES_|PHP_VER)' | sort
        echo "=== END ERROR REPORT ==="
        echo ""
    } >> "$ERROR_LOG_FILE"
}

# Analyze error and provide specific suggestions
analyze_and_suggest_fix() {
    local failed_command="$1"
    local exit_code="$2"
    
    log_info "ERROR_HANDLER" "Analyzing error for recovery suggestions..."
    
    case "$failed_command" in
        *"nc -z"*)
            local service=$(echo "$failed_command" | grep -o -E '(mysql|pg|memcached|sphinx)' | head -1)
            log_error_with_suggestions "Network connectivity check failed" "$service" "connection"
            ;;
        *"composer install"*)
            log_error_with_suggestions "Composer dependency installation failed" "composer" "install"
            ;;
        *"npm install"*|*"npm run"*)
            log_error_with_suggestions "NPM operation failed" "npm" "install"
            ;;
        *"phinx migrate"*)
            local db_type="mysql"
            if [[ "$failed_command" == *"phinx-pg"* ]]; then
                db_type="postgresql"
            fi
            log_error_with_suggestions "Database migration failed" "$db_type" "migration"
            ;;
        *"service"*"start"*)
            local service=$(echo "$failed_command" | grep -o -E '(nginx|php.*-fpm|cron)' | head -1)
            log_error_with_suggestions "Service startup failed" "$service" "startup"
            ;;
        *"mysql"*)
            log_error_with_suggestions "MySQL operation failed" "mysql" "connection"
            ;;
        *"psql"*|*"PGPASSWORD"*)
            log_error_with_suggestions "PostgreSQL operation failed" "postgresql" "connection"
            ;;
        *)
            log_error "ERROR_HANDLER" "Generic error occurred"
            log_info "ERROR_HANDLER" "General troubleshooting steps:"
            log_info "ERROR_HANDLER" "  1. Check container logs: docker logs <container_name>"
            log_info "ERROR_HANDLER" "  2. Verify all required services are running: docker ps"
            log_info "ERROR_HANDLER" "  3. Check available disk space: df -h"
            log_info "ERROR_HANDLER" "  4. Review error log: cat $ERROR_LOG_FILE"
            log_info "ERROR_HANDLER" "  5. Try restarting the container: docker restart <container_name>"
            ;;
    esac
    
    # Exit code specific suggestions
    case "$exit_code" in
        1)
            log_info "ERROR_HANDLER" "Exit code 1: General error - check command syntax and permissions"
            ;;
        2)
            log_info "ERROR_HANDLER" "Exit code 2: Misuse of shell builtins - check command usage"
            ;;
        126)
            log_info "ERROR_HANDLER" "Exit code 126: Command not executable - check file permissions"
            ;;
        127)
            log_info "ERROR_HANDLER" "Exit code 127: Command not found - check if command is installed"
            ;;
        130)
            log_info "ERROR_HANDLER" "Exit code 130: Script terminated by Ctrl+C"
            ;;
    esac
}

# Attempt automatic error recovery
attempt_error_recovery() {
    local failed_command="$1"
    local exit_code="$2"
    local recovery_key="${failed_command}_${exit_code}"
    
    # Check if we've already attempted recovery for this error
    local attempts="${RECOVERY_ATTEMPTS[$recovery_key]:-0}"
    if [ "$attempts" -ge "$MAX_RECOVERY_ATTEMPTS" ]; then
        log_error "ERROR_HANDLER" "Maximum recovery attempts ($MAX_RECOVERY_ATTEMPTS) reached for this error"
        return 1
    fi
    
    # Increment recovery attempt counter
    RECOVERY_ATTEMPTS["$recovery_key"]=$((attempts + 1))
    
    log_info "ERROR_HANDLER" "Attempting automatic recovery (attempt $((attempts + 1))/$MAX_RECOVERY_ATTEMPTS)..."
    
    case "$failed_command" in
        *"nc -z"*)
            log_info "ERROR_HANDLER" "Attempting service connectivity recovery..."
            sleep 5
            return 0  # Let the retry logic in wait_for_service handle this
            ;;
        *"composer install"*)
            log_info "ERROR_HANDLER" "Attempting Composer recovery..."
            composer clear-cache 2>/dev/null || true
            sleep 2
            return 0
            ;;
        *"npm install"*)
            log_info "ERROR_HANDLER" "Attempting NPM recovery..."
            npm cache clean --force 2>/dev/null || true
            sleep 2
            return 0
            ;;
        *"service"*"start"*)
            log_info "ERROR_HANDLER" "Attempting service restart recovery..."
            sleep 3
            return 0
            ;;
        *)
            log_warn "ERROR_HANDLER" "No automatic recovery available for this error type"
            return 1
            ;;
    esac
}

# Cleanup function called on error
cleanup_on_error() {
    log_info "ERROR_HANDLER" "Performing error cleanup..."
    
    # Stop any running services that might be in a bad state
    for service in nginx "php${PHP_VER}-fpm" cron; do
        if service "$service" status >/dev/null 2>&1; then
            log_debug "ERROR_HANDLER" "Stopping service: $service"
            service "$service" stop >/dev/null 2>&1 || true
        fi
    done
    
    # Clear any temporary files or locks
    rm -f /tmp/.gazelle-init-* 2>/dev/null || true
    
    # Log cleanup completion
    log_debug "ERROR_HANDLER" "Error cleanup completed"
}

# Validate environment before starting
validate_environment() {
    log_info "ERROR_HANDLER" "Validating environment..."
    
    local validation_errors=0
    
    # Check required environment variables
    local required_vars=("PHP_VER" "MYSQL_USER" "MYSQL_PASSWORD")
    for var in "${required_vars[@]}"; do
        if [ -z "${!var:-}" ]; then
            log_error "ERROR_HANDLER" "Required environment variable not set: $var"
            validation_errors=$((validation_errors + 1))
        fi
    done
    
    # Check required directories
    local required_dirs=("/var/www" "/var/log")
    for dir in "${required_dirs[@]}"; do
        if [ ! -d "$dir" ]; then
            log_error "ERROR_HANDLER" "Required directory does not exist: $dir"
            validation_errors=$((validation_errors + 1))
        fi
    done
    
    # Check required commands
    local required_commands=("composer" "npm" "nc" "mysql" "psql")
    for cmd in "${required_commands[@]}"; do
        if ! command -v "$cmd" >/dev/null 2>&1; then
            log_error "ERROR_HANDLER" "Required command not found: $cmd"
            validation_errors=$((validation_errors + 1))
        fi
    done
    
    if [ $validation_errors -gt 0 ]; then
        log_error "ERROR_HANDLER" "Environment validation failed with $validation_errors errors"
        log_info "ERROR_HANDLER" "Please fix the above issues and restart the container"
        return 1
    fi
    
    log_info "ERROR_HANDLER" "Environment validation passed"
    return 0
}

# Generate error report for debugging
generate_error_report() {
    local report_file="/tmp/gazelle-error-report-$(date +%Y%m%d-%H%M%S).txt"
    
    log_info "ERROR_HANDLER" "Generating comprehensive error report..."
    
    {
        echo "=== GAZELLE CONTAINER ERROR REPORT ==="
        echo "Generated: $(date -u '+%Y-%m-%dT%H:%M:%SZ')"
        echo ""
        
        echo "=== SYSTEM INFORMATION ==="
        echo "Hostname: $(hostname)"
        echo "OS: $(cat /etc/os-release | grep PRETTY_NAME | cut -d'"' -f2)"
        echo "Kernel: $(uname -r)"
        echo "Architecture: $(uname -m)"
        echo "Uptime: $(uptime)"
        echo ""
        
        echo "=== CONTAINER ENVIRONMENT ==="
        env | grep -E '^(ENV|DEBUG_MODE|LOG_LEVEL|MYSQL_|POSTGRES_|PHP_VER|NODE_)' | sort
        echo ""
        
        echo "=== DISK USAGE ==="
        df -h
        echo ""
        
        echo "=== MEMORY USAGE ==="
        free -h
        echo ""
        
        echo "=== PROCESS LIST ==="
        ps aux
        echo ""
        
        echo "=== NETWORK CONNECTIVITY ==="
        echo "Testing MySQL connectivity:"
        nc -z mysql 3306 && echo "MySQL: OK" || echo "MySQL: FAILED"
        echo "Testing PostgreSQL connectivity:"
        nc -z pg 5432 && echo "PostgreSQL: OK" || echo "PostgreSQL: FAILED"
        echo "Testing Memcached connectivity:"
        nc -z memcached 11211 && echo "Memcached: OK" || echo "Memcached: FAILED"
        echo ""
        
        echo "=== SERVICE STATUS ==="
        for service in nginx "php${PHP_VER}-fpm" cron; do
            echo -n "$service: "
            service "$service" status >/dev/null 2>&1 && echo "RUNNING" || echo "STOPPED"
        done
        echo ""
        
        echo "=== LOG FILES ==="
        echo "--- Nginx Error Log (last 20 lines) ---"
        tail -20 /var/log/nginx/error.log 2>/dev/null || echo "No nginx error log found"
        echo ""
        
        echo "--- PHP-FPM Error Log (last 20 lines) ---"
        tail -20 /var/log/php*-fpm.log 2>/dev/null || echo "No PHP-FPM error log found"
        echo ""
        
        echo "--- Gazelle Init Error Log ---"
        cat "$ERROR_LOG_FILE" 2>/dev/null || echo "No init error log found"
        echo ""
        
        echo "=== END ERROR REPORT ==="
    } > "$report_file"
    
    log_info "ERROR_HANDLER" "Error report generated: $report_file"
    echo "$report_file"
}

# Export functions for use in other scripts
export -f init_error_handling handle_script_error validate_environment generate_error_report