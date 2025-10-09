#!/bin/bash

set -euo pipefail

# Wait for web to be ready
while ! nc -z web 80
do
    echo "Waiting for web..."
    sleep 10
done

# Generate ocelot.conf from environment variables
cat > /srv/ocelot.conf << EOF
listen_port=34000
max_connections=128
max_middlemen=20000
max_read_buffer=4096
connection_timeout=10
keepalive_timeout=0
announce_interval=1800
announce_jitter=240
max_request_size=4096
numwant_limit=50
request_log_size=500
mysql_host=${MYSQL_HOST}
mysql_port=${MYSQL_PORT}
mysql_username=${MYSQL_USER}
mysql_password=${MYSQL_PASSWORD}
mysql_db=${MYSQL_DB}
report_password=dev_report_key_32_chars_long___
site_password=dev_tracker_secret_32_chars_long
peers_timeout=7200
del_reason_lifetime=86400
reap_peers_interval=1800
schedule_interval=3
log=false
log_path=/tmp/ocelot
report_path=/tmp/ocelot
readonly=false
EOF

echo "Generated ocelot.conf:"
cat /srv/ocelot.conf

exec /srv/ocelot