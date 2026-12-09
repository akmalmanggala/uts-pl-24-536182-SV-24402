# ---------------------------------------------------------
# Backend Dockerfile using FrankenPHP (Locked Alpine + Non-Root)
# ---------------------------------------------------------
FROM dunglas/frankenphp:1.4-php8.3-alpine

# Set environment
ENV SERVER_NAME=":8000"
ENV COMPOSER_ALLOW_SUPERUSER=1
ENV XDG_DATA_HOME=/tmp/caddy/data
ENV XDG_CONFIG_HOME=/tmp/caddy/config

# Install curl for healthcheck probe & required PHP extensions
RUN apk add --no-cache curl && \
    install-php-extensions pdo_mysql bcmath pcntl opcache && \
    addgroup -g 10001 -S appgroup && \
    adduser -u 10001 -S appuser -G appgroup

# Install composer from version-pinned official image
COPY --from=composer:2.7 /usr/bin/composer /usr/bin/composer

WORKDIR /app

# Layer Caching: Copy composer definitions with non-root ownership
COPY --chown=appuser:appgroup composer.json composer.lock* ./

# Install production dependencies (no dev, optimize autoloader)
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --ignore-platform-reqs

# Copy application code with non-root ownership
COPY --chown=appuser:appgroup . .

# Generate optimized autoload and discover packages, then remove composer binary
RUN composer dump-autoload --optimize --no-dev && \
    rm -f /usr/bin/composer

# Copy custom Caddyfile and entrypoint script
COPY --chown=appuser:appgroup Caddyfile /etc/caddy/Caddyfile
COPY --chown=appuser:appgroup docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/docker-entrypoint.sh && \
    chmod +x /usr/local/bin/docker-entrypoint.sh && \
    mkdir -p /app/storage/framework/cache/data \
             /app/storage/framework/sessions \
             /app/storage/framework/views \
             /app/storage/logs \
             /app/bootstrap/cache \
             /tmp/caddy/data \
             /tmp/caddy/config && \
    chown -R appuser:appgroup /app /tmp/caddy && \
    chmod -R 755 /app/storage /app/bootstrap/cache

USER appuser

EXPOSE 8000

ENTRYPOINT ["docker-entrypoint.sh"]
CMD ["frankenphp", "run", "--config", "/etc/caddy/Caddyfile"]
