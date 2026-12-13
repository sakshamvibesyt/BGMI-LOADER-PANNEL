FROM php:8.2-apache

RUN apt-get update && apt-get install -y \
    git \
    unzip \
    libzip-dev \
    libicu-dev \
    libonig-dev \
    && docker-php-ext-install intl pdo pdo_mysql mysqli zip \
    && a2enmod rewrite \
    && printf "error_reporting = E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED\ndisplay_errors = Off\n" > /usr/local/etc/php/conf.d/custom-php.ini \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

COPY . /var/www/html

RUN if [ -f app/Controllers/Auth.php ]; then \
    php -r '$c=file_get_contents("app/Controllers/Auth.php"); if(strpos($c,"protected \$userModel;")===false){ $c=preg_replace("/(protected\s+\\\$user\s*;)/","\$1\n    protected \$userModel;",$c,1); file_put_contents("app/Controllers/Auth.php",$c); }'; \
    fi

ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/conf-available/*.conf \
    && sed -ri -e 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf

RUN if [ -f composer.json ]; then \
    php -r '$j=json_decode(file_get_contents("composer.json"),true); $j["require"]["codeigniter4/framework"]="~4.1.0"; file_put_contents("composer.json",json_encode($j,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES));' \
    && composer config --no-interaction audit.block-insecure false \
    && composer update --no-dev --optimize-autoloader --no-interaction --ignore-platform-reqs; \
    fi

RUN mkdir -p writable/cache writable/logs writable/session writable/uploads \
    && chown -R www-data:www-data /var/www/html \
    && chmod -R 775 /var/www/html/writable

CMD ["sh", "-c", "P=${PORT:-80}; printf \"Listen %s\n\" \"$P\" > /etc/apache2/ports.conf && sed -ri \"s/:80/:$P/g\" /etc/apache2/sites-available/000-default.conf && exec apache2-foreground"]
