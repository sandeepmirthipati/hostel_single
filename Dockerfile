# =========================================================================
# Stage 1: Build Vite Frontend Assets (CSS, JS, Self-Hosted Fonts)
# =========================================================================
FROM node:22-alpine AS frontend

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci

COPY vite.config.js ./
COPY resources ./resources
RUN npm run build

# =========================================================================
# Stage 2: Production PHP 8.2-FPM + Nginx Runtime for Render
# =========================================================================
FROM php:8.2-fpm-bookworm

WORKDIR /var/www/html

# Install system dependencies, Nginx, and PHP extensions (PostgreSQL + SQLite + Laravel 12)
RUN apt-get update && apt-get install -y --no-install-recommends \
    ca-certificates \
    nginx \
    gettext-base \
    git \
    unzip \
    libpq-dev \
    libsqlite3-dev \
    libzip-dev \
    libicu-dev \
    libonig-dev \
    && docker-php-ext-install -j"$(nproc)" \
        pdo \
        pdo_pgsql \
        pgsql \
        pdo_sqlite \
        pdo_mysql \
        mbstring \
        zip \
        intl \
        bcmath \
        opcache \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Install Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Copy application source
COPY . .

# Remove any local Vite HMR hot file
RUN rm -f /var/www/html/public/hot

# Install production PHP dependencies
RUN composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist

# Copy compiled Vite assets from Stage 1
COPY --from=frontend /app/public/build /var/www/html/public/build

# Configure Nginx & entrypoint
COPY docker/nginx.conf /etc/nginx/templates/default.conf.template
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh \
    && chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache \
    && chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

EXPOSE 10000

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
