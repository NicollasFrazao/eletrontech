# The production image of the public demo (ADR 0016). Build it from the repository root:
#   docker build -f docker/production/Dockerfile -t eletrontech:production .
# The development image (docker/php/Dockerfile) and docker-compose.yml are not built from this file.

# PHP 8.4 under FrankenPHP with the extensions the application needs at runtime: pdo_mysql for MySQL,
# intl/bcmath for formatting and decimal maths, pcntl for the queue worker, gd to re-encode profile
# pictures, zip for the folder archives and opcache. No pcov and no composer: they are dev tools.
FROM dunglas/frankenphp:1-php8.4 AS php

RUN install-php-extensions pdo_mysql intl bcmath pcntl gd zip opcache \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

WORKDIR /app

# Composer dependencies without the dev ones. The autoloader is dumped once the code is in, so its
# post-autoload-dump scripts (package:discover, filament:upgrade) see the whole application and publish
# Filament's assets into public/.
FROM php AS vendor

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --no-progress --prefer-dist
COPY . .
# .dockerignore leaves storage/ out, and the artisan commands of post-autoload-dump need its cache
# paths (the view compiler refuses to start without storage/framework/views).
RUN mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views \
        storage/logs bootstrap/cache \
    && composer dump-autoload --no-dev --classmap-authoritative --no-interaction

# Vite's build. Tailwind reads the Blade views of vendor/ too, so the stage starts from the vendor one.
FROM node:22-bookworm-slim AS assets

WORKDIR /app
COPY package.json package-lock.json .npmrc ./
RUN npm ci --no-audit --no-fund
COPY --from=vendor /app ./
RUN npm run build

FROM php AS runtime

# The code belongs to root and only storage/ and bootstrap/cache/ are writable by the user that runs
# PHP, so a flaw in the application cannot rewrite the application.
# php.ini-production caps uploads at 2M and posts at 8M, below the 10 MiB a file may have
# (StorageLimit::MAX_FILE_BYTES); without raising them PHP drops such a file before validation runs.
ARG APP_UID=10001

RUN useradd --uid "${APP_UID}" --user-group --no-create-home --shell /usr/sbin/nologin eletrontech \
    && printf '%s\n' 'opcache.validate_timestamps=0' 'opcache.memory_consumption=192' \
        'opcache.max_accelerated_files=20000' 'expose_php=Off' \
        'upload_max_filesize=10M' 'post_max_size=12M' > "$PHP_INI_DIR/conf.d/zz-production.ini"

COPY --from=vendor /app /app
COPY --from=assets /app/public/build /app/public/build
COPY --chmod=0755 docker/production/entrypoint.sh /usr/local/bin/eletrontech-entrypoint

RUN mkdir -p storage/app/private storage/app/public storage/framework/cache/data \
        storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chown -R eletrontech:eletrontech storage bootstrap/cache /config/caddy /data/caddy

USER eletrontech

EXPOSE 8080

ENTRYPOINT ["eletrontech-entrypoint"]
CMD ["frankenphp", "php-server", "--listen", ":8080", "--root", "/app/public"]
