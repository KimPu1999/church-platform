FROM php:8.3-cli
RUN apt-get update && apt-get install -y libpq-dev unzip git && docker-php-ext-install pdo_pgsql
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html
COPY composer.json composer.lock* ./
RUN composer install --no-interaction --prefer-dist
COPY . .
