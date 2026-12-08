FROM php:8.4-apache

# Extension PDO MySQL + réécriture d'URL pour le routeur
RUN docker-php-ext-install pdo_mysql \
 && a2enmod rewrite headers

# Le site est servi depuis /public (le reste du code n'est pas accessible par le web)
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
 && sed -ri 's!AllowOverride None!AllowOverride All!g' /etc/apache2/apache2.conf
