# Configuration Guide

This guide covers all configuration options for Gazela, including environment variables, Docker settings, and application-specific configurations.

## Table of Contents

- [Environment Variables](#environment-variables)
- [Docker Configuration](#docker-configuration)
- [Application Configuration](#application-configuration)
- [Security Configuration](#security-configuration)
- [Performance Tuning](#performance-tuning)
- [Environment-Specific Settings](#environment-specific-settings)

## Environment Variables

All configuration is managed through environment variables defined in the `.env` file. Copy `.env.example` to `.env` and customize for your environment.

### Core Settings

```bash
# Environment type - affects behavior and optimizations
ENV=development                    # development, testing, staging, production

# Docker project naming
COMPOSE_PROJECT_NAME=gazela       # Used for container and network naming

# Debug and development features
DEBUG=true                        # Enable debug mode (false for production)
XDEBUG_MODE=debug                # Xdebug mode: off, debug, coverage, profile
HOT_RELOAD=true                  # Enable hot reload (false for production)
```

### Site Configuration

```bash
# Basic site information
SITE_NAME=Gazela                 # Your site name (displayed in UI)
SITE_HOST=localhost              # Domain name (without protocol)
SITE_URL=http://localhost:7001   # Full URL with protocol and port
SITE_EMAIL=admin@localhost       # Admin contact email

# For production example:
# SITE_NAME=My Private Tracker
# SITE_HOST=tracker.example.com
# SITE_URL=https://tracker.example.com
# SITE_EMAIL=admin@tracker.example.com
```

### Database Configuration

#### MySQL (Primary Database)
```bash
MYSQL_HOST=mysql                 # Service name or hostname
MYSQL_PORT=3306                  # Database port
MYSQL_DATABASE=gazelle           # Database name
MYSQL_USER=gazelle               # Application user
MYSQL_PASSWORD=password          # Application password (change for production!)
MYSQL_ROOT_PASSWORD=sc5tlc9JSCC6 # Root password (change for production!)

# Read-only user (for performance)
GAZELLE_MYSQL_RO_USER=gazro      # Read-only username
GAZELLE_MYSQL_RO_PASS=passro     # Read-only password
```

#### PostgreSQL (Secondary Database)
```bash
POSTGRES_HOST=pg                 # Service name or hostname
POSTGRES_PORT=5432               # Database port
POSTGRES_DATABASE=gz             # Database name
POSTGRES_USER=nyala              # Application user
POSTGRES_PASSWORD=nyalapw        # Application password (change for production!)

# Read-only user
POSTGRES_RO_USER=nyro            # Read-only username
POSTGRES_RO_PASS=nyropw          # Read-only password
```

### Security Configuration

**⚠️ CRITICAL: Change all security keys for production!**

```bash
# Generate with: openssl rand -hex 32
ENCRYPTION_KEY=                  # Main encryption key (32 hex chars)
AUTH_KEY=                        # Authentication key (32 hex chars)
RSS_HASH=                        # RSS feed hash (16 hex chars)

# Additional security salts
GAZELLE_SEEDBOX_SALT=           # Seedbox validation salt
GAZELLE_AVATAR_SALT=            # Avatar hash salt
GAZELLE_FILE_SALT=              # File hash salt
GAZELLE_FOLDER_CLASH_SALT=      # Folder name collision salt
GAZELLE_TOP10_SALT=             # Top10 cache salt
GAZELLE_USER_AUTH_SALT=         # User authentication salt
GAZELLE_USER_HASH_SALT=         # User hash salt
GAZELLE_USER_EDIT_SALT=         # User edit validation salt
```

#### Security Generation Script
```bash
#!/bin/bash
# Generate secure keys for production
echo "ENCRYPTION_KEY=$(openssl rand -hex 32)"
echo "AUTH_KEY=$(openssl rand -hex 32)"
echo "RSS_HASH=$(openssl rand -hex 16)"
echo "GAZELLE_SEEDBOX_SALT=$(openssl rand -hex 32)"
echo "GAZELLE_AVATAR_SALT=$(openssl rand -hex 32)"
echo "GAZELLE_FILE_SALT=$(openssl rand -hex 32)"
echo "GAZELLE_FOLDER_CLASH_SALT=$(openssl rand -hex 32)"
echo "GAZELLE_TOP10_SALT=$(openssl rand -hex 32)"
echo "GAZELLE_USER_AUTH_SALT=$(openssl rand -hex 32)"
echo "GAZELLE_USER_HASH_SALT=$(openssl rand -hex 32)"
echo "GAZELLE_USER_EDIT_SALT=$(openssl rand -hex 32)"
```

### Cache Configuration

```bash
# Memcached settings
MEMCACHED_HOST=memcached         # Service name or hostname
MEMCACHED_PORT=11211             # Memcached port

# Cache configuration for Gazelle
GAZELLE_MEMCACHE_HOST_LIST='[{"host": "memcached", "port": 11211, "buckets": 1}]'
GAZELLE_CACHE_ID=ops             # Cache namespace identifier
```

### Tracker Configuration

```bash
# Ocelot BitTorrent tracker
TRACKER_HOST=ocelot              # Service name or hostname
TRACKER_PORT=34000               # Tracker port
TRACKER_SECRET=                  # Tracker secret key (generate random)
TRACKER_REPORTKEY=               # Report key (generate random)

# Legacy variable names (for compatibility)
GAZELLE_TRACKER_HOST=ocelot
GAZELLE_TRACKER_PORT=34000
GAZELLE_TRACKER_NAME=127.0.0.1:34000
```

### Search Configuration

```bash
# Sphinx search engine
SPHINX_HOST=sphinxsearch         # Service name or hostname
SPHINX_PORT=9312                 # Sphinx daemon port
SPHINXQL_HOST=sphinxsearch       # SphinxQL service name
SPHINXQL_PORT=9306               # SphinxQL port
```

### Storage Configuration

```bash
# File storage paths (inside containers)
TMPDIR=/tmp                                          # Temporary files
STORAGE_PATH_GENERAL=/var/lib/gazelle/general       # General uploads
STORAGE_PATH_RIPLOG=/var/lib/gazelle/riplog         # Rip logs
STORAGE_PATH_RIPLOGHTML=/var/lib/gazelle/riploghtml # HTML rip logs
STORAGE_PATH_TORRENT=/var/lib/gazelle/torrent       # Torrent files
SERVER_ROOT=/var/www                                # Web root

# Static assets
STATIC_SERVER=/static            # Static file URL prefix
```

### Feature Flags

```bash
# Site features
OPEN_REGISTRATION=true           # Allow new user registration
DISABLE_IRC=true                 # Disable IRC integration
DISABLE_TRACKER=false            # Disable tracker functionality
ENABLE_REQUESTS=true             # Enable request system
ENABLE_FORUMS=true               # Enable forum system

# User settings
USER_LIMIT=5000                  # Maximum users
STARTING_INVITES=0               # Invites for new users
DONOR_INVITES=2                  # Additional invites for donors
```

### Email Configuration

```bash
# Email settings
MAIL_HOST=localhost              # Mail server hostname
SMTP_HOST=                       # SMTP server (if different)
SMTP_PORT=587                    # SMTP port
SMTP_USER=                       # SMTP username
SMTP_PASSWORD=                   # SMTP password
SMTP_ENCRYPTION=tls              # Encryption: tls, ssl, or none
```

### Performance Settings

```bash
# Application performance
SCHEDULER_DELAY=450              # Task scheduler delay (ms)
MYSQL_SLOW_QUERY_TIMEOUT=1200    # Slow query threshold (seconds)

# PHP OPcache (production)
PHP_OPCACHE_ENABLE=1             # Enable OPcache
PHP_OPCACHE_MEMORY_CONSUMPTION=256 # Memory limit (MB)
PHP_OPCACHE_MAX_ACCELERATED_FILES=20000 # Max cached files
PHP_OPCACHE_VALIDATE_TIMESTAMPS=0 # Disable timestamp validation (production)
```

### Security Settings

```bash
# Access control
BLOCK_TOR=true                   # Block Tor exit nodes
BLOCK_OPERA_MINI=true            # Block Opera Mini browsers

# Session configuration
SESSION_LIFETIME=86400           # Session lifetime (seconds)
SESSION_COOKIE_SECURE=0          # Secure cookies (1 for HTTPS)
SESSION_COOKIE_HTTPONLY=1        # HTTP-only cookies
SESSION_COOKIE_SAMESITE=Strict   # SameSite policy

# Rate limiting
RATE_LIMIT_GENERAL=60            # General rate limit (requests/minute)
RATE_LIMIT_API=30                # API rate limit (requests/minute)
RATE_LIMIT_LOGIN=5               # Login rate limit (attempts/minute)
```

### SSL/TLS Configuration

```bash
# SSL certificates (production)
SSL_CERT_PATH=/etc/nginx/ssl/cert.pem # Certificate file path
SSL_KEY_PATH=/etc/nginx/ssl/key.pem   # Private key file path
```

### Logging Configuration

```bash
# Logging settings
LOG_LEVEL=info                   # Log level: debug, info, warning, error
SYSLOG_HOST=                     # Syslog server (optional)
SYSLOG_PORT=514                  # Syslog port
```

### Debug Settings (Development Only)

```bash
# Debug features (disable in production)
DEBUG_MODE=true                  # Enable debug mode
DEBUG_EMAIL=true                 # Debug email sending
DEBUG_WARNINGS=true              # Show PHP warnings
DEBUG_UPLOAD_NOTIFICATION=false  # Debug upload notifications
```

## Docker Configuration

### Compose Files

Different environments use different compose file combinations:

- **Development**: `docker-compose.yml` + `docker-compose.override.yml`
- **Testing**: `docker-compose.yml` + `docker-compose.test.yml`
- **Production**: `docker-compose.yml` + `docker-compose.prod.yml`

### Container Naming

Containers are named using the pattern: `${COMPOSE_PROJECT_NAME}-${SERVICE}-${ENV}`

Examples:
- `gazela-web-dev` (development)
- `gazela-mysql-prod` (production)
- `gazela-test-runner` (testing)

### Resource Limits

Each environment has different resource configurations:

#### Development
```yaml
resources:
  limits:
    memory: 2G
    cpus: '2.0'
  reservations:
    memory: 512M
    cpus: '0.5'
```

#### Production
```yaml
resources:
  limits:
    memory: 4G
    cpus: '4.0'
  reservations:
    memory: 2G
    cpus: '2.0'
```

## Application Configuration

### Dynamic Configuration

The application uses a dynamic configuration system that generates config files from environment variables and templates.

#### Configuration Templates

Templates are located in `misc/config-templates/`:
- `config.template.php` - Main application config
- `nginx.template.conf` - Nginx configuration
- `php.template.ini` - PHP configuration

#### Configuration Generation

The `ConfigGenerator` class processes templates and generates final configuration files during container startup.

### Site Naming

The system automatically generates site names based on environment:
- Development: `${SITE_NAME}-development`
- Testing: `${SITE_NAME}-testing`
- Production: `${SITE_NAME}`

## Security Configuration

### Production Security Checklist

- [ ] Change all default passwords
- [ ] Generate strong encryption keys (32+ characters)
- [ ] Enable HTTPS with valid certificates
- [ ] Set `SESSION_COOKIE_SECURE=1`
- [ ] Set `DEBUG=false`
- [ ] Set `XDEBUG_MODE=off`
- [ ] Configure firewall rules
- [ ] Set up regular security updates
- [ ] Enable access logging
- [ ] Configure rate limiting
- [ ] Set up intrusion detection

### Secret Management

For production, consider using external secret management:

```bash
# Docker Secrets
docker secret create mysql_password /path/to/mysql_password.txt

# Kubernetes Secrets
kubectl create secret generic gazela-secrets \
  --from-literal=mysql-password=your-password \
  --from-literal=encryption-key=your-key
```

## Performance Tuning

### Database Optimization

#### MySQL Settings
```bash
# In production, tune these based on your hardware
MYSQL_INNODB_BUFFER_POOL_SIZE=2G
MYSQL_INNODB_LOG_FILE_SIZE=256M
MYSQL_MAX_CONNECTIONS=200
MYSQL_QUERY_CACHE_SIZE=128M
```

#### PostgreSQL Settings
```bash
POSTGRES_SHARED_BUFFERS=256MB
POSTGRES_EFFECTIVE_CACHE_SIZE=1GB
POSTGRES_WORK_MEM=4MB
POSTGRES_MAINTENANCE_WORK_MEM=64MB
```

### PHP Optimization

```bash
# Production PHP settings
PHP_MEMORY_LIMIT=512M
PHP_MAX_EXECUTION_TIME=300
PHP_MAX_INPUT_VARS=3000
PHP_POST_MAX_SIZE=100M
PHP_UPLOAD_MAX_FILESIZE=100M

# OPcache optimization
PHP_OPCACHE_ENABLE=1
PHP_OPCACHE_MEMORY_CONSUMPTION=512
PHP_OPCACHE_MAX_ACCELERATED_FILES=50000
PHP_OPCACHE_VALIDATE_TIMESTAMPS=0
PHP_OPCACHE_REVALIDATE_FREQ=0
```

### Nginx Optimization

```bash
# Worker processes (usually = CPU cores)
NGINX_WORKER_PROCESSES=auto
NGINX_WORKER_CONNECTIONS=1024

# Caching
NGINX_PROXY_CACHE_VALID=1h
NGINX_EXPIRES_STATIC=30d
```

## Environment-Specific Settings

### Development Environment

```bash
ENV=development
DEBUG=true
XDEBUG_MODE=debug
HOT_RELOAD=true
SESSION_COOKIE_SECURE=0
PHP_OPCACHE_VALIDATE_TIMESTAMPS=1
LOG_LEVEL=debug
```

### Testing Environment

```bash
ENV=testing
DEBUG=false
XDEBUG_MODE=coverage
HOT_RELOAD=false
SESSION_COOKIE_SECURE=0
PHP_OPCACHE_VALIDATE_TIMESTAMPS=1
LOG_LEVEL=warning
```

### Production Environment

```bash
ENV=production
DEBUG=false
XDEBUG_MODE=off
HOT_RELOAD=false
SESSION_COOKIE_SECURE=1
PHP_OPCACHE_VALIDATE_TIMESTAMPS=0
LOG_LEVEL=error
```

## Configuration Validation

The system includes configuration validation that checks:

- Required environment variables are set
- Database connections are valid
- File paths are accessible
- Security keys are properly formatted
- Service dependencies are available

### Health Check Endpoint

Visit `/health` to see configuration status:

```json
{
  "status": "healthy",
  "config": {
    "environment": "development",
    "debug_mode": true,
    "database": "connected",
    "cache": "connected",
    "tracker": "connected"
  }
}
```

## Troubleshooting Configuration

### Common Issues

1. **Services won't start**: Check environment variable syntax
2. **Database connection failed**: Verify credentials and network
3. **Cache not working**: Check Memcached connection
4. **Tracker offline**: Verify Ocelot configuration
5. **Assets not loading**: Check static file configuration

### Configuration Debugging

```bash
# Check current configuration
docker compose exec web php -r "print_r(\$_ENV);"

# Validate configuration
docker compose exec web php /var/www/bin/validate-config.php

# Test database connections
docker compose exec web php /var/www/bin/test-connections.php
```

### Log Locations

- Application logs: `/var/log/gazelle/app.log`
- Nginx logs: `/var/log/nginx/`
- PHP logs: `/var/log/php/`
- MySQL logs: `/var/log/mysql/`

---

For more help, see the [Troubleshooting Guide](TROUBLESHOOTING.md) or check the logs with `./dev.sh logs`.