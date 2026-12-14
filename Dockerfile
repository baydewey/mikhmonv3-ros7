FROM php:8.3-fpm-alpine

# Install nginx, supervisor, and PHP extensions
RUN apk add --no-cache \
    nginx \
    supervisor \
    php83-fpm \
    php83-mysqli \
    php83-pdo_mysql \
    php83-curl \
    php83-json \
    php83-mbstring \
    php83-xml \
    php83-openssl \
    php83-zip \
    php83-gd \
    php83-session \
    php83-opcache \
    && rm -rf /var/cache/apk/*

# Create mikhmon user (UID 1000)
RUN adduser -D -u 1000 -G www-data mikhmon

# Create ALL required directories with correct ownership
RUN mkdir -p \
    /var/www/html \
    /var/log/nginx \
    /var/log/php-fpm \
    /var/lib/nginx/logs \
    /var/lib/nginx/cache \
    /var/cache/nginx/client_temp \
    /var/cache/nginx/proxy_temp \
    /var/cache/nginx/fastcgi_temp \
    /var/cache/nginx/uwsgi_temp \
    /var/cache/nginx/scgi_temp \
    /run/nginx \
    /var/lib/php/sessions \
    /var/lib/php/wsdlcache \
    /run/php-fpm \
    && chown -R mikhmon:www-data \
    /var/www/html \
    /var/log/nginx \
    /var/log/php-fpm \
    /var/lib/nginx \
    /var/cache/nginx \
    /run/nginx \
    /var/lib/php/sessions \
    /var/lib/php/wsdlcache \
    /run/php-fpm

# Copy application source (excludes config.php via .dockerignore)
COPY . /var/www/html/

# Copy nginx config
COPY nginx.conf /etc/nginx/nginx.conf
COPY default.conf /etc/nginx/http.d/default.conf

# Copy supervisor config
COPY supervisord.conf /etc/supervisor/conf.d/supervisord.conf

# Copy php-fpm config
COPY php-fpm.conf /usr/local/etc/php-fpm.conf
COPY www.conf /usr/local/etc/php-fpm.d/www.conf

# Copy config template to safe location (not overwritten by bind mount)
COPY include/config.example.php /usr/local/share/mikhmon/config.example.php

# Copy entrypoint script
COPY entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

# Fix permissions (redundant but safe)
RUN chown -R mikhmon:www-data /var/www/html

EXPOSE 8080

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]