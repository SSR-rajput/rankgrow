# RankGrow — Docker image for cloud deployment (e.g. Render Web Service)
# PHP 8.3 + Apache, document root = public/
FROM php:8.3-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends libonig-dev libpng-dev libjpeg62-turbo-dev libwebp-dev libfreetype6-dev ca-certificates \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install pdo_mysql mbstring gd exif \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

# Point Apache at public/ and allow .htaccess overrides there
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' \
        /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' \
        /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf \
    && printf '<Directory /var/www/html/public>\n    AllowOverride All\n    Require all granted\n</Directory>\n' \
        > /etc/apache2/conf-available/rankgrow.conf \
    && a2enconf rankgrow

# Accept phone-screenshot uploads (app limit is 8 MB; GD resizes them)
RUN printf 'upload_max_filesize=8M\npost_max_size=10M\nmemory_limit=256M\n' \
        > /usr/local/etc/php/conf.d/rankgrow-uploads.ini

WORKDIR /var/www/html
COPY . /var/www/html

# Writable runtime folders (uploads + logs)
RUN mkdir -p public/uploads storage/logs storage/reports \
    && chown -R www-data:www-data public/uploads storage \
    && chmod -R 775 public/uploads storage

# Entrypoint self-initializes the cloud database (schema/seed/first admin,
# idempotent), then points Apache at $PORT (Render provides it).
RUN chmod +x /var/www/html/docker-entrypoint.sh
CMD ["/var/www/html/docker-entrypoint.sh"]
