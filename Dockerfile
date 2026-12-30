FROM php:8.2-apache

RUN docker-php-ext-install pdo pdo_mysql mysqli && a2enmod rewrite headers

COPY . /var/www/html/
RUN chown -R www-data:www-data /var/www/html/

# Cloud env defaults (local XAMPP stays untouched at /sambhav)
ENV SAMBHAV_BASE_URL=""
EXPOSE 80
CMD ["apache2-foreground"]
