ARG PHP_VERSION=8.3
FROM php:${PHP_VERSION}-cli-bookworm

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        git make unzip libcurl4-openssl-dev libonig-dev libxml2-dev libpng-dev libzip-dev \
    && docker-php-ext-install -j4 curl dom gd mbstring pcntl xml zip \
    && pecl install xdebug \
    && docker-php-ext-enable xdebug \
    && rm -rf /var/lib/apt/lists/*

RUN echo 'memory_limit=2G' > /usr/local/etc/php/conf.d/99-dev-memory.ini
RUN docker-php-ext-install sockets

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

WORKDIR /app
