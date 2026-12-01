FROM php:8.3-apache

RUN docker-php-ext-install pdo_mysql \
    && a2enmod rewrite \
    && echo "display_errors=On" > /usr/local/etc/php/conf.d/dev.ini