# I used AI explanations and suggestions to help with this part: PHP/Apache packaging for the existing MVC application.
FROM php:8.3-apache-bookworm
RUN apt-get update && apt-get install -y --no-install-recommends \
    libpq-dev libonig-dev libpng-dev libjpeg62-turbo-dev libfreetype6-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" pdo_pgsql mbstring gd \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*
WORKDIR /var/www/estelley
COPY app ./app
COPY routes ./routes
COPY public ./public
COPY bootstrap.php ./bootstrap.php
COPY deploy/apache.conf /etc/apache2/sites-available/000-default.conf
COPY deploy/php.ini /usr/local/etc/php/conf.d/estelley.ini
COPY deploy/start.sh /usr/local/bin/estelley-start
RUN chmod 755 /usr/local/bin/estelley-start
RUN mkdir -p storage/product-images storage/sessions \
    && chown -R www-data:www-data storage \
    && chmod -R 700 storage
EXPOSE 80
CMD ["/usr/local/bin/estelley-start"]
