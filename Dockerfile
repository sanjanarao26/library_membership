# Optional Dockerfile for deploying this PHP app to Render, Railway, or Fly.io
FROM php:8.2-apache

# Enable PDO MySQL in case the optional MySQL challenge is configured
RUN docker-php-ext-install pdo pdo_mysql

# Copy project files into Apache document root
COPY . /var/www/html/

# Ensure Apache can write to the JSON fallback store (when MySQL is disabled)
RUN chown -R www-data:www-data /var/www/html/data \
    && chmod -R 775 /var/www/html/data

EXPOSE 80
