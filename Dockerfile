FROM php:8.2-fpm-bookworm

# Install system dependencies, nginx, envsubst (gettext-base), CA certs for TiDB TLS
RUN apt-get update && apt-get install -y --no-install-recommends \
    nginx \
    gettext-base \
    ca-certificates \
    curl \
    git \
    unzip \
    libzip-dev \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    libxml2-dev \
    libonig-dev \
    libicu-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) \
        pdo_mysql \
        mbstring \
        xml \
        zip \
        gd \
        bcmath \
        intl \
        opcache \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Install Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# PHP production & AI timeout settings (Groq parser can take up to 60s + retries)
RUN { \
        echo "memory_limit=256M"; \
        echo "max_execution_time=120"; \
        echo "max_input_time=120"; \
        echo "upload_max_filesize=20M"; \
        echo "post_max_size=20M"; \
        echo "expose_php=Off"; \
        echo "opcache.enable=1"; \
        echo "opcache.memory_consumption=128"; \
        echo "opcache.max_accelerated_files=10000"; \
        echo "opcache.validate_timestamps=0"; \
    } > /usr/local/etc/php/conf.d/app.ini

# Tune PHP-FPM for 512MB RAM (Render Free tier)
RUN { \
        echo "[www]"; \
        echo "pm = ondemand"; \
        echo "pm.max_children = 8"; \
        echo "pm.process_idle_timeout = 10s"; \
        echo "pm.max_requests = 200"; \
    } > /usr/local/etc/php-fpm.d/zz-app.conf

WORKDIR /var/www/html

# Copy composer files first for better Docker layer caching
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --no-scripts --no-autoloader

# Copy application source
COPY . .

# Finish Composer autoload & package discovery
RUN composer dump-autoload --optimize --no-dev --classmap-authoritative \
    && php artisan package:discover --ansi

# Remove default Nginx site & copy template
RUN rm -f /etc/nginx/sites-enabled/default /etc/nginx/conf.d/default.conf
COPY docker/nginx.conf.template /etc/nginx/templates/default.conf.template

# Copy startup script and normalize line endings (safe for Windows git checkouts)
COPY docker/start.sh /usr/local/bin/start.sh
RUN sed -i 's/\r$//' /usr/local/bin/start.sh && chmod +x /usr/local/bin/start.sh

# Ensure Laravel writable directories exist
RUN mkdir -p storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

ENV PORT=10000
EXPOSE 10000

CMD ["/usr/local/bin/start.sh"]
