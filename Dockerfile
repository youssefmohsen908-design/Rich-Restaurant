# syntax=docker/dockerfile:1.7
#
# Rich Café & Restaurant - production image.
#   target "app"  : PHP-FPM (also used for the queue worker and the scheduler)
#   target "web"  : Nginx serving static files and proxying PHP to the app container
# Build:  docker build --target app -t rich-app .   |   docker build --target web -t rich-web .
ARG PHP_VERSION=8.3

# ---------- 1. Frontend assets (Vite) ----------
# Same layout as the repository: frontend/ builds into ../backend/public/build
FROM node:22-alpine AS assets
WORKDIR /build/frontend
COPY frontend/package.json frontend/package-lock.json ./
RUN npm ci
COPY frontend/vite.config.js ./
COPY frontend/resources ./resources
COPY backend/resources/views /build/backend/resources/views
RUN mkdir -p /build/backend/public && npm run build

# ---------- 2. PHP dependencies (no dev packages) ----------
FROM composer:2 AS vendor
WORKDIR /app
COPY backend/composer.json backend/composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction
COPY backend/app ./app
COPY backend/bootstrap ./bootstrap
COPY backend/config ./config
COPY database ./database
COPY backend/routes ./routes
RUN composer dump-autoload --no-dev --optimize --classmap-authoritative --no-scripts

# ---------- 3. Nginx (static files + reverse proxy to PHP-FPM) ----------
FROM nginx:1.27-alpine AS web
COPY docker/nginx.conf /etc/nginx/conf.d/default.conf
COPY docker/fastcgi-rich.conf /etc/nginx/rich-fastcgi.conf
COPY docker/rate-limit-allowlist.conf /etc/nginx/rich-allowlist.conf
COPY backend/public /var/www/html/public
COPY --from=assets /build/backend/public/build /var/www/html/public/build
# Uploaded product/banner images live in a volume shared with the app container.
RUN rm -rf /var/www/html/public/storage && ln -s /var/www/html/storage/app/public /var/www/html/public/storage
HEALTHCHECK --interval=15s --timeout=3s --retries=5 CMD wget -qO- http://127.0.0.1/nginx-health >/dev/null || exit 1

# ---------- 4. Application (PHP-FPM) - default target ----------
FROM php:${PHP_VERSION}-fpm-alpine AS app
COPY --from=ghcr.io/mlocati/php-extension-installer:latest /usr/bin/install-php-extensions /usr/local/bin/
RUN apk add --no-cache tini su-exec curl \
 && install-php-extensions pdo_pgsql intl bcmath opcache pcntl gd exif zip redis

WORKDIR /var/www/html
COPY docker/php.ini /usr/local/etc/php/conf.d/zz-rich.ini
COPY docker/fpm-pool.conf /usr/local/etc/php-fpm.d/zz-rich.conf
COPY docker/entrypoint.sh /usr/local/bin/rich-entrypoint

# The Laravel app (backend/) becomes the web root of the image; database/ is copied from the repository root (backend/database is a mirror, excluded by .dockerignore).
COPY backend/ .
COPY database ./database
COPY --from=vendor /app/vendor ./vendor
COPY --from=assets /build/backend/public/build ./public/build

RUN chmod +x /usr/local/bin/rich-entrypoint \
 && rm -rf node_modules .env tests \
 && mkdir -p storage/app/public storage/app/private/receipts storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
 && APP_KEY=base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA= php artisan package:discover --ansi \
 && chown -R www-data:www-data storage bootstrap/cache

HEALTHCHECK --interval=15s --timeout=5s --start-period=90s --retries=10 CMD test -f /var/www/html/bootstrap/cache/config.php || exit 1
ENTRYPOINT ["/sbin/tini", "--", "rich-entrypoint"]
CMD ["php-fpm"]
