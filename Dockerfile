FROM php:8.2-apache

RUN apt-get update && apt-get install -y libpq-dev \
    && docker-php-ext-install pdo pdo_pgsql pgsql \
    && rm -rf /var/lib/apt/lists/*

COPY . /var/www/html/
RUN chown -R www-data:www-data /var/www/html

# Sesuaikan port Apache ke $PORT dari EthioDeploy (default 3000 / fallback 80)
CMD sh -c "sed -i 's/Listen 80/Listen ${PORT:-3000}/' /etc/apache2/ports.conf && \
    sed -i 's/:80>/:${PORT:-3000}>/' /etc/apache2/sites-available/000-default.conf && \
    echo 'ServerName localhost' >> /etc/apache2/apache2.conf && \
    exec apache2-foreground"