FROM composer:2.8 AS composer
FROM php:8.2-apache
RUN apt-get update && apt-get install -y --no-install-recommends libicu-dev libzip-dev unzip curl \
    && docker-php-ext-install pdo_mysql intl zip opcache \
    && rm -rf /var/lib/apt/lists/*
COPY --from=composer /usr/bin/composer /usr/local/bin/composer
RUN apt-get update && apt-get install -y --no-install-recommends libcurl4-openssl-dev \
    && docker-php-ext-install curl && rm -rf /var/lib/apt/lists/*
WORKDIR /var/www/html
ENV APP_ENV=prod APP_DEBUG=0
COPY composer.json composer.lock symfony.lock ./
RUN composer install --no-dev --no-scripts --no-interaction --prefer-dist --no-autoloader
COPY . .
RUN composer dump-autoload --no-dev --no-scripts --classmap-authoritative \
    && mkdir -p var && chown -R www-data:www-data var \
    && a2enmod rewrite
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
COPY docker/entrypoint.sh /usr/local/bin/emc-entrypoint
RUN sed -i 's/\r$//' /usr/local/bin/emc-entrypoint && chmod +x /usr/local/bin/emc-entrypoint
ENTRYPOINT ["emc-entrypoint"]
