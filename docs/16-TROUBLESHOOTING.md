# Troubleshooting Guide

This guide helps you diagnose and fix common issues with Gazela's containerized environment.

## Table of Contents

- [Quick Diagnostics](#quick-diagnostics)
- [Common Issues](#common-issues)
- [Service-Specific Issues](#service-specific-issues)
- [Performance Issues](#performance-issues)
- [Development Issues](#development-issues)
- [Production Issues](#production-issues)
- [Getting Help](#getting-help)

## Quick Diagnostics

### Health Check Commands

```bash
# Check overall system health
curl http://localhost:7001/health

# Check service status
docker compose ps

# View all logs
./dev.sh logs

# Check resource usage
docker stats

# Check disk space
df -h
```

### Service Status Check

```bash
# Check if all services are running
docker compose -p gazela-dev ps

# Expected output should show all services as "Up" and "healthy"
```

### Log Analysis

```bash
# Web service logs
./dev.sh logs-web

# Database logs
docker compose logs mysql
docker compose logs pg

# Tracker logs
./dev.sh logs-ocelot

# All services with timestamps
docker compose logs -t
```

## Common Issues

### 1. Services Won't Start

#### Symptoms
- Containers exit immediately
- Services show as "Exited" in `docker compose ps`
- Error messages in logs

#### Diagnosis
```bash
# Check service status
docker compose ps

# View startup logs
docker compose logs [service-name]

# Check for port conflicts
netstat -tulpn | grep -E "(7001|36000|54321|34000)"
```

#### Solutions

**Port Conflicts**
```bash
# Find what's using the port
sudo lsof -i :7001

# Stop conflicting service
sudo systemctl stop apache2  # example

# Or change ports in docker-compose.yml
```

**Permission Issues**
```bash
# Fix file permissions
sudo chown -R $USER:$USER .
chmod +x setup.sh dev.sh reset.sh
```

**Docker Issues**
```bash
# Restart Docker daemon
sudo systemctl restart docker

# Clean Docker system
docker system prune -f

# Reset everything
./reset.sh --hard
```

### 2. Database Connection Issues

#### Symptoms
- "Connection refused" errors
- "Access denied" errors
- Application shows database errors

#### Diagnosis
```bash
# Check database container status
docker compose ps mysql pg

# Check database logs
docker compose logs mysql
docker compose logs pg

# Test connection from web container
docker compose exec web mysql -h mysql -u gazelle -p
docker compose exec web psql -h pg -U nyala -d gz
```

#### Solutions

**Database Not Ready**
```bash
# Wait for databases to be healthy
docker compose ps

# If not healthy, check logs
docker compose logs mysql
```

**Wrong Credentials**
```bash
# Check environment variables
cat .env | grep -E "(MYSQL|POSTGRES)"

# Reset with correct credentials
./reset.sh
# Edit .env with correct values
./setup.sh
```

**Database Corruption**
```bash
# Reset database volumes
./reset.sh --hard
./setup.sh
```

### 3. Web Service Issues

#### Symptoms
- HTTP 500 errors
- White screen of death
- PHP errors in logs

#### Diagnosis
```bash
# Check web service logs
./dev.sh logs-web

# Check PHP error logs
docker compose exec web tail -f /var/log/php/error.log

# Check Nginx logs
docker compose exec web tail -f /var/log/nginx/error.log
```

#### Solutions

**PHP Configuration Issues**
```bash
# Check PHP configuration
docker compose exec web php -i | grep -E "(memory_limit|max_execution_time)"

# Restart web service
docker compose restart web
```

**File Permission Issues**
```bash
# Fix permissions inside container
docker compose exec web chown -R www-data:www-data /var/www
docker compose exec web chmod -R 755 /var/www
```

**Missing Dependencies**
```bash
# Rebuild web container
docker compose build --no-cache web
docker compose up -d web
```

### 4. Asset Compilation Issues

#### Symptoms
- CSS/JS files not loading
- 404 errors for static assets
- Styling looks broken

#### Diagnosis
```bash
# Check if assets exist
docker compose exec web ls -la /var/www/public/static/

# Check asset compilation logs
docker compose logs web | grep -i "asset\|scss\|css"

# Check Nginx static file serving
curl -I http://localhost:7001/static/styles/global.css
```

#### Solutions

**Missing Assets**
```bash
# Rebuild with asset compilation
docker compose build --no-cache web
docker compose up -d web

# Manual asset compilation
docker compose exec web npm run build
```

**Hot Reload Not Working**
```bash
# Check if hot reload is enabled
cat .env | grep HOT_RELOAD

# Restart with hot reload
HOT_RELOAD=true docker compose up -d web
```

### 5. Tracker (Ocelot) Issues

#### Symptoms
- Torrents not tracking
- Ocelot service not responding
- Tracker announce errors

#### Diagnosis
```bash
# Check Ocelot status
./dev.sh logs-ocelot

# Test Ocelot connection
telnet localhost 34000

# Check Ocelot configuration
docker compose exec ocelot cat /etc/ocelot.conf
```

#### Solutions

**Ocelot Not Starting**
```bash
# Check Ocelot logs for errors
./dev.sh logs-ocelot

# Restart Ocelot
docker compose restart ocelot

# Rebuild Ocelot
docker compose build --no-cache ocelot
docker compose up -d ocelot
```

**Database Connection Issues**
```bash
# Verify Ocelot can connect to MySQL
docker compose exec ocelot mysql -h mysql -u gazelle -p

# Check Ocelot configuration
docker compose exec ocelot cat /etc/ocelot.conf | grep -E "(mysql|database)"
```

## Service-Specific Issues

### MySQL Issues

#### Common Problems
- Slow queries
- Connection limits exceeded
- Disk space issues

#### Solutions
```bash
# Check MySQL status
docker compose exec mysql mysqladmin -u root -p status

# Check slow queries
docker compose exec mysql mysql -u root -p -e "SHOW PROCESSLIST;"

# Check disk usage
docker compose exec mysql df -h

# Optimize tables
docker compose exec mysql mysqlcheck -u root -p --optimize --all-databases
```

### PostgreSQL Issues

#### Common Problems
- Connection pool exhaustion
- Lock contention
- Vacuum issues

#### Solutions
```bash
# Check PostgreSQL status
docker compose exec pg pg_isready

# Check active connections
docker compose exec pg psql -U nyala -d gz -c "SELECT count(*) FROM pg_stat_activity;"

# Check locks
docker compose exec pg psql -U nyala -d gz -c "SELECT * FROM pg_locks WHERE NOT granted;"

# Manual vacuum
docker compose exec pg psql -U nyala -d gz -c "VACUUM ANALYZE;"
```

### Memcached Issues

#### Common Problems
- Cache misses
- Memory exhaustion
- Connection issues

#### Solutions
```bash
# Check Memcached status
docker compose exec memcached echo "stats" | nc localhost 11211

# Test connection from web
docker compose exec web telnet memcached 11211

# Restart Memcached
docker compose restart memcached
```

### Sphinx Search Issues

#### Common Problems
- Search not working
- Index corruption
- Indexing failures

#### Solutions
```bash
# Check Sphinx status
docker compose exec sphinxsearch searchd --status

# Rebuild indexes
docker compose exec sphinxsearch indexer --all --rotate

# Check Sphinx logs
docker compose logs sphinxsearch
```

## Performance Issues

### Slow Response Times

#### Diagnosis
```bash
# Check resource usage
docker stats

# Check database performance
docker compose exec mysql mysqladmin -u root -p processlist

# Check slow query log
docker compose exec mysql tail -f /var/log/mysql/slow.log

# Profile PHP execution
docker compose exec web php -d xdebug.mode=profile /var/www/public/index.php
```

#### Solutions

**Increase Resources**
```bash
# Edit docker-compose.yml to increase limits
resources:
  limits:
    memory: 4G
    cpus: '4.0'
```

**Optimize Database**
```bash
# Tune MySQL configuration
# Edit misc/config-templates/mysql.cnf

# Optimize queries
docker compose exec mysql mysql -u root -p -e "SHOW PROCESSLIST;"
```

**Enable Caching**
```bash
# Verify Memcached is working
docker compose exec web php -r "var_dump(extension_loaded('memcached'));"

# Check cache hit rate
docker compose exec memcached echo "stats" | nc localhost 11211 | grep hit_rate
```

### High Memory Usage

#### Diagnosis
```bash
# Check memory usage by container
docker stats --format "table {{.Container}}\t{{.CPUPerc}}\t{{.MemUsage}}"

# Check PHP memory usage
docker compose exec web php -i | grep memory_limit

# Check MySQL memory usage
docker compose exec mysql mysql -u root -p -e "SHOW VARIABLES LIKE '%buffer%';"
```

#### Solutions
```bash
# Reduce PHP memory limit
# Edit .env: PHP_MEMORY_LIMIT=256M

# Optimize MySQL buffers
# Edit mysql configuration in docker-compose.yml

# Enable swap if needed (not recommended for production)
sudo swapon --show
```

### High CPU Usage

#### Diagnosis
```bash
# Check CPU usage by container
docker stats --format "table {{.Container}}\t{{.CPUPerc}}\t{{.MemUsage}}"

# Check PHP processes
docker compose exec web ps aux | grep php

# Check database queries
docker compose exec mysql mysqladmin -u root -p processlist
```

#### Solutions
```bash
# Limit CPU usage
# Edit docker-compose.yml:
resources:
  limits:
    cpus: '2.0'

# Optimize database queries
# Check slow query log and optimize

# Enable OPcache
# Ensure PHP_OPCACHE_ENABLE=1 in .env
```

## Development Issues

### Hot Reload Not Working

#### Symptoms
- Changes to PHP files not reflected
- CSS changes not updating
- Need to restart containers for changes

#### Solutions
```bash
# Ensure hot reload is enabled
echo "HOT_RELOAD=true" >> .env

# Check file watching
docker compose logs web | grep -i watch

# Restart with hot reload
docker compose restart web

# For macOS/Windows, check file sharing settings
```

### Xdebug Not Working

#### Symptoms
- Breakpoints not hit
- IDE not connecting to Xdebug
- No debug information

#### Solutions
```bash
# Check Xdebug configuration
docker compose exec web php -m | grep xdebug

# Verify Xdebug settings
docker compose exec web php -i | grep xdebug

# Test Xdebug connection
docker compose exec web php -r "var_dump(function_exists('xdebug_info'));"

# Configure IDE to connect to localhost:9003
```

### Database Migrations Failing

#### Symptoms
- Migration errors on startup
- Database schema out of sync
- Missing tables or columns

#### Solutions
```bash
# Check migration status
docker compose exec web php /var/www/bin/migration-status.php

# Run migrations manually
docker compose exec web php /var/www/bin/migrate.php

# Reset database and re-run migrations
./reset.sh --keep-data=false
./setup.sh
```

## Production Issues

### SSL/TLS Issues

#### Symptoms
- Certificate errors
- HTTPS not working
- Mixed content warnings

#### Solutions
```bash
# Check certificate validity
openssl x509 -in /path/to/cert.pem -text -noout

# Verify certificate chain
openssl verify -CAfile /path/to/ca.pem /path/to/cert.pem

# Test SSL configuration
curl -I https://your-domain.com

# Update Nginx SSL configuration
# Edit misc/config-templates/nginx-ssl.conf
```

### Performance in Production

#### Symptoms
- Slow response times
- High resource usage
- Timeouts

#### Solutions
```bash
# Enable production optimizations
ENV=production
DEBUG=false
PHP_OPCACHE_VALIDATE_TIMESTAMPS=0

# Scale web service
docker compose up -d --scale web=3

# Use external load balancer
# Configure nginx upstream or use external LB
```

### Security Issues

#### Symptoms
- Unauthorized access
- Security warnings
- Suspicious activity in logs

#### Solutions
```bash
# Check security headers
curl -I https://your-domain.com

# Review access logs
docker compose exec web tail -f /var/log/nginx/access.log

# Update security configuration
# Ensure all secrets are changed from defaults
# Enable rate limiting
# Configure firewall rules
```

## Getting Help

### Collecting Debug Information

When asking for help, please provide:

```bash
# System information
uname -a
docker --version
docker compose version

# Service status
docker compose ps

# Recent logs (last 100 lines)
docker compose logs --tail=100

# Resource usage
docker stats --no-stream

# Configuration (remove sensitive data)
cat .env | grep -v -E "(PASSWORD|KEY|SECRET|HASH)"
```

### Log Collection Script

```bash
#!/bin/bash
# collect-debug-info.sh
echo "=== System Information ==="
uname -a
docker --version
docker compose version
echo ""

echo "=== Service Status ==="
docker compose ps
echo ""

echo "=== Resource Usage ==="
docker stats --no-stream
echo ""

echo "=== Recent Logs ==="
docker compose logs --tail=50
echo ""

echo "=== Disk Usage ==="
df -h
echo ""

echo "=== Environment (sanitized) ==="
cat .env | grep -v -E "(PASSWORD|KEY|SECRET|HASH)" | head -20
```

### Common Solutions Summary

| Issue | Quick Fix |
|-------|-----------|
| Services won't start | `./reset.sh && ./setup.sh` |
| Database connection failed | Check `.env` credentials, restart services |
| Web service errors | Check logs: `./dev.sh logs-web` |
| Assets not loading | Rebuild: `docker compose build --no-cache web` |
| Tracker not working | Check Ocelot logs: `./dev.sh logs-ocelot` |
| Performance issues | Check resources: `docker stats` |
| Hot reload not working | Set `HOT_RELOAD=true` in `.env` |
| Xdebug not connecting | Check IDE settings, port 9003 |

### Support Channels

1. **Documentation**: Check all files in `docs/` directory
2. **Health Check**: Visit http://localhost:7001/health
3. **Logs**: Use `./dev.sh logs` for detailed information
4. **GitHub Issues**: Open an issue with debug information
5. **Community**: Check project discussions and wiki

### Emergency Recovery

If everything is broken and you need to start fresh:

```bash
# Nuclear option - removes everything
./reset.sh --hard

# Clean Docker system
docker system prune -a -f --volumes

# Start fresh
./setup.sh

# If that fails, check Docker installation
docker run hello-world
```

---

**Remember**: Most issues can be resolved by checking logs first. Use `./dev.sh logs` to see what's happening, and don't hesitate to reset the environment with `./reset.sh` if needed.