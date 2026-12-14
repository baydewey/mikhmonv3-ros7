#!/bin/sh
# Entrypoint: create config.php from example if not exists
if [ ! -f /var/www/html/include/config.php ]; then
    echo "Creating config.php from config.example.php..."
    cp /var/www/html/include/config.example.php /var/www/html/include/config.php
    chown mikhmon:www-data /var/www/html/include/config.php
fi

exec /usr/bin/supervisord -c /etc/supervisor/conf.d/supervisord.conf