FROM php:8.2-apache

# Instala extensiones comunes de PHP para bases de datos MySQL/MariaDB
RUN docker-php-ext-install mysqli pdo pdo_mysql

# Habilita mod_rewrite de Apache (útil si usas URLs amigables o .htaccess)
RUN a2enmod rewrite

# Copia todo el proyecto al directorio web de Apache
COPY . /var/www/html/

# Ajusta permisos básicos de lectura/ejecución
RUN chown -R www-data:www-data /var/www/html
