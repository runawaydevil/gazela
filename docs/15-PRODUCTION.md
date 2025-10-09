# Production Deployment Guide

This guide covers deploying Gazela in a production environment with security, performance, and reliability best practices.

## Table of Contents

- [Pre-Deployment Checklist](#pre-deployment-checklist)
- [Server Requirements](#server-requirements)
- [Security Configuration](#security-configuration)
- [Production Setup](#production-setup)
- [SSL/TLS Configuration](#ssltls-configuration)
- [Performance Optimization](#performance-optimization)
- [Monitoring and Logging](#monitoring-and-logging)
- [Backup Strategy](#backup-strategy)
- [Maintenance](#maintenance)

## Pre-Deployment Checklist

### Infrastructure Requirements

- [ ] Server with adequate resources (see [Server Requirements](#server-requirements))
- [ ] Domain name configured with DNS
- [ ] SSL certificate obtained (Let's Encrypt or commercial)
- [ ] Firewall configured
- [ ] Backup storage configured
- [ ] Monitoring system ready

### Security Requirements

- [ ] All default passwords changed
- [ ] Strong encryption keys generated
- [ ] Security headers configured
- [ ] Rate limiting enabled
- [ ] Access logging configured
- [ ] Intrusion detection system (optional)

### Application Requirements

- [ ] Production environment variables configured
- [ ] Database migration strategy planned
- [ ] Asset compilation tested
- [ ] Email configuration tested
- [ ] Tracker configuration verified

## Server Requirements

### Minimum Production Requirements

```
CPU: 4 cores (8+ recommended)
RAM: 8GB (16GB+ recommended)
Storage: 100GB SSD (500GB+ recommended)
Network: 100Mbps (1Gbps+ recommended)
OS: Ubuntu 20.04+ LTS, CentOS 8+, or Debian 11+
```

### Recommended Production Setup

```
CPU: 8+ cores
RAM: 32GB+
Storage: 1TB+ NVMe SSD
Network: 1Gbps+ with unlimited bandwidth
OS: Ubuntu 22.04 LTS
```

### Storage Planning

```
Application: 10GB
Database: 50GB+ (grows with content)
Torrents: 100GB+ (depends on tracker size)
Logs: 10GB+ (with rotation)
Backups: 2x total data size
```

## Security Configuration

### 1. Generate Production Secrets

```bash
#!/bin/bash
# generate-production-secrets.sh

echo "# Production secrets - keep secure!"
echo "ENCRYPTION_KEY=$(openssl rand -hex 32)"
echo "AUTH_KEY=$(openssl rand -hex 32)"
echo "RSS_HASH=$(openssl rand -hex 16)"
echo "TRACKER_SECRET=$(openssl rand -hex 32)"
echo "TRACKER_REPORTKEY=$(openssl rand -hex 16)"
echo "HEALTH_CHECK_TOKEN=$(openssl rand -hex 16)"
echo ""
echo "# Additional salts"
echo "GAZELLE_SEEDBOX_SALT=$(openssl rand -hex 32)"
echo "GAZELLE_AVATAR_SALT=$(openssl rand -hex 32)"
echo "GAZELLE_FILE_SALT=$(openssl rand -hex 32)"
echo "GAZELLE_FOLDER_CLASH_SALT=$(openssl rand -hex 32)"
echo "GAZELLE_TOP10_SALT=$(openssl rand -hex 32)"
echo "GAZELLE_USER_AUTH_SALT=$(openssl rand -hex 32)"
echo "GAZELLE_USER_HASH_SALT=$(openssl rand -hex 32)"
echo "GAZELLE_USER_EDIT_SALT=$(openssl rand -hex 32)"
```

### 2. Database Security

```bash
# Generate strong database passwords
MYSQL_ROOT_PASSWORD=$(openssl rand -base64 32)
MYSQL_PASSWORD=$(openssl rand -base64 32)
POSTGRES_PASSWORD=$(openssl rand -base64 32)

# Create production .env
cat > .env << EOF
# Database passwords
MYSQL_ROOT_PASSWORD=${MYSQL_ROOT_PASSWORD}
MYSQL_PASSWORD=${MYSQL_PASSWORD}
POSTGRES_PASSWORD=${POSTGRES_PASSWORD}
EOF
```

### 3. Firewall Configuration

```bash
# Ubuntu/Debian with ufw
sudo ufw default deny incoming
sudo ufw default allow outgoing
sudo ufw allow ssh
sudo ufw allow 80/tcp
sudo ufw allow 443/tcp
sudo ufw allow 34000/tcp  # Ocelot tracker
sudo ufw enable

# CentOS/RHEL with firewalld
sudo firewall-cmd --permanent --add-service=ssh
sudo firewall-cmd --permanent --add-service=http
sudo firewall-cmd --permanent --add-service=https
sudo firewall-cmd --permanent --add-port=34000/tcp
sudo firewall-cmd --reload
```

### 4. System Hardening

```bash
# Disable root login
sudo sed -i 's/PermitRootLogin yes/PermitRootLogin no/' /etc/ssh/sshd_config

# Configure automatic security updates
sudo apt update && sudo apt install -y unattended-upgrades
sudo dpkg-reconfigure -plow unattended-upgrades

# Install fail2ban
sudo apt install -y fail2ban
sudo systemctl enable fail2ban
sudo systemctl start fail2ban
```

## Production Setup

### 1. Server Preparation

```bash
# Update system
sudo apt update && sudo apt upgrade -y

# Install Docker
curl -fsSL https://get.docker.com -o get-docker.sh
sudo sh get-docker.sh
sudo usermod -aG docker $USER

# Install Docker Compose
sudo curl -L "https://github.com/docker/compose/releases/latest/download/docker-compose-$(uname -s)-$(uname -m)" -o /usr/local/bin/docker-compose
sudo chmod +x /usr/local/bin/docker-compose

# Logout and login to apply group changes
```

### 2. Application Deployment

```bash
# Clone repository
git clone https://github.com/runawaydevil/gazela.git
cd gazela

# Create production environment file
cp .env.example .env

# Edit .env with production values
nano .env
```

### 3. Production Environment Configuration

```bash
# .env for production
ENV=production
DEBUG=false
XDEBUG_MODE=off
HOT_RELOAD=false

# Site configuration
SITE_NAME=Your Tracker Name
SITE_HOST=your-domain.com
SITE_URL=https://your-domain.com
SITE_EMAIL=admin@your-domain.com

# Security
SESSION_COOKIE_SECURE=1
SESSION_COOKIE_HTTPONLY=1
SESSION_COOKIE_SAMESITE=Strict

# Performance
PHP_OPCACHE_ENABLE=1
PHP_OPCACHE_VALIDATE_TIMESTAMPS=0
PHP_OPCACHE_MEMORY_CONSUMPTION=512
PHP_OPCACHE_MAX_ACCELERATED_FILES=50000

# Logging
LOG_LEVEL=error
SYSLOG_HOST=localhost
SYSLOG_PORT=514

# Add your generated secrets here
ENCRYPTION_KEY=your_generated_key
AUTH_KEY=your_generated_key
# ... etc
```

### 4. Deploy Application

```bash
# Deploy production environment
./setup.sh --env=production

# Verify deployment
docker compose -p gazela-production ps
curl -I https://your-domain.com/health
```

## SSL/TLS Configuration

### 1. Let's Encrypt (Recommended)

```bash
# Install certbot
sudo apt install -y certbot

# Stop web service temporarily
docker compose -p gazela-production stop web

# Obtain certificate
sudo certbot certonly --standalone -d your-domain.com

# Certificate files will be in:
# /etc/letsencrypt/live/your-domain.com/fullchain.pem
# /etc/letsencrypt/live/your-domain.com/privkey.pem
```

### 2. Configure SSL in Environment

```bash
# Add to .env
SSL_CERT_PATH=/etc/letsencrypt/live/your-domain.com/fullchain.pem
SSL_KEY_PATH=/etc/letsencrypt/live/your-domain.com/privkey.pem

# Restart services
docker compose -p gazela-production restart
```

### 3. Auto-renewal Setup

```bash
# Create renewal script
cat > /usr/local/bin/renew-ssl.sh << 'EOF'
#!/bin/bash
certbot renew --quiet
if [ $? -eq 0 ]; then
    docker compose -p gazela-production restart web
fi
EOF

chmod +x /usr/local/bin/renew-ssl.sh

# Add to crontab
echo "0 3 * * * /usr/local/bin/renew-ssl.sh" | sudo crontab -
```

### 4. SSL Security Headers

The application automatically configures security headers in production:

```nginx
# Automatically configured in production
add_header Strict-Transport-Security "max-age=31536000; includeSubDomains" always;
add_header X-Content-Type-Options nosniff always;
add_header X-Frame-Options DENY always;
add_header X-XSS-Protection "1; mode=block" always;
add_header Referrer-Policy "strict-origin-when-cross-origin" always;
```

## Performance Optimization

### 1. Database Optimization

```bash
# MySQL production configuration
# Add to docker-compose.prod.yml
mysql:
  environment:
    - MYSQL_INNODB_BUFFER_POOL_SIZE=4G
    - MYSQL_INNODB_LOG_FILE_SIZE=512M
    - MYSQL_MAX_CONNECTIONS=500
    - MYSQL_QUERY_CACHE_SIZE=256M
    - MYSQL_SLOW_QUERY_LOG=1
    - MYSQL_LONG_QUERY_TIME=2
```

### 2. PHP Optimization

```bash
# Production PHP settings in .env
PHP_MEMORY_LIMIT=1G
PHP_MAX_EXECUTION_TIME=300
PHP_MAX_INPUT_VARS=5000
PHP_POST_MAX_SIZE=500M
PHP_UPLOAD_MAX_FILESIZE=500M

# OPcache optimization
PHP_OPCACHE_ENABLE=1
PHP_OPCACHE_MEMORY_CONSUMPTION=1024
PHP_OPCACHE_MAX_ACCELERATED_FILES=100000
PHP_OPCACHE_VALIDATE_TIMESTAMPS=0
PHP_OPCACHE_REVALIDATE_FREQ=0
PHP_OPCACHE_SAVE_COMMENTS=0
```

### 3. Nginx Optimization

```bash
# Nginx worker configuration
NGINX_WORKER_PROCESSES=auto
NGINX_WORKER_CONNECTIONS=2048
NGINX_KEEPALIVE_TIMEOUT=65
NGINX_CLIENT_MAX_BODY_SIZE=500M

# Caching configuration
NGINX_PROXY_CACHE_VALID=24h
NGINX_EXPIRES_STATIC=365d
NGINX_GZIP_COMPRESSION=6
```

### 4. Resource Limits

```yaml
# docker-compose.prod.yml
services:
  web:
    deploy:
      resources:
        limits:
          memory: 8G
          cpus: '4.0'
        reservations:
          memory: 4G
          cpus: '2.0'
      replicas: 2
  
  mysql:
    deploy:
      resources:
        limits:
          memory: 8G
          cpus: '4.0'
        reservations:
          memory: 4G
          cpus: '2.0'
```

## Monitoring and Logging

### 1. Health Monitoring

```bash
# Create health check script
cat > /usr/local/bin/health-check.sh << 'EOF'
#!/bin/bash
HEALTH_URL="https://your-domain.com/health"
HEALTH_TOKEN="your_health_check_token"

response=$(curl -s -H "Authorization: Bearer $HEALTH_TOKEN" "$HEALTH_URL")
status=$(echo "$response" | jq -r '.status')

if [ "$status" != "healthy" ]; then
    echo "Health check failed: $response" | logger -t gazela-health
    # Send alert (email, Slack, etc.)
fi
EOF

chmod +x /usr/local/bin/health-check.sh

# Add to crontab (check every 5 minutes)
echo "*/5 * * * * /usr/local/bin/health-check.sh" | crontab -
```

### 2. Log Management

```bash
# Configure log rotation
cat > /etc/logrotate.d/gazela << 'EOF'
/var/lib/docker/volumes/gazela-production_logs/_data/*.log {
    daily
    rotate 30
    compress
    delaycompress
    missingok
    notifempty
    create 644 root root
    postrotate
        docker compose -p gazela-production restart web
    endscript
}
EOF
```

### 3. System Monitoring

```bash
# Install monitoring tools
sudo apt install -y htop iotop nethogs

# Monitor Docker containers
docker stats --format "table {{.Container}}\t{{.CPUPerc}}\t{{.MemUsage}}\t{{.NetIO}}\t{{.BlockIO}}"

# Monitor disk usage
df -h
du -sh /var/lib/docker/volumes/gazela-production_*
```

### 4. Application Metrics

```bash
# Enable application metrics
echo "ENABLE_METRICS=true" >> .env

# Metrics available at:
# https://your-domain.com/metrics (requires authentication)
```

## Backup Strategy

### 1. Database Backups

```bash
# Create backup script
cat > /usr/local/bin/backup-gazela.sh << 'EOF'
#!/bin/bash
BACKUP_DIR="/var/backups/gazela"
DATE=$(date +%Y%m%d_%H%M%S)
PROJECT_NAME="gazela-production"

mkdir -p "$BACKUP_DIR"

# MySQL backup
docker compose -p "$PROJECT_NAME" exec -T mysql mysqldump -u root -p"$MYSQL_ROOT_PASSWORD" --all-databases --single-transaction --routines --triggers > "$BACKUP_DIR/mysql_$DATE.sql"

# PostgreSQL backup
docker compose -p "$PROJECT_NAME" exec -T pg pg_dumpall -U postgres > "$BACKUP_DIR/postgres_$DATE.sql"

# Compress backups
gzip "$BACKUP_DIR/mysql_$DATE.sql"
gzip "$BACKUP_DIR/postgres_$DATE.sql"

# Remove backups older than 30 days
find "$BACKUP_DIR" -name "*.sql.gz" -mtime +30 -delete

echo "Backup completed: $DATE" | logger -t gazela-backup
EOF

chmod +x /usr/local/bin/backup-gazela.sh

# Schedule daily backups at 2 AM
echo "0 2 * * * /usr/local/bin/backup-gazela.sh" | crontab -
```

### 2. File Backups

```bash
# Backup application files and volumes
cat > /usr/local/bin/backup-files.sh << 'EOF'
#!/bin/bash
BACKUP_DIR="/var/backups/gazela"
DATE=$(date +%Y%m%d_%H%M%S)

# Backup Docker volumes
docker run --rm -v gazela-production_torrent-data:/data -v "$BACKUP_DIR":/backup alpine tar czf "/backup/torrents_$DATE.tar.gz" -C /data .
docker run --rm -v gazela-production_upload-data:/data -v "$BACKUP_DIR":/backup alpine tar czf "/backup/uploads_$DATE.tar.gz" -C /data .

# Remove old file backups (keep 7 days)
find "$BACKUP_DIR" -name "*.tar.gz" -mtime +7 -delete
EOF

chmod +x /usr/local/bin/backup-files.sh

# Schedule weekly file backups
echo "0 3 * * 0 /usr/local/bin/backup-files.sh" | crontab -
```

### 3. Remote Backup

```bash
# Configure remote backup (example with rsync)
cat > /usr/local/bin/sync-backups.sh << 'EOF'
#!/bin/bash
BACKUP_DIR="/var/backups/gazela"
REMOTE_HOST="backup-server.example.com"
REMOTE_USER="backup"
REMOTE_PATH="/backups/gazela"

rsync -avz --delete "$BACKUP_DIR/" "$REMOTE_USER@$REMOTE_HOST:$REMOTE_PATH/"
EOF

chmod +x /usr/local/bin/sync-backups.sh

# Schedule daily remote sync
echo "0 4 * * * /usr/local/bin/sync-backups.sh" | crontab -
```

## Maintenance

### 1. Regular Updates

```bash
# Create update script
cat > /usr/local/bin/update-gazela.sh << 'EOF'
#!/bin/bash
cd /path/to/gazela

# Backup before update
/usr/local/bin/backup-gazela.sh

# Pull latest changes
git pull origin main

# Update containers
docker compose -p gazela-production pull
docker compose -p gazela-production up -d

# Clean up old images
docker image prune -f

echo "Update completed: $(date)" | logger -t gazela-update
EOF

chmod +x /usr/local/bin/update-gazela.sh
```

### 2. System Maintenance

```bash
# Weekly maintenance script
cat > /usr/local/bin/maintenance.sh << 'EOF'
#!/bin/bash

# Update system packages
apt update && apt upgrade -y

# Clean Docker system
docker system prune -f

# Rotate logs
logrotate -f /etc/logrotate.d/gazela

# Check disk space
df -h | awk '$5 > 80 {print "Disk usage warning: " $0}' | logger -t system-maintenance

# Restart services if needed
if [ -f /var/run/reboot-required ]; then
    echo "System reboot required" | logger -t system-maintenance
fi
EOF

chmod +x /usr/local/bin/maintenance.sh

# Schedule weekly maintenance
echo "0 1 * * 1 /usr/local/bin/maintenance.sh" | crontab -
```

### 3. Performance Monitoring

```bash
# Performance monitoring script
cat > /usr/local/bin/performance-check.sh << 'EOF'
#!/bin/bash

# Check system load
load=$(uptime | awk -F'load average:' '{print $2}' | awk '{print $1}' | sed 's/,//')
if (( $(echo "$load > 5.0" | bc -l) )); then
    echo "High system load: $load" | logger -t performance-warning
fi

# Check memory usage
mem_usage=$(free | grep Mem | awk '{printf "%.0f", $3/$2 * 100.0}')
if [ "$mem_usage" -gt 90 ]; then
    echo "High memory usage: ${mem_usage}%" | logger -t performance-warning
fi

# Check disk usage
disk_usage=$(df / | tail -1 | awk '{print $5}' | sed 's/%//')
if [ "$disk_usage" -gt 85 ]; then
    echo "High disk usage: ${disk_usage}%" | logger -t performance-warning
fi

# Check Docker container health
unhealthy=$(docker compose -p gazela-production ps --format json | jq -r '.[] | select(.Health != "healthy") | .Service')
if [ -n "$unhealthy" ]; then
    echo "Unhealthy containers: $unhealthy" | logger -t performance-warning
fi
EOF

chmod +x /usr/local/bin/performance-check.sh

# Check every 15 minutes
echo "*/15 * * * * /usr/local/bin/performance-check.sh" | crontab -
```

### 4. Security Auditing

```bash
# Security audit script
cat > /usr/local/bin/security-audit.sh << 'EOF'
#!/bin/bash

# Check for failed login attempts
failed_logins=$(grep "Failed password" /var/log/auth.log | wc -l)
if [ "$failed_logins" -gt 10 ]; then
    echo "High number of failed logins: $failed_logins" | logger -t security-warning
fi

# Check Docker security
docker run --rm -v /var/run/docker.sock:/var/run/docker.sock \
    -v /usr/local/bin/docker:/usr/local/bin/docker \
    docker/docker-bench-security

# Check SSL certificate expiry
cert_days=$(openssl x509 -in /etc/letsencrypt/live/your-domain.com/cert.pem -noout -dates | grep notAfter | cut -d= -f2 | xargs -I {} date -d {} +%s)
current_days=$(date +%s)
days_left=$(( (cert_days - current_days) / 86400 ))

if [ "$days_left" -lt 30 ]; then
    echo "SSL certificate expires in $days_left days" | logger -t security-warning
fi
EOF

chmod +x /usr/local/bin/security-audit.sh

# Run weekly security audit
echo "0 2 * * 1 /usr/local/bin/security-audit.sh" | crontab -
```

## Production Checklist

### Pre-Launch

- [ ] All secrets generated and configured
- [ ] SSL certificate installed and tested
- [ ] Firewall configured and tested
- [ ] Backup system configured and tested
- [ ] Monitoring configured
- [ ] Performance testing completed
- [ ] Security audit completed
- [ ] Documentation updated

### Post-Launch

- [ ] Monitor logs for errors
- [ ] Verify all services are healthy
- [ ] Test user registration and login
- [ ] Test torrent upload and download
- [ ] Verify tracker functionality
- [ ] Check performance metrics
- [ ] Confirm backups are working
- [ ] Set up alerting for critical issues

### Ongoing Maintenance

- [ ] Weekly security updates
- [ ] Monthly performance review
- [ ] Quarterly security audit
- [ ] Regular backup testing
- [ ] SSL certificate renewal
- [ ] Log rotation and cleanup
- [ ] Capacity planning review

---

**Remember**: Production deployment requires careful planning and testing. Always test changes in a staging environment first, and have a rollback plan ready.