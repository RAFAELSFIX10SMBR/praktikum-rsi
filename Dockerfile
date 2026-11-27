# Opsional untuk pengembangan lokal; XAMPP tetap bisa dipakai tanpa Docker.
FROM php:8.2-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends libonig-dev \
    && docker-php-ext-install pdo_mysql mbstring \
    && a2enmod headers \
    && sed -ri '/<Directory \/var\/www\/>/,/<\/Directory>/ s/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf \
    && rm -rf /var/lib/apt/lists/*

RUN printf 'date.timezone=Asia/Jakarta\nupload_max_filesize=12M\npost_max_size=32M\n' \
    > /usr/local/etc/php/conf.d/layanan-kemahasiswaan.ini

WORKDIR /var/www/html
COPY . /var/www/html/
