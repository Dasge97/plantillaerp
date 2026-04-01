FROM composer:2 AS vendor

WORKDIR /app

COPY composer.json composer.lock symfony.lock ./
RUN composer install --no-dev --prefer-dist --no-interaction --no-scripts

COPY . .

RUN APP_ENV=prod \
    APP_SECRET=build-time-secret \
    DATABASE_URL='postgresql://plantillaerp:plantillaerp@database:5432/plantillaerp?serverVersion=16&charset=utf8' \
    composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction --no-scripts

FROM php:8.4-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends libicu-dev libpq-dev unzip \
    && docker-php-ext-install intl pdo_pgsql opcache \
    && a2enmod rewrite \
    && sed -ri -e 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/000-default.conf /etc/apache2/apache2.conf \
    && sed -ri -e 's!AllowOverride None!AllowOverride All!g' /etc/apache2/apache2.conf \
    && sed -ri -e 's!80!8080!g' /etc/apache2/ports.conf /etc/apache2/sites-available/000-default.conf \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html

COPY --from=vendor /app /var/www/html
COPY docker/entrypoint.sh /usr/local/bin/plantillaerp-entrypoint

RUN mkdir -p /var/www/html/var/cache /var/www/html/var/log \
    && chown -R www-data:www-data /var/www/html/var \
    && chmod +x /usr/local/bin/plantillaerp-entrypoint

EXPOSE 8080

ENTRYPOINT ["/usr/local/bin/plantillaerp-entrypoint"]
CMD ["apache2-foreground"]
