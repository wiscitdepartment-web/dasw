FROM php:8.2-apache

# Install MySQL extension and mail utilities
RUN docker-php-ext-install pdo pdo_mysql && \
    apt-get update && apt-get install -y msmtp ca-certificates && \
    rm -rf /var/lib/apt/lists/*

# Configure PHP to use msmtp for sendmail
RUN echo "sendmail_path = /usr/bin/msmtp -t -i" > /usr/local/etc/php/conf.d/sendmail.ini

# Set working directory
WORKDIR /var/www/html

# Create DASW directory and copy files
RUN mkdir -p /var/www/html/DASW
COPY . /var/www/html/DASW/

# Make entrypoint script executable
RUN chmod +x /var/www/html/DASW/docker-entrypoint.sh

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

# Use entrypoint script to configure msmtp at runtime
ENTRYPOINT ["/var/www/html/DASW/docker-entrypoint.sh"]
