# Gazela

A modern, containerized BitTorrent tracker and community platform based on the Gazelle framework.

## Fork Information

This is a development fork maintained by **[runawaydevil](https://github.com/runawaydevil)**. 

**Credits:**
- Original project: [OPSnet/Gazelle](https://github.com/OPSnet)
- Base framework developed by the Orpheus Network team

**Development Status:**
This fork is actively developed in spare time. New modifications and improvements will be added progressively as development continues.

**Note:** This is an independent fork that, while derived from the original Gazelle project, operates independently and is not officially affiliated with the original Gazelle project or OPSnet.

## 🚀 Quick Start

Get Gazela running in under 5 minutes:

```bash
# Clone the repository
git clone https://github.com/runawaydevil/gazela.git
cd gazela

# One-command setup
./setup.sh

# Access the application
open http://localhost:7001
```

The first user to register will automatically receive Sysop privileges.

## 📋 Table of Contents

- [Quick Start](#-quick-start)
- [System Requirements](#-system-requirements)
- [Installation](#-installation)
- [Configuration](#-configuration)
- [Development](#-development)
- [Production Deployment](#-production-deployment)
- [Troubleshooting](#-troubleshooting)
- [Contributing](#-contributing)

## 💻 System Requirements

### Minimum Requirements
- **OS**: Linux, macOS, or Windows with WSL2
- **Docker**: 20.10+ with Docker Compose V2
- **RAM**: 4GB available
- **Storage**: 10GB free space
- **Network**: Internet connection for initial setup

### Recommended for Development
- **RAM**: 8GB+ available
- **Storage**: 20GB+ free space
- **CPU**: 4+ cores

### Production Requirements
- **RAM**: 16GB+ available
- **Storage**: 100GB+ free space (depends on content)
- **CPU**: 8+ cores
- **Network**: High-bandwidth connection

## 🔧 Installation

### Development Environment

1. **Clone and Setup**
   ```bash
   git clone https://github.com/runawaydevil/gazela.git
   cd gazela
   ./setup.sh
   ```

2. **Access the Application**
   - Web Interface: http://localhost:7001
   - MySQL: localhost:36000
   - PostgreSQL: localhost:54321
   - Ocelot Tracker: localhost:34000

3. **Create First User**
   - Register at http://localhost:7001/register.php
   - First user automatically gets Sysop privileges

### Testing Environment

```bash
./setup.sh --env=test
```

### Production Environment

```bash
# Copy and configure environment
cp .env.example .env
# Edit .env with production values

# Deploy
./setup.sh --env=production
```

## ⚙️ Configuration

### Environment Variables

Key configuration options in `.env`:

```bash
# Environment
ENV=development                    # development, testing, production
DEBUG=true                        # Enable debug mode
COMPOSE_PROJECT_NAME=gazela       # Docker project name

# Site Configuration
SITE_NAME=Gazela                  # Your site name
SITE_URL=http://localhost:7001    # Your site URL
SITE_EMAIL=admin@localhost        # Admin email

# Database
MYSQL_PASSWORD=your_secure_password
POSTGRES_PASSWORD=your_secure_password

# Security (generate with: openssl rand -hex 32)
ENCRYPTION_KEY=your_encryption_key
AUTH_KEY=your_auth_key
RSS_HASH=your_rss_hash
```

See [Configuration Guide](docs/CONFIGURATION.md) for complete options.

### Service Ports

| Service | Development | Production |
|---------|-------------|------------|
| Web Application | 7001 | 80/443 |
| MySQL | 36000 | Internal |
| PostgreSQL | 54321 | Internal |
| Ocelot Tracker | 34000 | 34000 |
| Memcached | 11211 | Internal |
| Sphinx Search | 9312/9306 | Internal |

## 🛠️ Development

### Common Commands

```bash
# Start development environment
./dev.sh start

# View logs
./dev.sh logs-web

# Open shell in web container
./dev.sh shell

# Restart services
./dev.sh restart

# Reset environment (clean slate)
./reset.sh
```

### Hot Reload

- **PHP Files**: Changes reflect immediately
- **Twig Templates**: Cache cleared automatically
- **SCSS Files**: Compiled automatically
- **JavaScript**: Processed automatically

### Development Tools

- **Xdebug**: Enabled by default (port 9003)
- **Error Reporting**: Full error display
- **Debug Toolbar**: Available in development
- **Hot Reload**: File watching enabled

See [Development Guide](docs/DEV.md) for detailed information.

## 🚀 Production Deployment

### Security Checklist

- [ ] Change all default passwords
- [ ] Generate strong encryption keys
- [ ] Configure SSL/TLS certificates
- [ ] Set up firewall rules
- [ ] Configure backup strategy
- [ ] Set up monitoring

### Production Setup

1. **Prepare Environment**
   ```bash
   cp .env.example .env
   # Edit .env with production values
   ```

2. **Generate Secrets**
   ```bash
   # Generate strong keys
   openssl rand -hex 32  # For ENCRYPTION_KEY
   openssl rand -hex 32  # For AUTH_KEY
   openssl rand -hex 16  # For RSS_HASH
   ```

3. **Deploy**
   ```bash
   ./setup.sh --env=production
   ```

4. **Configure SSL** (recommended)
   - Place certificates in `/etc/nginx/ssl/`
   - Update `SSL_CERT_PATH` and `SSL_KEY_PATH` in `.env`

See [Production Deployment Guide](docs/PRODUCTION.md) for complete instructions.

## 🔍 Troubleshooting

### Common Issues

#### Services Won't Start
```bash
# Check service status
docker compose ps

# View logs
./dev.sh logs

# Reset environment
./reset.sh --hard
```

#### Database Connection Issues
```bash
# Check database logs
docker compose logs mysql
docker compose logs pg

# Verify environment variables
cat .env | grep -E "(MYSQL|POSTGRES)"
```

#### Performance Issues
```bash
# Monitor resource usage
docker stats

# Check available space
df -h

# Optimize Docker
docker system prune -f
```

#### Port Conflicts
```bash
# Check port usage
netstat -tulpn | grep :7001

# Use different ports
# Edit docker-compose.yml port mappings
```

### Getting Help

1. **Check Logs**: `./dev.sh logs`
2. **Health Check**: Visit http://localhost:7001/health
3. **Reset Environment**: `./reset.sh`
4. **Documentation**: Check `docs/` directory
5. **Issues**: Open GitHub issue with logs

See [Troubleshooting Guide](docs/TROUBLESHOOTING.md) for detailed solutions.

## 📚 Documentation

- [Development Guide](docs/DEV.md) - Development workflow and tools
- [Configuration Guide](docs/CONFIGURATION.md) - Complete configuration reference
- [Production Guide](docs/PRODUCTION.md) - Production deployment
- [Troubleshooting Guide](docs/TROUBLESHOOTING.md) - Common issues and solutions
- [API Documentation](docs/API.md) - API endpoints and usage
- [Docker Guide](docs/DOCKER.md) - Docker-specific information

## 🏗️ Architecture

### Services Overview

```
┌─────────────────┐    ┌─────────────────┐    ┌─────────────────┐
│   Web Server    │    │   Databases     │    │   Services      │
│                 │    │                 │    │                 │
│ • PHP 8.4       │◄──►│ • MySQL 8.0     │    │ • Memcached     │
│ • Nginx         │    │ • PostgreSQL 17 │    │ • Sphinx Search │
│ • Hot Reload    │    │ • Auto Migration│    │ • Ocelot Tracker│
└─────────────────┘    └─────────────────┘    └─────────────────┘
```

### Key Features

- **Multi-stage Docker builds** for optimized images
- **Automatic database migrations** on startup
- **Health checks** for all services
- **Hot reload** for development
- **Asset compilation** (SCSS, JavaScript)
- **Environment-specific** configurations
- **Comprehensive logging** and monitoring

## 🤝 Contributing

We welcome contributions! Please see our [Contributing Guide](CONTRIBUTING.md) for details.

### Development Workflow

1. Fork the repository
2. Create a feature branch
3. Set up development environment: `./setup.sh`
4. Make your changes
5. Test thoroughly
6. Submit a pull request

### Code Standards

- Follow PSR-12 coding standards
- Write tests for new features
- Update documentation
- Use meaningful commit messages

## 📄 License

This project is licensed under the MIT License - see the [LICENSE.md](LICENSE.md) file for details.

## 🙏 Acknowledgments

- Original Gazelle development team
- OPSnet community
- All contributors and users

---

**Need help?** Check our [documentation](docs/) or open an [issue](https://github.com/runawaydevil/gazela/issues).