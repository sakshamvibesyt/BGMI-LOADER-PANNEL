FROM php:8.2-apache

# System tools aur PHP extensions jo CodeIgniter 4 + DB ke liye kaam aate hain
RUN apt-get update && apt-get install -y \
    git \
    unzip \
    libzip-dev \
    libicu-dev \
    libonig-dev \
    && docker-php-ext-install intl pdo pdo_mysql mysqli zip \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

# Composer install karein
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Project files copy karein
COPY . /var/www/html

# Document root ko /var/www/html/public par set karein
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/conf-available/*.conf \
    && sed -ri -e 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf

# Dependencies install karein (agar composer.json mein packages hon)
RUN if [ -f composer.json ]; then composer install --no-dev --optimize-autoloader --no-interaction; fi

# writable folder aur cache/uploads ko permissions dein
RUN mkdir -p writable/cache writable/logs writable/session writable/uploads \
    && chown -R www-data:www-data /var/www/html \
    && chmod -R 775 /var/www/html/writable

# Render ke dynamic $PORT par Apache listen kare
RUN sed -ri -e 's/Listen 80/Listen ${PORT:-80}/g' /etc/apache2/ports.conf \
    -e 's/:80/:${PORT:-80}/g' /etc/apache2/sites-available/000-default.conf

CMD ["sh", "-c", "sed -ri -e \"s/Listen 80/Listen ${PORT:-80}/g\" /etc/apache2/ports.conf -e \"s/:80/:${PORT:-80}/g\" /etc/apache2/sites-available/000-default.conf && apache2-foreground"]
