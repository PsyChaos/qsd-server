# QSD Server Dockerfile
# Multi-stage build for optimized production image

# Stage 1: Builder
FROM php:8.2-cli AS builder

# Install system dependencies
RUN apt-get update && apt-get install -y \
    git \
    unzip \
    libcurl4-openssl-dev \
    libssl-dev \
    && rm -rf /var/lib/apt/lists/*

# Install Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Copy QSD core library (local dependency) to parent directory
# This is needed because composer.json references "../qsd"
COPY qsd/ /qsd/

# Set working directory for app
WORKDIR /app

# Copy composer files
COPY qsd-server/composer.json qsd-server/composer.lock ./

# Install PHP dependencies
RUN composer install --no-dev --no-scripts --no-interaction --optimize-autoloader

# Copy application files
COPY qsd-server/ .

# Run composer dump-autoload
RUN composer dump-autoload --optimize

# Stage 2: Swoole Runtime
FROM php:8.2-cli AS swoole

# Install system dependencies for Swoole
RUN apt-get update && apt-get install -y \
    libcurl4-openssl-dev \
    libssl-dev \
    && rm -rf /var/lib/apt/lists/*

# Install Swoole extension
RUN pecl install swoole && \
    docker-php-ext-enable swoole

# Stage 3: Production
FROM php:8.2-cli AS production

# Install runtime dependencies
RUN apt-get update && apt-get install -y \
    libcurl4 \
    libssl3 \
    && rm -rf /var/lib/apt/lists/*

# Copy Swoole extension from swoole stage
COPY --from=swoole /usr/local/lib/php/extensions/ /usr/local/lib/php/extensions/
COPY --from=swoole /usr/local/etc/php/conf.d/docker-php-ext-swoole.ini /usr/local/etc/php/conf.d/

# Create app user
RUN useradd -m -s /bin/bash qsd && \
    mkdir -p /app /var/log/qsd && \
    chown -R qsd:qsd /app /var/log/qsd

# Set working directory
WORKDIR /app

# Copy QSD core library from builder (needed for symlink resolution)
COPY --from=builder --chown=qsd:qsd /qsd /qsd

# Copy application from builder
COPY --from=builder --chown=qsd:qsd /app .

# Switch to app user
USER qsd

# Expose ports
EXPOSE 8000 9000

# Health check
HEALTHCHECK --interval=30s --timeout=3s --start-period=5s --retries=3 \
    CMD php -r "echo 'ok';" || exit 1

# Default command (can be overridden)
CMD ["php", "-S", "0.0.0.0:8000", "-t", "public", "public/router.php"]
