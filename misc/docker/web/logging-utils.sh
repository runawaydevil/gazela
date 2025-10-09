#!/bin/bash

# Logging utilities for Docker container initialization
# Provides structured logging with multiple levels and error handling

# Configuration
readonly LOG_LEVEL="${LOG_LEVEL:-INFO}"
readonly DEBUG_MODE="${DEBUG_MODE:-false}"
readonly LOG_FORMAT="${LOG_FORMAT:-colored}"  # colored, json, plain

# Color codes for logging
readonly RED='\033[0;31m'
readonly GREEN='\033[0;32m'
readonly YELLOW='\033[1;33m'
readonly BLUE='\033[0;34m'
readonly PURPLE='\033[0;35m'
readonly CYAN='\033[0;36m'
readonly NC='\033[0m' # No Color

# Log level priorities (higher number = higher priority)
declare -A LOG_PRIORITIES=(
    ["TRACE"]=0
    ["DEBUG"]=1
    ["INFO"]=2
    ["WARN"]=3
    ["ERROR"]=4
    ["FATAL"]=5
)

# Get current log level priority
get_log_priority() {
    echo "${LOG_PRIORITIES[$LOG_LEVEL]:-2}"
}

# Check if message should be logged based on level
should_log() {
    local message_level="$1"
    local current_priority=$(get_log_priority)
    local message_priority="${LOG_PRIORITIES[$message_level]:-2}"
    
    [ "$message_priority" -ge "$current_priority" ]
}

# Format log message based on LOG_FORMAT
format_log_message() {
    local level="$1"
    local component="$2"
    local message="$3"
    local timestamp=$(date '+%Y-%m-%d %H:%M:%S')
    local iso_timestamp=$(date -u '+%Y-%m-%dT%H:%M:%SZ')
    
    case "$LOG_FORMAT" in
        "json")
            # JSON structured logging
            printf '{"timestamp":"%s","level":"%s","component":"%s","message":"%s","pid":%d}\n' \
                "$iso_timestamp" "$level" "$component" "$message" "$$"
            ;;
        "plain")
            # Plain text without colors
            printf '[%s] [%s] [%s] %s\n' "$timestamp" "$component" "$level" "$message"
            ;;
        "colored"|*)
            # Colored output (default)
            case "$level" in
                ERROR|FATAL)
                    printf "${RED}[%s] [%s] [%s]${NC} %s\n" "$timestamp" "$component" "$level" "$message"
                    ;;
                WARN)
                    printf "${YELLOW}[%s] [%s] [%s]${NC} %s\n" "$timestamp" "$component" "$level" "$message"
                    ;;
                INFO)
                    printf "${GREEN}[%s] [%s] [%s]${NC} %s\n" "$timestamp" "$component" "$level" "$message"
                    ;;
                DEBUG)
                    printf "${BLUE}[%s] [%s] [%s]${NC} %s\n" "$timestamp" "$component" "$level" "$message"
                    ;;
                TRACE)
                    printf "${PURPLE}[%s] [%s] [%s]${NC} %s\n" "$timestamp" "$component" "$level" "$message"
                    ;;
                *)
                    printf "[%s] [%s] [%s] %s\n" "$timestamp" "$component" "$level" "$message"
                    ;;
            esac
            ;;
    esac
}

# Main logging function
log_message() {
    local level="$1"
    local component="${2:-MAIN}"
    shift 2
    local message="$*"
    
    # Check if we should log this level
    if ! should_log "$level"; then
        return 0
    fi
    
    # Special handling for DEBUG mode
    if [[ "$level" == "DEBUG" && "$DEBUG_MODE" != "true" && "$LOG_LEVEL" != "DEBUG" && "$LOG_LEVEL" != "TRACE" ]]; then
        return 0
    fi
    
    # Format and output the message
    local formatted_message
    formatted_message=$(format_log_message "$level" "$component" "$message")
    
    # Send ERROR and FATAL to stderr, others to stdout
    if [[ "$level" == "ERROR" || "$level" == "FATAL" ]]; then
        echo -e "$formatted_message" >&2
    else
        echo -e "$formatted_message"
    fi
}

# Convenience logging functions
log_trace() {
    log_message "TRACE" "$@"
}

log_debug() {
    log_message "DEBUG" "$@"
}

log_info() {
    log_message "INFO" "$@"
}

log_warn() {
    log_message "WARN" "$@"
}

log_error() {
    log_message "ERROR" "$@"
}

log_fatal() {
    log_message "FATAL" "$@"
}

# Progress logging with step tracking
declare -g CURRENT_STEP=0
declare -g TOTAL_STEPS=0

start_progress() {
    local total="$1"
    local description="$2"
    
    TOTAL_STEPS="$total"
    CURRENT_STEP=0
    
    log_info "PROGRESS" "Starting: $description (0/$total steps)"
}

step_progress() {
    local description="$1"
    
    CURRENT_STEP=$((CURRENT_STEP + 1))
    
    log_info "PROGRESS" "Step $CURRENT_STEP/$TOTAL_STEPS: $description"
}

finish_progress() {
    local description="$1"
    
    log_info "PROGRESS" "Completed: $description ($TOTAL_STEPS/$TOTAL_STEPS steps)"
}

# Error context tracking
declare -A ERROR_CONTEXTS

add_error_context() {
    local key="$1"
    local value="$2"
    ERROR_CONTEXTS["$key"]="$value"
}

clear_error_context() {
    ERROR_CONTEXTS=()
}

log_error_with_context() {
    local message="$1"
    local component="${2:-ERROR}"
    
    log_error "$component" "$message"
    
    if [ ${#ERROR_CONTEXTS[@]} -gt 0 ]; then
        log_error "$component" "Error context:"
        for key in "${!ERROR_CONTEXTS[@]}"; do
            log_error "$component" "  $key: ${ERROR_CONTEXTS[$key]}"
        done
    fi
}

# Service-specific error suggestions
get_error_suggestions() {
    local service="$1"
    local error_type="$2"
    
    case "$service" in
        "mysql"|"database")
            case "$error_type" in
                "connection")
                    echo "MySQL connection troubleshooting:"
                    echo "  1. Verify MySQL container is running: docker ps | grep mysql"
                    echo "  2. Check MySQL logs: docker logs <mysql_container>"
                    echo "  3. Test connection: mysql -h mysql -u \$MYSQL_USER -p"
                    echo "  4. Verify credentials in environment variables"
                    echo "  5. Check network connectivity between containers"
                    ;;
                "migration")
                    echo "MySQL migration troubleshooting:"
                    echo "  1. Check migration file syntax"
                    echo "  2. Verify database schema permissions"
                    echo "  3. Review migration logs for specific errors"
                    echo "  4. Check if migrations were partially applied"
                    echo "  5. Consider manual rollback if needed"
                    ;;
            esac
            ;;
        "postgresql"|"pg")
            case "$error_type" in
                "connection")
                    echo "PostgreSQL connection troubleshooting:"
                    echo "  1. Verify PostgreSQL container is running: docker ps | grep pg"
                    echo "  2. Check PostgreSQL logs: docker logs <pg_container>"
                    echo "  3. Test connection: psql -h pg -U \$POSTGRES_USER -d \$POSTGRES_DB"
                    echo "  4. Verify credentials and database name"
                    echo "  5. Check pg_hba.conf configuration"
                    ;;
            esac
            ;;
        "memcached"|"cache")
            case "$error_type" in
                "connection")
                    echo "Memcached connection troubleshooting:"
                    echo "  1. Verify Memcached container is running: docker ps | grep memcached"
                    echo "  2. Test connection: echo 'version' | nc memcached 11211"
                    echo "  3. Check Memcached logs: docker logs <memcached_container>"
                    echo "  4. Verify port 11211 is accessible"
                    ;;
            esac
            ;;
        "nginx"|"web")
            case "$error_type" in
                "startup")
                    echo "Nginx startup troubleshooting:"
                    echo "  1. Test configuration: nginx -t"
                    echo "  2. Check error logs: tail -f /var/log/nginx/error.log"
                    echo "  3. Verify port 80 availability: netstat -tlnp | grep :80"
                    echo "  4. Check file permissions in document root"
                    echo "  5. Verify nginx.conf syntax"
                    ;;
            esac
            ;;
        "php-fpm"|"php")
            case "$error_type" in
                "startup")
                    echo "PHP-FPM startup troubleshooting:"
                    echo "  1. Test configuration: php-fpm -t"
                    echo "  2. Check PHP-FPM logs: tail -f /var/log/php*-fpm.log"
                    echo "  3. Verify socket permissions and ownership"
                    echo "  4. Check PHP memory limits and extensions"
                    echo "  5. Review pool configuration"
                    ;;
            esac
            ;;
        "composer")
            case "$error_type" in
                "install")
                    echo "Composer installation troubleshooting:"
                    echo "  1. Check internet connectivity"
                    echo "  2. Verify composer.json syntax: composer validate"
                    echo "  3. Clear composer cache: composer clear-cache"
                    echo "  4. Check available disk space"
                    echo "  5. Try with --no-dev flag for production"
                    ;;
            esac
            ;;
        "npm"|"node")
            case "$error_type" in
                "install")
                    echo "NPM installation troubleshooting:"
                    echo "  1. Check internet connectivity"
                    echo "  2. Clear npm cache: npm cache clean --force"
                    echo "  3. Delete node_modules and package-lock.json"
                    echo "  4. Check Node.js version compatibility"
                    echo "  5. Try with --legacy-peer-deps flag"
                    ;;
            esac
            ;;
    esac
}

# Log error with automatic suggestions
log_error_with_suggestions() {
    local message="$1"
    local service="$2"
    local error_type="$3"
    local component="${4:-ERROR}"
    
    log_error "$component" "$message"
    
    local suggestions
    suggestions=$(get_error_suggestions "$service" "$error_type")
    
    if [ -n "$suggestions" ]; then
        log_info "$component" "$suggestions"
    fi
}

# Performance timing utilities
declare -A TIMER_START_TIMES

start_timer() {
    local timer_name="$1"
    TIMER_START_TIMES["$timer_name"]=$(date +%s.%N)
    log_debug "TIMER" "Started timer: $timer_name"
}

end_timer() {
    local timer_name="$1"
    local start_time="${TIMER_START_TIMES[$timer_name]}"
    
    if [ -z "$start_time" ]; then
        log_warn "TIMER" "Timer '$timer_name' was not started"
        return 1
    fi
    
    local end_time=$(date +%s.%N)
    local duration=$(echo "$end_time - $start_time" | bc -l 2>/dev/null || echo "unknown")
    
    log_info "TIMER" "Timer '$timer_name' completed in ${duration}s"
    unset TIMER_START_TIMES["$timer_name"]
    
    echo "$duration"
}

# Health check logging
log_health_check() {
    local service="$1"
    local status="$2"  # "pass", "fail", "warn"
    local details="$3"
    local response_time="${4:-}"
    
    case "$status" in
        "pass")
            if [ -n "$response_time" ]; then
                log_info "HEALTH" "$service: PASS (${response_time}ms) - $details"
            else
                log_info "HEALTH" "$service: PASS - $details"
            fi
            ;;
        "fail")
            log_error "HEALTH" "$service: FAIL - $details"
            ;;
        "warn")
            log_warn "HEALTH" "$service: WARN - $details"
            ;;
    esac
}

# Export functions for use in other scripts
export -f log_message log_trace log_debug log_info log_warn log_error log_fatal
export -f start_progress step_progress finish_progress
export -f add_error_context clear_error_context log_error_with_context
export -f get_error_suggestions log_error_with_suggestions
export -f start_timer end_timer log_health_check