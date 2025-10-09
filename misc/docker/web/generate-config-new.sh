#!/bin/bash

set -euo pipefail

MISC_DIR="$(dirname "$0")/../.."
TARGET="${MISC_DIR}/../lib/override.config.php"

# Skip if configuration already exists (unless forced)
if [ -f "${TARGET}" ] && [ "${FORCE_CONFIG_REGEN:-}" != "true" ]; then
    echo "Configuration already exists at ${TARGET}"
    exit 0
fi

echo "Generating dynamic configuration..."

# Set default environment if not specified
export APP_ENV="${APP_ENV:-development}"

# Auto-generate secrets if not provided
export GAZELLE_ENCKEY="${GAZELLE_ENCKEY:-$(head /dev/urandom | tr -dc 'A-Za-z0-9' | head -c 64)}"
export GAZELLE_AUTHKEY="${GAZELLE_AUTHKEY:-$(head /dev/urandom | tr -dc 'A-Za-z0-9' | head -c 64)}"
export GAZELLE_RSS_HASH="${GAZELLE_RSS_HASH:-$(head /dev/urandom | tr -dc 'A-Za-z0-9' | head -c 32)}"
export GAZELLE_SEEDBOX_SALT="${GAZELLE_SEEDBOX_SALT:-$(head /dev/urandom | tr -dc 'A-Za-z0-9' | head -c 32)}"
export GAZELLE_AVATAR_SALT="${GAZELLE_AVATAR_SALT:-$(head /dev/urandom | tr -dc 'A-Za-z0-9' | head -c 32)}"
export GAZELLE_FILE_SALT="${GAZELLE_FILE_SALT:-$(head /dev/urandom | tr -dc 'A-Za-z0-9' | head -c 32)}"
export GAZELLE_FOLDER_CLASH_SALT="${GAZELLE_FOLDER_CLASH_SALT:-$(head /dev/urandom | tr -dc 'A-Za-z0-9' | head -c 32)}"
export GAZELLE_TOP10_SALT="${GAZELLE_TOP10_SALT:-$(head /dev/urandom | tr -dc 'A-Za-z0-9' | head -c 32)}"
export GAZELLE_USER_AUTH_SALT="${GAZELLE_USER_AUTH_SALT:-$(head /dev/urandom | tr -dc 'A-Za-z0-9' | head -c 32)}"
export GAZELLE_USER_HASH_SALT="${GAZELLE_USER_HASH_SALT:-$(head /dev/urandom | tr -dc 'A-Za-z0-9' | head -c 32)}"
export GAZELLE_USER_EDIT_SALT="${GAZELLE_USER_EDIT_SALT:-$(head /dev/urandom | tr -dc 'A-Za-z0-9' | head -c 32)}"
export GAZELLE_TRACKER_SECRET="${GAZELLE_TRACKER_SECRET:-$(head /dev/urandom | tr -dc 'A-Za-z0-9' | head -c 32)}"
export GAZELLE_TRACKER_REPORTKEY="${GAZELLE_TRACKER_REPORTKEY:-$(head /dev/urandom | tr -dc 'A-Za-z0-9' | head -c 32)}"
export GAZELLE_PUSH_SERVER_SECRET="${GAZELLE_PUSH_SERVER_SECRET:-$(head /dev/urandom | tr -dc 'A-Za-z0-9' | head -c 32)}"
export GAZELLE_IMAGE_CACHE_SECRET="${GAZELLE_IMAGE_CACHE_SECRET:-$(head /dev/urandom | tr -dc 'A-Za-z0-9' | head -c 32)}"

# Set container-specific site name if not provided
if [ -z "${GAZELLE_SITE_BASE_NAME:-}" ]; then
    export GAZELLE_SITE_BASE_NAME="Gazelle"
fi

# Set database passwords if not provided (development defaults)
export GAZELLE_MYSQL_RW_PASS="${GAZELLE_MYSQL_RW_PASS:-password}"
export GAZELLE_MYSQL_RO_PASS="${GAZELLE_MYSQL_RO_PASS:-passro}"
export GAZELLE_MYSQL_PHINX_PASS="${GAZELLE_MYSQL_PHINX_PASS:-sc5tlc9JSCC6}"
export GAZELLE_PG_RW_PASS="${GAZELLE_PG_RW_PASS:-nyalapw}"
export GAZELLE_PG_RO_PASS="${GAZELLE_PG_RO_PASS:-nyropw}"

# Use PHP ConfigGenerator to create the configuration
php /var/www/bin/generate-config --output "${TARGET}"

if [ $? -eq 0 ]; then
    echo "Configuration generated successfully at ${TARGET}"
else
    echo "Failed to generate configuration"
    exit 1
fi