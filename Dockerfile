FROM php:8.2-apache

# Extensiones para MySQL/MariaDB
RUN docker-php-ext-install mysqli pdo pdo_mysql

# Configuración de producción: los errores van al log, no a la pantalla
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

# Habilita mod_rewrite de Apache (útil si usas URLs amigables o .htaccess)
RUN a2enmod rewrite

# Copia el proyecto al directorio web de Apache (ver .dockerignore)
COPY . /var/www/html/

# config/db.php no se sube a GitHub: se crea desde la plantilla, que lee las variables DB_*
RUN cp /var/www/html/config/db.example.php /var/www/html/config/db.php \
 && chown -R www-data:www-data /var/www/html
