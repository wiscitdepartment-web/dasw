FROM php:8.2-apache

# Install MySQL extension
RUN docker-php-ext-install pdo pdo_mysql

# Set working directory
WORKDIR /var/www/html

# Copy all files
COPY . /var/www/html/

# Create writable directories
RUN mkdir -p storage/chat_rate uploads/photos site/inquiries && \
    chown -R www-data:www-data /var/www/html/storage /var/www/html/uploads /var/www/html/site

# Enable Apache mod_rewrite (already included in php:8.2-apache)
RUN a2enmod rewrite

# Configure Apache to allow .htaccess overrides
RUN sed -i 's/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf

# Expose port 80
EXPOSE 80

# Start Apache
CMD ["apache2-foreground"]
