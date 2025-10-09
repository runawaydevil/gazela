#!/bin/bash

# Environment Configuration Migration Script
# This script helps migrate from old environment variable formats to the new consolidated format

set -euo pipefail

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

# Logging function
log() {
    local level="$1"
    shift
    case "$level" in
        "INFO")  echo -e "${GREEN}[INFO]${NC} $*" ;;
        "WARN")  echo -e "${YELLOW}[WARN]${NC} $*" ;;
        "ERROR") echo -e "${RED}[ERROR]${NC} $*" ;;
        "DEBUG") echo -e "${BLUE}[DEBUG]${NC} $*" ;;
    esac
}

# Check if .env file exists
check_env_file() {
    if [[ ! -f .env ]]; then
        log "INFO" "No .env file found. Creating from template..."
        if [[ -f .env.example ]]; then
            cp .env.example .env
            log "INFO" "Created .env from .env.example"
            log "WARN" "Please review and update the .env file with your actual values"
            return 0
        else
            log "ERROR" ".env.example not found. Cannot create .env file"
            return 1
        fi
    fi
    
    log "INFO" "Found existing .env file"
    return 0
}

# Backup existing .env file
backup_env_file() {
    local backup_file=".env.backup.$(date +%Y%m%d_%H%M%S)"
    cp .env "$backup_file"
    log "INFO" "Backed up existing .env to $backup_file"
}

# Migrate legacy variable names
migrate_legacy_variables() {
    log "INFO" "Migrating legacy variable names..."
    
    local migrations=(
        # Database variables
        "GAZELLE_MYSQL_HOST:MYSQL_HOST"
        "GAZELLE_MYSQL_PORT:MYSQL_PORT"
        "GAZELLE_MYSQL_DB:MYSQL_DATABASE"
        "GAZELLE_MYSQL_RW_USER:MYSQL_USER"
        "GAZELLE_MYSQL_RW_PASS:MYSQL_PASSWORD"
        "GAZELLE_PG_HOST:POSTGRES_HOST"
        "GAZELLE_PG_PORT:POSTGRES_PORT"
        "GAZELLE_PG_DB:POSTGRES_DATABASE"
        "GAZELLE_PG_RW_USER:POSTGRES_USER"
        "GAZELLE_PG_RW_PASS:POSTGRES_PASSWORD"
        
        # Security variables
        "GAZELLE_ENCKEY:ENCRYPTION_KEY"
        "GAZELLE_AUTHKEY:AUTH_KEY"
        "GAZELLE_RSS_HASH:RSS_HASH"
        
        # Site variables
        "GAZELLE_SITE_BASE_NAME:SITE_NAME"
        "GAZELLE_SITE_HOST:SITE_HOST"
        "GAZELLE_SITE_URL:SITE_URL"
        
        # Feature flags
        "GAZELLE_OPEN_REGISTRATION:OPEN_REGISTRATION"
        "GAZELLE_DISABLE_IRC:DISABLE_IRC"
        "GAZELLE_DISABLE_TRACKER:DISABLE_TRACKER"
        
        # Debug settings
        "GAZELLE_DEBUG_MODE:DEBUG_MODE"
        "GAZELLE_DEBUG_EMAIL:DEBUG_EMAIL"
        "GAZELLE_DEBUG_WARNINGS:DEBUG_WARNINGS"
    )
    
    local migrated_count=0
    
    for migration in "${migrations[@]}"; do
        local old_var="${migration%:*}"
        local new_var="${migration#*:}"
        
        # Check if old variable exists in .env and new one doesn't
        if grep -q "^${old_var}=" .env && ! grep -q "^${new_var}=" .env; then
            local value
            value=$(grep "^${old_var}=" .env | cut -d'=' -f2-)
            
            # Add new variable
            echo "${new_var}=${value}" >> .env
            
            # Comment out old variable
            sed -i "s/^${old_var}=/#${old_var}=/" .env
            
            log "INFO" "Migrated $old_var to $new_var"
            ((migrated_count++))
        fi
    done
    
    if [[ $migrated_count -gt 0 ]]; then
        log "INFO" "Migrated $migrated_count variables"
    else
        log "INFO" "No legacy variables found to migrate"
    fi
}

# Add missing variables from template
add_missing_variables() {
    log "INFO" "Adding missing variables from template..."
    
    if [[ ! -f .env.example ]]; then
        log "WARN" ".env.example not found, skipping missing variable check"
        return
    fi
    
    local added_count=0
    
    # Read variables from .env.example that are not comments or empty lines
    while IFS= read -r line; do
        # Skip comments and empty lines
        if [[ "$line" =~ ^[[:space:]]*# ]] || [[ -z "$line" ]] || [[ "$line" =~ ^[[:space:]]*$ ]]; then
            continue
        fi
        
        # Extract variable name
        if [[ "$line" =~ ^([A-Z_]+)= ]]; then
            local var_name="${BASH_REMATCH[1]}"
            
            # Check if variable exists in .env
            if ! grep -q "^${var_name}=" .env; then
                echo "$line" >> .env
                log "INFO" "Added missing variable: $var_name"
                ((added_count++))
            fi
        fi
    done < .env.example
    
    if [[ $added_count -gt 0 ]]; then
        log "INFO" "Added $added_count missing variables"
    else
        log "INFO" "No missing variables found"
    fi
}

# Validate environment for production
validate_production_env() {
    log "INFO" "Validating production environment configuration..."
    
    local issues=()
    
    # Check if ENV is set to production
    local env_value
    env_value=$(grep "^ENV=" .env | cut -d'=' -f2 || echo "")
    
    if [[ "$env_value" != "production" ]]; then
        issues+=("ENV should be set to 'production' for production deployment")
    fi
    
    # Check critical security settings
    local security_vars=("ENCRYPTION_KEY" "AUTH_KEY" "RSS_HASH")
    for var in "${security_vars[@]}"; do
        local value
        value=$(grep "^${var}=" .env | cut -d'=' -f2 || echo "")
        
        if [[ -z "$value" ]]; then
            issues+=("$var is empty - generate with: openssl rand -hex 32")
        elif [[ ${#value} -lt 16 ]]; then
            issues+=("$var is too short (${#value} chars) - should be at least 16 characters")
        fi
    done
    
    # Check database passwords
    local db_vars=("MYSQL_PASSWORD" "POSTGRES_PASSWORD")
    for var in "${db_vars[@]}"; do
        local value
        value=$(grep "^${var}=" .env | cut -d'=' -f2 || echo "")
        
        if [[ "$value" == "password" ]] || [[ "$value" == "nyalapw" ]]; then
            issues+=("$var is using default password - change for production")
        fi
    done
    
    # Check debug settings
    local debug_value
    debug_value=$(grep "^DEBUG=" .env | cut -d'=' -f2 || echo "true")
    
    if [[ "$debug_value" == "true" ]]; then
        issues+=("DEBUG should be set to 'false' in production")
    fi
    
    # Check HTTPS settings
    local site_url
    site_url=$(grep "^SITE_URL=" .env | cut -d'=' -f2 || echo "")
    
    if [[ "$site_url" =~ ^http:// ]]; then
        issues+=("SITE_URL should use HTTPS in production")
    fi
    
    # Report issues
    if [[ ${#issues[@]} -gt 0 ]]; then
        log "WARN" "Found ${#issues[@]} production configuration issues:"
        for issue in "${issues[@]}"; do
            log "WARN" "  - $issue"
        done
        return 1
    else
        log "INFO" "Production environment validation passed"
        return 0
    fi
}

# Generate secure secrets
generate_secrets() {
    log "INFO" "Generating secure secrets..."
    
    local secrets=("ENCRYPTION_KEY" "AUTH_KEY" "HEALTH_CHECK_TOKEN" "BACKUP_ENCRYPTION_KEY")
    
    for secret in "${secrets[@]}"; do
        # Check if secret already exists and is not empty
        local current_value
        current_value=$(grep "^${secret}=" .env | cut -d'=' -f2 2>/dev/null || echo "")
        
        if [[ -z "$current_value" ]]; then
            local new_value
            if [[ "$secret" == "RSS_HASH" ]]; then
                new_value=$(openssl rand -hex 16)
            else
                new_value=$(openssl rand -hex 32)
            fi
            
            # Update or add the secret
            if grep -q "^${secret}=" .env; then
                sed -i "s/^${secret}=.*/${secret}=${new_value}/" .env
            else
                echo "${secret}=${new_value}" >> .env
            fi
            
            log "INFO" "Generated $secret"
        else
            log "INFO" "$secret already exists, skipping"
        fi
    done
    
    # Special handling for RSS_HASH
    local rss_hash
    rss_hash=$(grep "^RSS_HASH=" .env | cut -d'=' -f2 2>/dev/null || echo "")
    
    if [[ -z "$rss_hash" ]]; then
        local new_rss_hash
        new_rss_hash=$(openssl rand -hex 16)
        
        if grep -q "^RSS_HASH=" .env; then
            sed -i "s/^RSS_HASH=.*/RSS_HASH=${new_rss_hash}/" .env
        else
            echo "RSS_HASH=${new_rss_hash}" >> .env
        fi
        
        log "INFO" "Generated RSS_HASH"
    fi
}

# Main function
main() {
    log "INFO" "=== Environment Configuration Migration ==="
    
    # Change to project root
    cd "$(dirname "$0")/../../.."
    
    # Check and create .env file
    if ! check_env_file; then
        exit 1
    fi
    
    # Backup existing .env
    backup_env_file
    
    # Perform migrations
    migrate_legacy_variables
    add_missing_variables
    
    # Ask user if they want to generate secrets
    echo
    read -p "Generate secure secrets for production? (y/N): " -n 1 -r
    echo
    if [[ $REPLY =~ ^[Yy]$ ]]; then
        generate_secrets
    fi
    
    # Validate for production if ENV=production
    echo
    if grep -q "^ENV=production" .env; then
        log "INFO" "Production environment detected, running validation..."
        if ! validate_production_env; then
            log "WARN" "Please fix the issues above before deploying to production"
        fi
    else
        log "INFO" "Development environment detected, skipping production validation"
        log "INFO" "To validate for production, set ENV=production and run this script again"
    fi
    
    log "INFO" "=== Migration completed ==="
    log "INFO" "Please review your .env file and update any remaining values"
    log "INFO" "For production deployment, ensure all secrets are properly configured"
}

# Run main function
main "$@"