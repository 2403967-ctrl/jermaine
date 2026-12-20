FROM php:8.3-apache

# mysqli for the database, .htaccess support (protects config/, includes/)
RUN docker-php-ext-install mysqli \
 && a2enmod rewrite \
 && echo "ServerName localhost" >> /etc/apache2/apache2.conf \
 && sed -i 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf

# Production PHP settings: hide errors from visitors, send them to Render > Logs
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
 && printf 'display_errors=Off\nlog_errors=On\nerror_log=/dev/stderr\ndate.timezone=Asia/Manila\n' \
    > "$PHP_INI_DIR/conf.d/qline.ini"

# Render sends traffic to the port in $PORT (10000 by default)
ENV PORT=10000
RUN sed -i 's/Listen 80/Listen ${PORT}/' /etc/apache2/ports.conf \
 && sed -i 's/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/' /etc/apache2/sites-available/000-default.conf

COPY . /var/www/html/
RUN chown -R www-data:www-data /var/www/html

EXPOSE 10000
