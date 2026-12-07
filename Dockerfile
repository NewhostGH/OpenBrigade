# ──────────────────────────────────────────────
# OpenBrigade – Multi-stage build
# Composer deps → PHP 8.4 FPM + Nginx
# ──────────────────────────────────────────────

# ── Stage 1: Composer dependencies ────────────
# On the PHP of the runtime image (composer:2 follows the newest PHP).
FROM php:8.4-cli-alpine AS vendor
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
RUN apk add --no-cache git unzip \
    && echo 'memory_limit = -1' > /usr/local/etc/php/conf.d/build.ini
ENV COMPOSER_ALLOW_SUPERUSER=1

WORKDIR /app

# Build-time flag ONLY (controls --dev / --no-dev)
ARG BUILD_ENV=production
ARG COMPOSER_DISABLE_TLS=0
ENV COMPOSER_DISABLE_TLS=${COMPOSER_DISABLE_TLS}
RUN echo "Composer TLS disabled: $COMPOSER_DISABLE_TLS"
RUN echo "Build environment: $BUILD_ENV"

COPY composer.json composer.lock ./

RUN if [ "$BUILD_ENV" = "development" ]; then \
        echo "Installing DEV dependencies"; \
        composer install \
            --no-interaction \
            --no-progress \
            --no-scripts \
            --optimize-autoloader \
            --ignore-platform-reqs; \
    else \
        echo "Installing PROD dependencies"; \
        composer install \
            --no-dev \
            --no-interaction \
            --no-progress \
            --no-scripts \
            --optimize-autoloader \
            --ignore-platform-reqs; \
    fi

# PDF engine fonts (tc-lib-pdf-font): generated once into vendor/, ~13 s. The converter loads
# vendor/autoload.php, which requires app/helpers.php (composer.json autoload.files).
COPY app/helpers.php app/helpers.php
RUN php vendor/tecnickcom/tc-lib-pdf-font/util/build_fonts.php > /tmp/fonts.log 2>&1 \
    || { tail -40 /tmp/fonts.log; exit 1; }

RUN echo "Installed Composer packages:" && composer show -i

# ── Stage 1b: Frontend assets (Vite) ──────────
FROM node:22-bookworm-slim AS frontend

WORKDIR /app

ARG NODE_TLS_REJECT_UNAUTHORIZED=1
ENV NODE_TLS_REJECT_UNAUTHORIZED=${NODE_TLS_REJECT_UNAUTHORIZED}

COPY package.json package-lock.json ./
COPY vite.config.js ./
COPY resources ./resources

RUN if [ "$NODE_TLS_REJECT_UNAUTHORIZED" = "0" ]; then npm config set strict-ssl false; else npm config set strict-ssl true; fi
RUN npm ci
RUN npm run build

# ── Stage 2: Runtime image ─────────────────────
# The development stack bind-mounts the sources over /var/www/html (docker-compose.yml).
FROM php:8.4-fpm AS runtime

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        bash \
        nginx \
        default-mysql-client \
        libzip-dev \
        libpng-dev \
        libjpeg62-turbo-dev \
        libfreetype6-dev \
        libldap2-dev \
        libonig-dev \
        libicu-dev \
    && docker-php-ext-configure gd \
        --with-freetype \
        --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" \
        mysqli \
        pdo \
        pdo_mysql \
        mbstring \
        gd \
        zip \
        ldap \
        intl \
        opcache \
    && rm -rf /var/lib/apt/lists/*

# PHP config
COPY docker/php.ini /usr/local/etc/php/conf.d/openbrigade.ini

# PHP-FPM pool size (map proxy: one worker per tile in flight)
ENV PHP_FPM_MAX_CHILDREN=20
COPY docker/php-fpm-pool.conf /usr/local/etc/php-fpm.d/zz-openbrigade.conf

# Nginx config
COPY docker/nginx.conf /etc/nginx/nginx.conf

WORKDIR /var/www/html

# Copy dependencies first (better caching)
COPY --from=vendor /app/vendor ./vendor

# Keep a backup outside /var/www/html so bind mounts do not hide it.
RUN mkdir -p /opt/bootstrap/vendor \
    && cp -a ./vendor/. /opt/bootstrap/vendor/

# The lock the cached vendor/ was installed from: start.sh compares it with the
# bind-mounted composer.lock to refresh a stale vendor/ after an upgrade.
COPY --from=vendor /app/composer.lock /opt/bootstrap/composer.lock

# Copy built frontend assets
COPY --from=frontend /app/public/build ./public/build

# Keep a backup outside /var/www/html so bind mounts do not hide it.
RUN mkdir -p /opt/bootstrap/public-build \
    && cp -a ./public/build/. /opt/bootstrap/public-build/

# Permissions (image-level defaults; runtime volumes are reinforced in start.sh)
# /var/www/.config + .cache: www-data's home must be writable for CLI tools
# run as that user (psysh/tinker keeps its config under ~/.config/psysh).
RUN mkdir -p \
        storage/logs \
        storage/framework \
        storage/app/public/uploads \
        bootstrap/cache \
        /var/www/.config \
        /var/www/.cache \
    && chown -R www-data:www-data storage bootstrap/cache /var/www/.config /var/www/.cache \
    && chmod -R 775 storage bootstrap/cache

EXPOSE 80

COPY docker/start.sh /usr/local/bin/start.sh
RUN chmod +x /usr/local/bin/start.sh

CMD ["/usr/local/bin/start.sh"]

# ── Stage 3: Release image ─────────────────────
# Self-contained: the application inside, no bind mount (docs/admin/installation.md, Docker).
# Built by the release workflow: docker build --target production.
FROM runtime AS production

COPY --chown=www-data:www-data . /var/www/html
RUN mkdir -p plugins storage/app/public/uploads storage/framework/cache storage/framework/sessions \
        storage/framework/views storage/logs \
    && ln -sfn ../storage/app/public public/storage \
    && chown -R www-data:www-data plugins storage bootstrap/cache \
    && rm -rf /opt/bootstrap
