#!/bin/bash

# Security hardening script for production environment
# This script applies additional security measures for production deployment

set -euo pipefail

# Logging function
log() {
    echo "[$(date '+%Y-%m-%d %H:%M:%S')] [SECURITY] $*"
}

log "Starting security hardening for production environment..."

# Remove development tools and packages
harden_system() {
    log "Removing development tools and unnecessary packages..."
    
    # Remove development packages that shouldn't be in production
    apt-get remove -y --purge \
        build-essential \
        git \
        make \
        python3-pip \
        python3-setuptools \
        python3-wheel \
        shellcheck \
        software-properties-common \
        unzip \
        zlib1g-dev \
        php8.4-dev \
        curl \
        gnupg2 \
        2>/dev/null || true
    
    # Clean up package cache
    apt-get autoremove -y
    apt-get autoclean
    rm -rf /var/lib/apt/lists/*
    
    log "System hardening completed"
}

# Secure file permissions
secure_permissions() {
    log "Applying secure file permissions..."
    
    # Remove world-readable permissions from sensitive directories
    chmod -R o-rwx /var/www/lib
    chmod -R o-rwx /var/www/misc
    chmod -R o-rwx /var/www/bin
    
    # Secure configuration files
    find /var/www -name "*.conf" -exec chmod 600 {} \;
    find /var/www -name "*.ini" -exec chmod 600 {} \;
    find /var/www -name "config.php" -exec chmod 600 {} \;
    
    # Secure log directories
    chmod 750 /var/log/gazelle
    chmod 750 /var/log/php
    chmod 750 /var/log/nginx
    
    # Secure temporary directories
    chmod 700 /tmp/gazelle 2>/dev/null || true
    chmod 700 /tmp/php-sessions 2>/dev/null || true
    
    log "File permissions secured"
}

# Configure system security
configure_system_security() {
    log "Configuring system security settings..."
    
    # Disable unnecessary services
    systemctl disable --now ssh 2>/dev/null || true
    systemctl disable --now telnet 2>/dev/null || true
    systemctl disable --now ftp 2>/dev/null || true
    
    # Configure kernel parameters for security
    cat > /etc/sysctl.d/99-security.conf << 'EOF'
# Network security
net.ipv4.ip_forward = 0
net.ipv4.conf.all.send_redirects = 0
net.ipv4.conf.default.send_redirects = 0
net.ipv4.conf.all.accept_redirects = 0
net.ipv4.conf.default.accept_redirects = 0
net.ipv4.conf.all.accept_source_route = 0
net.ipv4.conf.default.accept_source_route = 0
net.ipv4.conf.all.log_martians = 1
net.ipv4.conf.default.log_martians = 1
net.ipv4.icmp_echo_ignore_broadcasts = 1
net.ipv4.icmp_ignore_bogus_error_responses = 1
net.ipv4.tcp_syncookies = 1

# Memory protection
kernel.dmesg_restrict = 1
kernel.kptr_restrict = 2
kernel.yama.ptrace_scope = 1

# File system security
fs.protected_hardlinks = 1
fs.protected_symlinks = 1
fs.suid_dumpable = 0
EOF
    
    # Apply sysctl settings
    sysctl -p /etc/sysctl.d/99-security.conf 2>/dev/null || true
    
    log "System security configured"
}

# Secure PHP configuration
secure_php() {
    log "Applying PHP security hardening..."
    
    # Additional PHP security settings
    cat >> /etc/php/8.4/fpm/conf.d/99-security.ini << 'EOF'
; Additional security settings for production
allow_url_fopen = Off
allow_url_include = Off
expose_php = Off
display_errors = Off
display_startup_errors = Off
log_errors = On
html_errors = Off
session.cookie_httponly = 1
session.cookie_secure = 1
session.use_strict_mode = 1
session.cookie_samesite = "Strict"
session.use_only_cookies = 1
session.use_trans_sid = 0

; Disable dangerous functions
disable_functions = exec,passthru,shell_exec,system,proc_open,popen,curl_exec,curl_multi_exec,parse_ini_file,show_source,file_get_contents,file_put_contents,fwrite,fputs,fopen,fclose,readfile,highlight_file,phpinfo,pcntl_alarm,pcntl_fork,pcntl_waitpid,pcntl_wait,pcntl_wifexited,pcntl_wifstopped,pcntl_wifsignaled,pcntl_wifcontinued,pcntl_wexitstatus,pcntl_wtermsig,pcntl_wstopsig,pcntl_signal,pcntl_signal_dispatch,pcntl_get_last_error,pcntl_strerror,pcntl_sigprocmask,pcntl_sigwaitinfo,pcntl_sigtimedwait,pcntl_exec,pcntl_getpriority,pcntl_setpriority

; File upload restrictions
file_uploads = On
upload_max_filesize = 32M
max_file_uploads = 20
upload_tmp_dir = /tmp

; Memory and execution limits
memory_limit = 256M
max_execution_time = 30
max_input_time = 60
post_max_size = 32M

; Hide PHP version
expose_php = Off
EOF
    
    log "PHP security hardening completed"
}

# Configure log rotation
setup_log_rotation() {
    log "Setting up log rotation..."
    
    cat > /etc/logrotate.d/gazelle << 'EOF'
/var/log/gazelle/*.log {
    daily
    missingok
    rotate 30
    compress
    delaycompress
    notifempty
    create 644 gazelle gazelle
    postrotate
        systemctl reload nginx 2>/dev/null || true
        systemctl reload php8.4-fpm 2>/dev/null || true
    endscript
}

/var/log/php/*.log {
    daily
    missingok
    rotate 30
    compress
    delaycompress
    notifempty
    create 644 gazelle gazelle
    postrotate
        systemctl reload php8.4-fpm 2>/dev/null || true
    endscript
}

/var/log/nginx/*.log {
    daily
    missingok
    rotate 30
    compress
    delaycompress
    notifempty
    create 644 www-data www-data
    postrotate
        systemctl reload nginx 2>/dev/null || true
    endscript
}
EOF
    
    log "Log rotation configured"
}

# Remove sensitive information
cleanup_sensitive_data() {
    log "Cleaning up sensitive development data..."
    
    # Remove development configuration files
    rm -f /var/www/.env.example
    rm -f /var/www/misc/example.*.config.php
    
    # Remove development scripts
    rm -f /var/www/debug.sh
    rm -f /var/www/dev.sh
    rm -f /var/www/dev.bat
    
    # Remove test files
    rm -rf /var/www/tests 2>/dev/null || true
    rm -f /var/www/test-*.* 2>/dev/null || true
    
    # Remove documentation that might contain sensitive info
    rm -f /var/www/docs/DEV.md 2>/dev/null || true
    rm -f /var/www/DOCKER.md 2>/dev/null || true
    
    # Clear bash history
    history -c 2>/dev/null || true
    rm -f /root/.bash_history 2>/dev/null || true
    rm -f /home/*/.bash_history 2>/dev/null || true
    
    log "Sensitive data cleanup completed"
}

# Create security monitoring script
create_security_monitor() {
    log "Creating security monitoring script..."
    
    cat > /usr/local/bin/security-monitor.sh << 'EOF'
#!/bin/bash

# Security monitoring script
# Checks for common security issues and logs them

LOG_FILE="/var/log/gazelle/security.log"

log_security() {
    echo "[$(date '+%Y-%m-%d %H:%M:%S')] [SECURITY] $*" >> "$LOG_FILE"
}

# Check for failed login attempts
check_failed_logins() {
    local failed_count
    failed_count=$(grep -c "authentication failure" /var/log/auth.log 2>/dev/null || echo "0")
    
    if [[ $failed_count -gt 10 ]]; then
        log_security "WARNING: $failed_count failed login attempts detected"
    fi
}

# Check for suspicious file modifications
check_file_integrity() {
    local config_files=(
        "/var/www/lib/config.php"
        "/etc/nginx/nginx.conf"
        "/etc/php/8.4/fpm/php.ini"
    )
    
    for file in "${config_files[@]}"; do
        if [[ -f "$file" ]]; then
            local current_hash
            current_hash=$(sha256sum "$file" | cut -d' ' -f1)
            local stored_hash_file="/var/lib/gazelle/hashes/$(basename "$file").hash"
            
            if [[ -f "$stored_hash_file" ]]; then
                local stored_hash
                stored_hash=$(cat "$stored_hash_file")
                
                if [[ "$current_hash" != "$stored_hash" ]]; then
                    log_security "WARNING: Configuration file $file has been modified"
                fi
            else
                # Store initial hash
                mkdir -p /var/lib/gazelle/hashes
                echo "$current_hash" > "$stored_hash_file"
            fi
        fi
    done
}

# Check for unusual network connections
check_network_connections() {
    local suspicious_connections
    suspicious_connections=$(netstat -tn 2>/dev/null | grep -E ":(22|23|21|25|110|143|993|995)" | wc -l)
    
    if [[ $suspicious_connections -gt 0 ]]; then
        log_security "INFO: $suspicious_connections connections to common service ports detected"
    fi
}

# Run all checks
check_failed_logins
check_file_integrity
check_network_connections

log_security "Security monitoring check completed"
EOF
    
    chmod +x /usr/local/bin/security-monitor.sh
    
    # Add to crontab for regular execution
    echo "*/15 * * * * /usr/local/bin/security-monitor.sh" >> /etc/crontab
    
    log "Security monitoring script created"
}

# Main execution
main() {
    log "=== Starting Production Security Hardening ==="
    
    # Only run in production environment
    if [[ "${ENV:-}" != "production" ]]; then
        log "WARNING: Security hardening should only be run in production environment"
        log "Current environment: ${ENV:-unknown}"
        exit 1
    fi
    
    # Run hardening steps
    secure_permissions
    configure_system_security
    secure_php
    setup_log_rotation
    cleanup_sensitive_data
    create_security_monitor
    
    # Note: harden_system is commented out as it removes tools that might be needed
    # Uncomment if you want to remove development tools in production
    # harden_system
    
    log "=== Production Security Hardening Completed ==="
    log "System is now hardened for production deployment"
}

# Run main function
main "$@"