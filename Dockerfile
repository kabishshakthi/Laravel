FROM php:8.3-fpm-alpine

# Install system dependencies
RUN apk add --no-cache \
    git \
    curl \
    unzip \
    zip \
    libpng-dev \
    oniguruma-dev \
    libxml2-dev \
    libzip-dev \
    sqlite \
    sqlite-dev \
    linux-headers \
    && docker-php-ext-install pdo_mysql pdo_sqlite mbstring exif pcntl bcmath gd zip

# Install Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Copy application files
COPY . .

# Install PHP dependencies
RUN composer install --no-interaction --prefer-dist --optimize-autoloader

# Set permissions for Laravel
RUN chown -R www-data:www-data storage bootstrap/cache

# Configure SQLite database so the container runs self-contained
ENV DB_CONNECTION=sqlite
ENV DB_DATABASE=/var/www/html/database/database.sqlite
RUN if [ -f .env ]; then \
      sed -i 's/\r$//' .env && \
      sed -i 's|^DB_CONNECTION=.*|DB_CONNECTION=sqlite|' .env && \
      sed -i 's|^DB_DATABASE=.*|DB_DATABASE=/var/www/html/database/database.sqlite|' .env; \
    fi \
    && touch /var/www/html/database/database.sqlite \
    && chown www-data:www-data /var/www/html/database/database.sqlite \
    && php artisan config:clear \
    && php artisan migrate --force

# Install Atatus PHP Agent 1.18.5 (musl build)
ARG ATATUS_APP_NAME="laravel2_10-docker"
COPY atatus-php-1.18.5-x64-musl.tar.gz /tmp/atatus-php.tar.gz
RUN mkdir -p /tmp/atatus-php \
    && tar -xzf /tmp/atatus-php.tar.gz -C /tmp/atatus-php --strip-components=1 \
    && cd /tmp/atatus-php \
    && ATATUS_APP_NAME="${ATATUS_APP_NAME}" sh ./install.sh \
    && rm -rf /tmp/atatus-php /tmp/atatus-php.tar.gz

EXPOSE 8000

CMD ["sh", "-c", "if [ -n \"$ATATUS_LICENSE_KEY\" ]; then sed -i \"s|^atatus.license_key.*|atatus.license_key = \\\"$ATATUS_LICENSE_KEY\\\"|\" /usr/local/etc/php/conf.d/atatus.ini; fi && atatus-php-collector --config=/etc/atatus/atatus-php-collector.yml >/var/log/atatus/collector.log 2>&1 & php artisan serve --host=0.0.0.0 --port=8000"]