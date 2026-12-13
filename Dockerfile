FROM php:8.2-apache

# Install ekstensi PostgreSQL untuk PHP (PDO & pgsql)
RUN apt-get update && apt-get install -y libpq-dev \
    && docker-php-ext-install pdo pdo_pgsql pgsql \
    && rm -rf /var/lib/apt/lists/*

# Salin seluruh kode proyek ke root web server Apache
COPY . /var/www/html/

# Pastikan hak akses folder dan file terbaca oleh Apache
RUN chown -R www-data:www-data /var/www/html

EXPOSE 80