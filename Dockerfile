FROM php:8.3-fpm-alpine

RUN apk add --no-cache \
    oniguruma-dev \
    libpng-dev \
    libjpeg-turbo-dev \
    freetype-dev \
    icu-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) \
        pdo_mysql \
        mysqli \
        mbstring \
        gd \
        intl \
        opcache

RUN { \
    echo "upload_max_filesize = 16M"; \
    echo "post_max_size = 20M"; \
    echo "memory_limit = 256M"; \
} > /usr/local/etc/php/conf.d/ekklesia.ini

WORKDIR /var/www/ekklesia
