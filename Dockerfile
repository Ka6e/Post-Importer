FROM php:8.3-cli-alpine

RUN apk add --no-cache \
        unzip \
        icu-dev \
        libzip-dev \
        postgresql-dev \
        bash \
    && docker-php-ext-install \
        intl \
        pdo_pgsql \
        zip

RUN echo "memory_limit=10G" > /usr/local/etc/php/conf.d/memory-limit.ini

WORKDIR /var/www/html
COPY . .

COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

RUN composer install --no-dev --no-scripts --optimize-autoloader \
    && php bin/console cache:clear --no-warmup || true

CMD ["php", "bin/console", "import-posts"]
