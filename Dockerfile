FROM php:8.3-fpm-alpine

# Create user with UID 1000 (matching host user wai)
RUN addgroup -g 1000 -S mikhmon && \
    adduser -u 1000 -S -G mikhmon -s /bin/sh -h /var/www/html mikhmon

# Install nginx, supervisor, and required PHP extensions
RUN apk add --no-cache \
    nginx \
    supervisor \
    php83-session \
    php83-mysqli \
    php83-pdo_mysql \
    php83-gd \
    php83-mbstring \
    php83-xml \
    php83-curl \
    php83-zip \
    php83-opcache \
    php83-json \
    php83-phar \
    php83-openssl \
    php83-dom \
    php83-simplexml \
    php83-tokenizer \
    php83-fileinfo \
    php83-iconv \
    php83-ctype

# Configure PHP
COPY conf/php.ini /usr/local/etc/php/conf.d/mikhmon.ini
COPY conf/www.conf /usr/local/etc/php-fpm.d/www.conf

# Configure nginx
COPY conf/default.conf /etc/nginx/http.d/default.conf
COPY conf/nginx.conf /etc/nginx/nginx.conf

# Configure supervisor
COPY conf/supervisord.conf /etc/supervisor/conf.d/supervisord.conf

# Create required directories with correct ownership
RUN mkdir -p \
    /var/cache/nginx/client_temp \
    /var/cache/nginx/proxy_temp \
    /var/cache/nginx/fastcgi_temp \
    /var/cache/nginx/uwsgi_temp \
    /var/cache/nginx/scgi_temp \
    /var/log/nginx \
    /var/log/php-fpm \
    /usr/local/var/log \
    /var/lib/nginx/logs \
    /var/lib/php/sessions \
    /var/lib/php/wsdlcache \
    /run/nginx \
    /run/php \
    /var/www/html && \
    chown -R mikhmon:mikhmon \
    /var/cache/nginx \
    /var/log/nginx \
    /var/log/php-fpm \
    /usr/local/var/log \
    /var/lib/nginx \
    /var/lib/php \
    /run/nginx \
    /run/php \
    /var/www/html

# Working directory
WORKDIR /var/www/html

# Expose ports
EXPOSE 8080

# Health check
HEALTHCHECK --interval=30s --timeout=10s --start-period=15s --retries=3 \
    CMD nginx -t && curl -fsS http://127.0.0.1:8080/health || exit 1

# Run supervisor as root (it will drop privileges to mikhmon)
CMD ["/usr/bin/supervisord", "-c", "/etc/supervisor/conf.d/supervisord.conf"]