FROM php:7.4-cli

RUN apt-get update && apt-get install -y --no-install-recommends \
        unzip \
        curl \
        libzip-dev \
        libxml2-dev \
    && docker-php-ext-install \
        ctype \
        dom \
        json \
        libxml \
        simplexml \
        xml \
        xmlreader \
        xmlwriter \
        zip \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

RUN curl -sS https://getcomposer.org/installer | php -- \
        --install-dir=/usr/local/bin \
        --filename=composer

WORKDIR /workspace
