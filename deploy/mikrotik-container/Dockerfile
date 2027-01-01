# Ultra-lean ARM64 image for MikroTik hAP ax3 (1 GB RAM, RouterOS 7 /container)
# Build from project root:
#   docker buildx build --platform linux/arm64 -f deploy/mikrotik-container/Dockerfile -t dwifi-hapax3:latest --output type=docker,dest=dwifi-hapax3-arm64.tar .

FROM php:8.2-fpm-alpine

RUN apk add --no-cache \
        nginx \
        supervisor \
        sqlite \
        sqlite-dev \
        libpng-dev \
        libjpeg-turbo-dev \
        freetype-dev \
        libzip-dev \
        oniguruma-dev \
        icu-dev \
        bash \
        curl \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) \
        pdo_sqlite \
        bcmath \
        gd \
        zip \
        opcache \
        mbstring \
    && rm -rf /var/cache/apk/*

# Composer (copied from official image)
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Tune PHP & OPcache for low-RAM ARM64 router container
RUN { \
      echo "opcache.enable=1"; \
      echo "opcache.enable_cli=1"; \
      echo "opcache.memory_consumption=32"; \
      echo "opcache.interned_strings_buffer=8"; \
      echo "opcache.max_accelerated_files=10000"; \
      echo "opcache.validate_timestamps=0"; \
      echo "memory_limit=128M"; \
      echo "max_execution_time=120"; \
      echo "upload_max_filesize=6M"; \
      echo "post_max_size=8M"; \
      echo "expose_php=Off"; \
    } > /usr/local/etc/php/conf.d/dwifi.ini

# Tune PHP-FPM ondemand so idle workers free RAM immediately
RUN { \
      echo "[www]"; \
      echo "user = www-data"; \
      echo "group = www-data"; \
      echo "listen = 127.0.0.1:9000"; \
      echo "pm = ondemand"; \
      echo "pm.max_children = 4"; \
      echo "pm.process_idle_timeout = 20s"; \
      echo "pm.max_requests = 200"; \
    } > /usr/local/etc/php-fpm.d/zz-dwifi.conf

WORKDIR /var/www/dwifi

# Copy application source
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction

COPY . .

# Remove local dev artifacts if present
RUN rm -f .env database/database.sqlite \
    && composer dump-autoload --optimize --no-dev \
    && mkdir -p /run/nginx /var/log/supervisor /data \
    && chown -R www-data:www-data /var/www/dwifi/storage /var/www/dwifi/bootstrap/cache

COPY deploy/mikrotik-container/nginx.conf /etc/nginx/http.d/default.conf
COPY deploy/mikrotik-container/supervisord.conf /etc/supervisor/conf.d/dwifi.conf
COPY deploy/mikrotik-container/entrypoint.sh /usr/local/bin/dwifi-entrypoint.sh
RUN chmod +x /usr/local/bin/dwifi-entrypoint.sh \
    && { \
      echo "[www]"; \
      echo "user = www-data"; \
      echo "group = www-data"; \
      echo "listen = 127.0.0.1:9000"; \
      echo "access.log = /dev/null"; \
      echo "pm = dynamic"; \
      echo "pm.max_children = 4"; \
      echo "pm.start_servers = 2"; \
      echo "pm.min_spare_servers = 2"; \
      echo "pm.max_spare_servers = 3"; \
      echo "pm.max_requests = 400"; \
    } > /usr/local/etc/php-fpm.d/zz-dwifi.conf

EXPOSE 80

VOLUME ["/data"]

ENTRYPOINT ["/usr/local/bin/dwifi-entrypoint.sh"]
