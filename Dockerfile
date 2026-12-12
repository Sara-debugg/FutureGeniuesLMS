FROM php:8.4-apache
RUN apt-get update && apt-get install -y --no-install-recommends libzip-dev libonig-dev libicu-dev unzip \
    && docker-php-ext-install pdo_mysql mbstring bcmath zip intl \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
WORKDIR /var/www/html
COPY . .
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader \
    && chown -R www-data:www-data storage bootstrap/cache
COPY deploy/apache.conf /etc/apache2/sites-available/000-default.conf
COPY deploy/php.ini /usr/local/etc/php/conf.d/futuregenius.ini
EXPOSE 80
CMD ["apache2-foreground"]
