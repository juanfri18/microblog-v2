# 1. Usar una imagen base oficial de PHP con Apache (expone el puerto 80)
FROM php:8.2-apache

# 2. Instalar las dependencias y extensiones de PHP necesarias (pdo_mysql y redis)
RUN apt-get update && apt-get install -y \
    && docker-php-ext-install pdo pdo_mysql \
    && pecl install redis \
    && docker-php-ext-enable redis

# 3. Habilitar la reescritura de URLs en Apache (buena práctica)
RUN a2enmod rewrite

# 4. Copiar todo el código de nuestra carpeta frontend al servidor web del contenedor
COPY . /var/www/html/

# 5. Configurar Apache para que la carpeta raíz sea "public" (donde está index.php)
ENV APACHE_DOCUMENT_ROOT /var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf
RUN sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

# 6. Exponer el puerto 80 para que el proxy (Nginx) pueda comunicarse con él
EXPOSE 80