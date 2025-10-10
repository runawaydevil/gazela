# 🎭 RunawayDevil's Gazela Fork

<div align="center">

![Gazela Logo](forkimg/gazela-nobk.png)

**A Modern BitTorrent Tracker with Cthulhu Theme**

*"That is not dead which can eternal lie, And with strange aeons even death may die."*

[![Docker](https://img.shields.io/badge/Docker-2496ED?style=for-the-badge&logo=docker&logoColor=white)](https://www.docker.com/)
[![PHP](https://img.shields.io/badge/PHP-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://php.net/)
[![MySQL](https://img.shields.io/badge/MySQL-4479A1?style=for-the-badge&logo=mysql&logoColor=white)](https://mysql.com/)
[![PostgreSQL](https://img.shields.io/badge/PostgreSQL-336791?style=for-the-badge&logo=postgresql&logoColor=white)](https://postgresql.org/)
[![Nginx](https://img.shields.io/badge/Nginx-009639?style=for-the-badge&logo=nginx&logoColor=white)](https://nginx.org/)
[![GitHub Actions](https://img.shields.io/badge/GitHub_Actions-2088FF?style=for-the-badge&logo=github-actions&logoColor=white)](https://github.com/features/actions)

[![CI/CD Pipeline](https://github.com/runawaydevil/gazela/actions/workflows/ci.yml/badge.svg)](https://github.com/runawaydevil/gazela/actions/workflows/ci.yml)
[![Docker Build](https://github.com/runawaydevil/gazela/actions/workflows/docker.yml/badge.svg)](https://github.com/runawaydevil/gazela/actions/workflows/docker.yml)
[![License](https://img.shields.io/badge/License-MIT-green.svg)](LICENSE.md)
[![Version](https://img.shields.io/badge/Version-0.01-blue.svg)](https://github.com/runawaydevil/gazela/releases)
[![Development Status](https://img.shields.io/badge/Status-Active_Development-orange.svg)](https://github.com/runawaydevil/gazela/commits/main)
[![Started](https://img.shields.io/badge/Started-October_2025-green.svg)](https://github.com/runawaydevil/gazela/commits/main)

</div>

---

## 🎯 About This Fork

**RunawayDevil's Gazela Fork v0.01** is a custom, enhanced version of the Gazelle BitTorrent tracker framework. This fork focuses on **developer experience**, **modern deployment practices**, and **unique customization**.

> **📅 Development Timeline**: This project started on **October 9, 2025** and is actively under development. New features and improvements are being added regularly as the fork evolves.

### 🙏 Credits & Attribution

**Credits:**
- **Original project**: [OPSnet/Gazelle](https://github.com/OPSnet/Gazelle)
- **Base framework**: Developed by the Orpheus Network team
- **Fork development**: Enhanced and maintained by [RunawayDevil](https://github.com/runawaydevil)

> **Note**: This is an independent fork that, while derived from the original Gazelle project, operates independently and is not officially affiliated with the original Gazelle project or OPSnet.

### 🎨 What Makes This Fork Special

- **🎭 Custom Cthulhu Theme**: Unique dark theme with Lovecraftian aesthetics
- **🖼️ Custom Gazela Branding**: Personalized logo and visual identity
- **🐳 Complete Docker Stack**: All services containerized and production-ready
- **🛠️ Developer-Friendly**: Fixed common issues and improved documentation
- **🚀 Modern CI/CD**: Comprehensive GitHub Actions workflows
- **📚 Professional Documentation**: 17+ organized guides and references

### 🖼️ Theme Preview

![Gazela Theme Preview](imgs/gazela1.png)

*The custom Gazela theme featuring dark Cthulhu colors, responsive header, and modern design*

### 🏆 Key Improvements Over Original

| Feature | Original Gazelle | RunawayDevil's Fork |
|---------|------------------|---------------------|
| **Setup Time** | Hours of configuration | 5 minutes with Docker |
| **Documentation** | Technical, scattered | Organized, practical guides |
| **Windows Support** | Line ending issues | Fixed and automated |
| **CI/CD** | Basic | Professional 3-workflow pipeline |
| **Customization** | Generic appearance | Unique Cthulhu theme |
| **Security** | Basic setup | MySQL roles, vulnerability scanning |

---

## 🚀 Quick Start

Get RunawayDevil's Gazela Fork running in **under 5 minutes**:

### Prerequisites

- **Docker** & **Docker Compose** installed
- **Git** for cloning the repository
- **4GB RAM** minimum (8GB recommended)
- **10GB disk space** for containers and data

### One-Command Setup

```bash
# Clone the repository
git clone https://github.com/runawaydevil/gazela.git
cd gazela

# Copy environment configuration
cp .env.example .env

# Start all services
docker-compose up -d

# Wait for services to be healthy (2-3 minutes)
docker-compose ps
```

### Access Your Tracker

- **🌐 Web Interface**: http://localhost:7001
- **🎯 Tracker**: localhost:34000
- **🔍 Search**: Integrated Sphinx search
- **📊 Admin Panel**: Available after setup

---

## 🏗️ Architecture

RunawayDevil's Gazela Fork uses a modern microservices architecture:

```mermaid
graph TB
    A[Web Browser] --> B[Nginx Reverse Proxy]
    B --> C[PHP-FPM Web Application]
    C --> D[MySQL Database]
    C --> E[PostgreSQL Database]
    C --> F[Memcached Cache]
    C --> G[Sphinx Search Engine]
    H[BitTorrent Clients] --> I[Ocelot Tracker]
    I --> D
    
    subgraph "Docker Services"
        C
        D
        E
        F
        G
        I
    end
```

### 🐳 Docker Services

| Service | Purpose | Port | Status |
|---------|---------|------|--------|
| **gazela-web** | Main web application | 7001 | ✅ Healthy |
| **gazela-mysql** | Primary database | 36000 | ✅ Healthy |
| **gazela-postgres** | Secondary database | 54321 | ✅ Healthy |
| **gazela-ocelot** | BitTorrent tracker | 34000 | ✅ Healthy |
| **gazela-sphinx** | Search engine | 36307 | ✅ Healthy |
| **gazela-memcached** | Caching layer | 11211 | ✅ Healthy |
| **gazela-assets** | Asset compilation | - | ✅ Running |

---

## 🛠️ Technology Stack

### Backend
- **PHP 8.2+** - Modern PHP with latest features
- **MySQL 8.0** - Primary database with optimized configuration
- **PostgreSQL 15** - Secondary database for specific features
- **Nginx** - High-performance web server
- **Memcached** - In-memory caching system

### Search & Indexing
- **Sphinx Search** - Full-text search engine
- **Custom indexing** - Optimized for torrent metadata

### BitTorrent
- **Ocelot Tracker** - High-performance C++ tracker
- **Custom announce logic** - Enhanced tracking capabilities

### Frontend
- **Twig Templates** - Modern templating engine
- **SCSS/CSS3** - Custom Cthulhu theme
- **JavaScript ES6+** - Modern frontend interactions
- **Responsive Design** - Mobile-friendly interface

### DevOps & Deployment
- **Docker & Docker Compose** - Containerized deployment
- **GitHub Actions** - CI/CD pipeline
- **Multi-architecture** - AMD64 and ARM64 support
- **Security scanning** - Automated vulnerability detection

---

## 📋 Installation Guide

### Method 1: Docker (Recommended)

**Step 1: Clone and Configure**
```bash
git clone https://github.com/runawaydevil/gazela.git
cd gazela
cp .env.example .env
```

**Step 2: Customize Environment**
```bash
# Edit .env file with your preferences
nano .env

# Key settings to review:
# - SITE_NAME="Your Tracker Name"
# - MYSQL_PASSWORD=your_secure_password
# - TRACKER_SECRET=your_32_character_secret
```

**Step 3: Deploy**
```bash
# Start all services
docker-compose up -d

# Monitor startup (first run takes 2-3 minutes)
docker-compose logs -f

# Check service health
docker-compose ps
```

**Step 4: Initial Setup**
```bash
# Access the web interface
open http://localhost:7001

# Follow the setup wizard to:
# - Create admin account
# - Configure site settings
# - Set up categories and user classes
```

### Method 2: Manual Installation

For advanced users who prefer manual installation, see our detailed guide:
📖 **[Manual Installation Guide](docs/10-INSTALL.md)**

---

## 🔧 Configuration

### Environment Variables

Key configuration options in `.env`:

```bash
# Site Configuration
SITE_NAME="RunawayDevil's Tracker"
SITE_URL="http://localhost:7001"

# Database Configuration
MYSQL_PASSWORD=secure_password_here
POSTGRES_PASSWORD=another_secure_password

# Tracker Configuration
TRACKER_SECRET=your_32_character_secret_key_here
TRACKER_REPORTKEY=your_32_character_report_key_here

# Security Settings
DEBUG=false  # Set to true only for development
OPEN_REGISTRATION=false  # Control public registration
```

### Advanced Configuration

- **📊 Database Tuning**: [MySQL Configuration Guide](docs/11-CONFIGURATION.md)
- **🔒 Security Setup**: [Security Best Practices](docs/01-MysqlRoles.md)
- **🚀 Performance**: [Production Optimization](docs/15-PRODUCTION.md)
- **🐳 Docker Customization**: [Docker Configuration](docs/12-DOCKER.md)

---

## 🎨 Customization

### Theme Customization

RunawayDevil's Fork includes a unique **Cthulhu theme**:

```bash
# Theme files location
public/static/styles/public/
├── style.css          # Main theme styles
├── images/
│   └── loginlogo.png  # Custom Gazela logo
└── fonts/             # Custom fonts
```

### Logo Replacement

Replace the logo with your own:

```bash
# Replace the logo file
cp your-logo.png public/static/styles/public/images/loginlogo.png

# Update CSS if needed
nano public/static/styles/public/style.css
```

### Homepage Text

Customize the homepage message:

```bash
# Edit the homepage template
nano templates/index/public.twig

# The Cthulhu quote can be changed to your preference
```

---

## 🚀 Deployment

### Development Deployment

```bash
# Quick development setup
docker-compose up -d

# Enable debug mode
echo "DEBUG=true" >> .env
docker-compose restart web
```

### Production Deployment

```bash
# Use production configuration
docker-compose -f docker-compose.yml -f docker-compose.prod.yml up -d

# Enable SSL (recommended)
# See: docs/15-PRODUCTION.md for SSL setup
```

### Cloud Deployment

**AWS/GCP/Azure:**
- Use our **[Production Guide](docs/15-PRODUCTION.md)** for cloud deployment
- Includes load balancing, SSL, and monitoring setup

**Kubernetes:**
- Helm charts available in `misc/k8s/` directory
- Supports horizontal scaling and high availability

---

## 🔒 Security

### Built-in Security Features

- **🔐 MySQL Role Separation**: Different roles for web, tracker, and search
- **🛡️ Input Validation**: Protection against SQL injection and XSS
- **🔒 CSRF Protection**: Built-in CSRF token validation
- **📊 Rate Limiting**: API and login attempt protection
- **🔍 Vulnerability Scanning**: Automated security scanning in CI/CD

### Security Best Practices

1. **Change Default Passwords**: Update all default credentials
2. **Enable SSL**: Use HTTPS in production
3. **Regular Updates**: Keep dependencies updated
4. **Monitor Logs**: Set up log monitoring and alerting
5. **Backup Strategy**: Implement regular database backups

See our **[Security Guide](docs/01-MysqlRoles.md)** for detailed security configuration.

---

## 📚 Documentation

Our comprehensive documentation is organized by importance:

### 🚀 Getting Started
- **[Installation Guide](docs/10-INSTALL.md)** - Complete setup instructions
- **[Configuration Guide](docs/11-CONFIGURATION.md)** - Environment and service configuration
- **[Docker Guide](docs/12-DOCKER.md)** - Container deployment and management

### 👨‍💻 Development
- **[Coding Standards](docs/13-CodingStandards.md)** - Code style and best practices
- **[Asset Builder](docs/14-AssetBuilder.md)** - Frontend build system
- **[API Documentation](docs/07-API.md)** - REST API reference

### 🏭 Production
- **[Production Deployment](docs/15-PRODUCTION.md)** - Production setup and optimization
- **[Troubleshooting](docs/16-TROUBLESHOOTING.md)** - Common issues and solutions
- **[Variables Reference](docs/17-VARIABLES.md)** - Complete configuration reference

### 🔧 Advanced Topics
- **[MySQL Roles](docs/01-MysqlRoles.md)** - Database security configuration
- **[Denormalized Counts](docs/02-DenormalizedCounts.md)** - Database optimization
- **[Voting System](docs/03-Voting.md)** - Community features

---

## 🤝 Contributing

We welcome contributions to RunawayDevil's Gazela Fork!

### Development Setup

```bash
# Fork the repository
git clone https://github.com/yourusername/gazela.git
cd gazela

# Create development environment
cp .env.example .env
docker-compose up -d

# Install development dependencies
composer install
npm install

# Run tests
composer test
npm test
```

### Contribution Guidelines

1. **Fork** the repository
2. **Create** a feature branch (`git checkout -b feature/amazing-feature`)
3. **Follow** our [Coding Standards](docs/13-CodingStandards.md)
4. **Write** tests for new functionality
5. **Commit** your changes (`git commit -m 'Add amazing feature'`)
6. **Push** to the branch (`git push origin feature/amazing-feature`)
7. **Open** a Pull Request

### Code Quality

We maintain high code quality standards:

- **PHP**: PSR-12 coding standards, PHPStan level 8
- **JavaScript**: ESLint with modern ES6+ standards
- **CSS**: Stylelint for consistent styling
- **Tests**: PHPUnit for backend, Jest for frontend
- **CI/CD**: All code is automatically tested and scanned

---

## 🐛 Troubleshooting

### Common Issues

**🐳 Docker Issues**
```bash
# Services not starting
docker-compose down -v
docker-compose up -d

# Check service logs
docker-compose logs service-name

# Reset everything
docker system prune -a
```

**🔍 Search Not Working**
```bash
# Rebuild search index
docker-compose exec sphinx indexer --all --rotate

# Check Sphinx status
docker-compose exec sphinx searchd --status
```

**🎯 Tracker Issues**
```bash
# Check Ocelot logs
docker-compose logs ocelot

# Verify tracker configuration
docker-compose exec ocelot cat /srv/ocelot.conf
```

For more detailed troubleshooting, see our **[Troubleshooting Guide](docs/16-TROUBLESHOOTING.md)**.

---

## 📊 Performance

### Benchmarks

RunawayDevil's Fork is optimized for performance:

| Metric | Value | Notes |
|--------|-------|-------|
| **Response Time** | <100ms | Average page load |
| **Concurrent Users** | 1000+ | With proper hardware |
| **Tracker Capacity** | 100k+ peers | Ocelot performance |
| **Search Speed** | <50ms | Sphinx full-text search |
| **Memory Usage** | ~2GB | Complete stack |

### Optimization Tips

- **Enable OPcache**: PHP bytecode caching
- **Use Redis**: For session storage in production
- **CDN Integration**: For static assets
- **Database Tuning**: MySQL/PostgreSQL optimization
- **Load Balancing**: Multiple web instances

---

## 🔄 Updates & Maintenance

### Updating the Fork

```bash
# Pull latest changes
git pull origin main

# Update containers
docker-compose pull
docker-compose up -d

# Run database migrations
docker-compose exec web php vendor/bin/phinx migrate
```

### Backup Strategy

```bash
# Database backup
docker-compose exec mysql mysqldump -u root -p gazelle > backup.sql

# Full backup including uploads
tar -czf gazela-backup-$(date +%Y%m%d).tar.gz data/ backup.sql

# Automated backups (add to crontab)
0 2 * * * /path/to/backup-script.sh
```

---

## 📄 License

This project is licensed under the **MIT License** - see the [LICENSE.md](LICENSE.md) file for details.

### Credits & Attribution

- **Original Gazelle Framework**: [OPSnet/Gazelle](https://github.com/OPSnet/Gazelle)
- **Orpheus Network**: Base framework development and original architecture
- **RunawayDevil**: Fork maintainer, custom development, and enhancements
- **Community Contributors**: Various improvements and bug fixes

> **Development Status**: This fork began development on **October 9, 2025** and represents an ongoing effort to modernize and enhance the Gazelle framework with improved developer experience and unique customizations.

---

## 🌟 Support

### Getting Help

- **📖 Documentation**: Check our comprehensive guides first
- **🐛 Issues**: [GitHub Issues](https://github.com/runawaydevil/gazela/issues) for bugs
- **💡 Features**: [Feature Requests](https://github.com/runawaydevil/gazela/issues/new?template=feature_request.yml)
- **💬 Discussions**: [GitHub Discussions](https://github.com/runawaydevil/gazela/discussions)

### Community

- **⭐ Star** this repository if you find it useful
- **🍴 Fork** it to create your own customizations
- **📢 Share** with others who might benefit

---

## 🎭 About RunawayDevil's Fork

This fork represents a **passion project** focused on creating the **best possible developer experience** for BitTorrent tracker deployment. Every improvement has been carefully considered and tested.

**Why this fork exists:**
- **Frustration** with complex setup procedures
- **Need** for modern deployment practices
- **Desire** for unique customization options
- **Commitment** to excellent documentation

**What makes it special:**
- **Developer-first** approach to everything
- **Production-ready** out of the box
- **Unique visual identity** with Cthulhu theme
- **Comprehensive documentation** that actually helps

### 🛣️ Development Roadmap

Since starting on **October 9, 2025**, this fork is actively evolving:

**✅ Completed (v0.01):**
- Complete Docker containerization
- Custom Cthulhu theme and Gazela branding
- Fixed Windows line ending issues
- Professional CI/CD pipeline
- Comprehensive documentation (17+ guides)
- Security improvements and MySQL roles

**🔄 In Progress:**
- Performance optimizations
- Additional theme customizations
- Enhanced API documentation
- Mobile responsiveness improvements

**📋 Planned Features:**
- Additional custom themes
- Enhanced admin dashboard
- Improved user experience
- Advanced monitoring and metrics
- Plugin system for extensions

> **Contributing**: As an active development project, we welcome contributions, suggestions, and feedback from the community!

---

<div align="center">

**🎭 RunawayDevil's Gazela Fork v0.01**

*"In his house at R'lyeh, dead Cthulhu waits dreaming... and so does your perfect BitTorrent tracker."*

[![GitHub](https://img.shields.io/badge/GitHub-100000?style=for-the-badge&logo=github&logoColor=white)](https://github.com/runawaydevil/gazela)
[![Docker Hub](https://img.shields.io/badge/Docker_Hub-2496ED?style=for-the-badge&logo=docker&logoColor=white)](https://hub.docker.com/r/runawaydevil/gazela)

**Made with ❤️ by [RunawayDevil](https://github.com/runawaydevil)**

</div>