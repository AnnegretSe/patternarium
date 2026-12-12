# Patternarium: one image for the web app and the queue worker (compose.yaml).
# Everything the app needs at runtime is inside: no CDN, no external requests.

# --- Assets (Tailwind, Alpine helpers, pdf.js, fonts) ---------------------------------
FROM node:22-bookworm-slim AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --ignore-scripts
COPY vite.config.js ./
COPY scripts ./scripts
COPY resources ./resources
# Tailwind scans the Blade views; app/ holds classes built in PHP (e.g. grid sizes).
COPY app ./app
RUN npm run build

# --- PHP dependencies -------------------------------------------------------------------
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --ignore-platform-reqs
COPY . .
RUN composer dump-autoload --optimize --classmap-authoritative --no-dev --no-scripts

# --- Runtime --------------------------------------------------------------------------
FROM php:8.4-apache-bookworm

COPY --from=mlocati/php-extension-installer:2 /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions intl imagick pdo_sqlite opcache zip \
    && apt-get update \
    && apt-get install -y --no-install-recommends ghostscript \
    && rm -rf /var/lib/apt/lists/*

# Release 3: ImageMagick renders plotter motifs. The app only ever hands it sanitised SVGs
# (App\Thumbnails\SvgSanitizer); as a second fence, ImageMagick itself may not fetch URLs
# or read files through indirect coders.
RUN for policy in /etc/ImageMagick-*/policy.xml; do \
        [ -f "$policy" ] || continue; \
        sed -i 's#</policymap>#  <policy domain="coder" rights="none" pattern="{URL,HTTP,HTTPS,FTP,MSL,TEXT,EPHEMERAL}" />\n  <policy domain="path" rights="none" pattern="@*" />\n</policymap>#' "$policy"; \
    done

RUN a2enmod rewrite \
    && rm /etc/apache2/sites-enabled/000-default.conf \
    && sed -i 's/^Listen 80$//' /etc/apache2/ports.conf
COPY docker/apache/site.conf /etc/apache2/sites-enabled/patternarium.conf
COPY docker/php/uploads.ini "$PHP_INI_DIR/conf.d/uploads.ini"
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && printf 'memory_limit = 1024M\nexpose_php = Off\n' > "$PHP_INI_DIR/conf.d/patternarium.ini"

WORKDIR /var/www/html
COPY --chown=www-data:www-data . .
COPY --from=vendor --chown=www-data:www-data /app/vendor ./vendor
COPY --from=assets --chown=www-data:www-data /app/public/build ./public/build
COPY --from=assets --chown=www-data:www-data /app/public/vendor/pdfjs ./public/vendor/pdfjs
COPY docker/entrypoint.sh /usr/local/bin/patternarium

RUN mkdir -p /data storage/app storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && php artisan package:discover --ansi \
    && chown -R www-data:www-data /data storage bootstrap/cache /var/run/apache2 /var/log/apache2 /var/lock/apache2

ENV APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    DB_CONNECTION=sqlite \
    DB_DATABASE=/data/database.sqlite \
    DB_JOURNAL_MODE=wal \
    DB_BUSY_TIMEOUT=5000 \
    SESSION_DRIVER=database \
    CACHE_STORE=database \
    QUEUE_CONNECTION=database

USER www-data
EXPOSE 8080
VOLUME ["/var/www/html/storage/app", "/data"]
ENTRYPOINT ["patternarium"]
CMD ["app"]
