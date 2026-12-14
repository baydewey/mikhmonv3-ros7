#!/bin/sh
# Entrypoint: create config.php from example if not exists or empty
# Handle case where Docker creates directory for missing bind mount file
if [ -d /var/www/html/include/config.php ]; then
    echo "Removing directory created by Docker for missing config.php..."
    rm -rf /var/www/html/include/config.php
fi

if [ ! -f /var/www/html/include/config.php ] || [ ! -s /var/www/html/include/config.php ]; then
    echo "Creating config.php from config.example.php..."
    # Use cat to write to bind-mounted file (works where cp fails)
    cat /usr/local/share/mikhmon/config.example.php > /var/www/html/include/config.php
    # chown only if we can (may fail due to user namespace mapping)
    chown mikhmon:www-data /var/www/html/include/config.php 2>/dev/null || true
fi

exec /usr/bin/supervisord -c /etc/supervisor/conf.d/supervisord.conf