# Image de développement d'APPOLO CMS (PHP 8.4, GD avec WebP pour la médiathèque).
FROM php:8.4-cli
RUN apt-get update && apt-get install -y --no-install-recommends git unzip libicu-dev libzip-dev libsqlite3-dev \
      libjpeg62-turbo-dev libpng-dev libwebp-dev libfreetype6-dev \
 && docker-php-ext-configure gd --with-jpeg --with-webp --with-freetype \
 && docker-php-ext-install -j$(nproc) intl zip bcmath gd exif \
 && rm -rf /var/lib/apt/lists/* \
 && printf "upload_max_filesize=64M\npost_max_size=70M\nmemory_limit=512M\n" > /usr/local/etc/php/conf.d/site.ini
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /app
