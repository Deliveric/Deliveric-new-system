FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --ignore-platform-reqs

FROM php:8.3-apache
RUN apt-get update && apt-get install -y --no-install-recommends libpq-dev libzip-dev \
 && docker-php-ext-install pdo_pgsql zip opcache && a2enmod rewrite && rm -rf /var/lib/apt/lists/*
COPY --from=vendor /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html
COPY . .
COPY --from=vendor /app/vendor ./vendor
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
COPY docker/php.ini /usr/local/etc/php/conf.d/zz-app.ini
RUN composer dump-autoload --optimize --no-dev && chown -R www-data:www-data storage bootstrap/cache
ENV PORT=10000 LOG_CHANNEL=stderr
CMD ["sh", "docker/start.sh"]
