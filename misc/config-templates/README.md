# Configuration Templates

This directory contains environment-specific configuration templates for the Gazelle application.

## Overview

The configuration system uses a layered approach:

1. **Base template** (`base.php`) - Common settings for all environments
2. **Environment templates** - Environment-specific overrides
3. **Environment variables** - Runtime configuration via `GAZELLE_*` variables
4. **Docker secrets** - Secure secrets management

## Template Files

- `base.php` - Base configuration with sensible defaults
- `development.php` - Development environment settings
- `testing.php` - Testing environment settings  
- `production.php` - Production environment settings

## Usage

### Automatic Generation

The `ConfigGenerator` class automatically detects the environment and applies the appropriate templates:

```php
use Gazelle\ConfigGenerator;

$generator = new ConfigGenerator();
$generator->writeToFile('lib/override.config.php');
```

### CLI Usage

Use the `bin/generate-config` script:

```bash
# Auto-detect environment
bin/generate-config

# Specify environment
bin/generate-config -e production

# Dry run (show config without writing)
bin/generate-config -d

# Validate configuration
bin/generate-config -v
```

## Environment Variables

Configuration can be overridden using environment variables with the `GAZELLE_` prefix:

```bash
export GAZELLE_SITE_NAME="My Custom Site"
export GAZELLE_DEBUG_MODE="true"
export GAZELLE_MYSQL_HOST="custom-mysql-host"
```

## Docker Secrets

Sensitive values can be provided via Docker secrets:

```bash
# Create secrets
echo "my-secret-key" | docker secret create ENCKEY -
echo "my-auth-key" | docker secret create AUTHKEY -

# Secrets are automatically loaded from /run/secrets/
```

## Environment Detection

The system detects the environment in this order:

1. `APP_ENV` environment variable
2. `ENVIRONMENT` environment variable  
3. `NODE_ENV` environment variable
4. Docker container detection (defaults to 'development')
5. Fallback to 'production'

## Dynamic Site Naming

Site names are automatically generated based on environment:

- **development**: `{SITE_BASE_NAME}-development`
- **testing**: `{SITE_BASE_NAME}-testing`
- **staging**: `{SITE_BASE_NAME}-staging`
- **production**: `{SITE_BASE_NAME}`

## Template Structure

Each template file should return an associative array:

```php
<?php
// environment-template.php
return [
    'SITE_URL' => 'https://example.com',
    'DEBUG_MODE' => false,
    'MYSQL_HOST' => 'production-mysql',
    // ... more settings
];
```

## Validation

The system validates critical configuration values:

- Required secrets (ENCKEY, AUTHKEY, etc.)
- Database connectivity settings
- Site configuration
- File paths and permissions

## Security Notes

- Never commit actual secrets to version control
- Use environment variables or Docker secrets for sensitive data
- Templates should contain only non-sensitive defaults
- Production templates should disable debug modes

## Adding New Templates

To add a new environment template:

1. Create `misc/config-templates/{environment}.php`
2. Return an array of configuration overrides
3. Test with `bin/generate-config -e {environment} -d`

## Troubleshooting

### Missing Secrets

If secrets are missing in development, they will be auto-generated. For production, ensure all required secrets are provided via environment variables or Docker secrets.

### Validation Errors

Use the validation flag to check configuration:

```bash
bin/generate-config -v
```

### Template Debugging

Use dry-run mode to see the final configuration:

```bash
bin/generate-config -d
```