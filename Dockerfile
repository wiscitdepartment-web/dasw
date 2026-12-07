FROM php:8.2-apache

# Install MySQL extension
RUN docker-php-ext-install pdo pdo_mysql

# Set working directory
WORKDIR /var/www/html

# Create DASW directory and copy files
RUN mkdir -p /var/www/html/DASW
COPY . /var/www/html/DASW/

# Create writable directories
RUN mkdir -p /var/www/html/DASW/storage/chat_rate /var/www/html/DASW/uploads/photos /var/www/html/DASW/site/inquiries && \
    chown -R www-data:www-data /var/www/html/DASW/storage /var/www/html/DASW/uploads /var/www/html/DASW/site

# Enable Apache mod_rewrite (already included in php:8.2-apache)
RUN a2enmod rewrite

# Configure Apache DocumentRoot to point to DASW directory
RUN sed -i 's|DocumentRoot /var/www/html|DocumentRoot /var/www/html/DASW|' /etc/apache2/sites-available/000-default.conf && \
    sed -i 's|<Directory /var/www/html>|<Directory /var/www/html/DASW>|' /etc/apache2/sites-available/000-default.conf && \
    sed -i 's|AllowOverride None|AllowOverride All|' /etc/apache2/apache2.conf

# Expose port 80
EXPOSE 80

# Start Apache
CMD ["apache2-foreground"]
