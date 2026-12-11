FROM php:8.2-apache

RUN docker-php-ext-install pdo pdo_mysql

# Evita "More than one MPM loaded": deja solo mpm_prefork (requerido por mod_php)
RUN rm -f /etc/apache2/mods-enabled/mpm_event.* /etc/apache2/mods-enabled/mpm_worker.* \
 && a2enmod mpm_prefork

COPY . /var/www/html/

RUN chown -R www-data:www-data /var/www/html

EXPOSE 80

# Build con Dockerfile (el servicio ahora usa el builder DOCKERFILE)
CMD ["sh","-c","echo MPM-BEFORE: $(ls /etc/apache2/mods-enabled | grep mpm | tr '\\n' ' '); rm -f /etc/apache2/mods-enabled/mpm_event.* /etc/apache2/mods-enabled/mpm_worker.*; a2enmod mpm_prefork >/dev/null 2>&1; echo MPM-AFTER: $(ls /etc/apache2/mods-enabled | grep mpm | tr '\\n' ' '); exec apache2-foreground"]
