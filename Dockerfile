FROM php:8.3-apache

# Install only the libraries needed to compile the MongoDB PHP extension.
RUN apt-get update && apt-get install -y --no-install-recommends \
    git unzip libssl-dev pkg-config libcurl4-openssl-dev \
    && pecl install mongodb-1.21.2 \
    && docker-php-ext-enable mongodb \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html
COPY . /var/www/html

RUN composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader \
    && chown -R www-data:www-data writable \
    && sed -ri -e 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/000-default.conf

ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
EXPOSE 80
