FROM php:8.3-fpm

# sys tools composer needs +  library for zip support 
RUN apt-get update && apt-get install -y git unzip libzip-dev \
    && docker-php-ext-install pdo_mysql pdo_sqlite zip \
    && rm -rf /var/lib/apt/lists/* 

# copy the composer binary from its official image 
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html