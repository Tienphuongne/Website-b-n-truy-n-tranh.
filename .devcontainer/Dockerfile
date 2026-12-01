FROM php:8.3-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends libcurl4-openssl-dev libonig-dev \
    && docker-php-ext-install curl mbstring pdo_mysql \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

RUN sed -ri 's!/var/www/html!/workspace!g' /etc/apache2/sites-available/000-default.conf

COPY .devcontainer/apache-workspace.conf /etc/apache2/conf-available/workspace.conf
RUN a2enconf workspace

WORKDIR /workspace
