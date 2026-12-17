# PHP for the Laravel app: php-fpm with the MySQL driver and Composer.
FROM php:8.4-fpm-alpine

RUN docker-php-ext-install pdo_mysql

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
