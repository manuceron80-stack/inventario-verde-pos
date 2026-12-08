FROM php:8.2-apache

# Instalar extensión PDO MySQL y configurar zona horaria de México
RUN docker-php-ext-install pdo pdo_mysql \
    && echo "date.timezone=America/Mexico_City" > /usr/local/etc/php/conf.d/timezone.ini \
    && a2enmod rewrite

WORKDIR /var/www/html
COPY . /var/www/html/

RUN chown -R www-data:www-data /var/www/html

EXPOSE 8080

# Configurar Apache para escuchar en el puerto dinámico $PORT asignado por Railway
CMD ["sh", "-c", "sed -i \"s/Listen 80/Listen ${PORT:-80}/g\" /etc/apache2/ports.conf && sed -i \"s/:80/:${PORT:-80}/g\" /etc/apache2/sites-available/000-default.conf && exec apache2-foreground"]
