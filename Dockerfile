FROM php:8.6-apache AS base

# Security fixes published since the base image.
RUN apt-get update \
    && apt-get upgrade -y \
    && apt-get install -y --no-install-recommends git unzip libjpeg-dev libonig-dev libpng-dev libpq-dev libwebp-dev \
    && docker-php-ext-configure gd --with-jpeg --with-webp \
    && docker-php-ext-install bcmath gd mbstring pdo_pgsql \
    && rm -rf /var/lib/apt/lists/*

# Only for the journal (see README.md).
ARG JOURNAL=0
RUN --mount=type=bind,from=ghcr.io/php/pie:bin,source=/pie,target=/usr/local/bin/pie \
    if [ "$JOURNAL" = 1 ]; then \
        apt-get update \
        && apt-get install -y --no-install-recommends libssl-dev \
        && pie install --no-interaction --no-cache mongodb/mongodb-extension \
        && rm -rf /var/lib/apt/lists/*; \
    fi

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

ENV COMPOSER_HOME=/tmp/composer
WORKDIR /app

# ----------------------------------------------------------------- development
FROM base AS dev

# The user of the host has no home in the container, and tinker writes in it.
ENV HOME=/tmp

EXPOSE 8000
CMD ["php", "artisan", "serve", "--host=0.0.0.0"]

# ------------------------------------------------------------------ production
FROM base AS prod

RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && a2enmod rewrite \
    && sed -ri 's!/var/www/html!/app/public!g' /etc/apache2/sites-available/000-default.conf \
    && sed -ri 's!/var/www/!/app/public!g' /etc/apache2/apache2.conf

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist

COPY . .
RUN composer dump-autoload --no-dev --optimize \
    && chown -R www-data:www-data storage bootstrap/cache

# The configuration is cached at start: it depends on the environment.
CMD ["sh", "-c", "su -s /bin/sh www-data -c 'php artisan optimize' && exec apache2-foreground"]
