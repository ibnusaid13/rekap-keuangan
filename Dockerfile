# Tahap 1: Build aset frontend (Tailwind CSS, Alpine.js, Chart.js, font Inter)
FROM node:22-alpine AS assets

WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci

COPY vite.config.js ./
COPY resources ./resources
COPY app ./app
RUN npm run build

# Tahap 2: Runtime PHP 8.4 + Apache untuk Laravel 13
FROM php:8.4-apache

# Install ekstensi PHP yang dibutuhkan Laravel & MySQL + sertifikat TLS (untuk Aiven/TiDB)
RUN apt-get update && apt-get install -y --no-install-recommends \
    ca-certificates \
    git \
    unzip \
    libicu-dev \
    libonig-dev \
    libpng-dev \
    libxml2-dev \
    libzip-dev \
    && docker-php-ext-install pdo_mysql mbstring bcmath intl zip opcache \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

# Arahkan DocumentRoot Apache ke folder public Laravel dan aktifkan .htaccess
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
ENV PORT=7860
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf \
    && sed -ri -e 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf \
    && sed -ri -e 's/Listen 80/Listen 7860/g' /etc/apache2/ports.conf \
    && sed -ri -e 's/:80/:7860/g' /etc/apache2/sites-available/000-default.conf

# Salin Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Salin kode aplikasi & hasil build Vite dari tahap 1
COPY . .
COPY --from=assets /app/public/build ./public/build

# Install dependensi PHP produksi
RUN composer install --no-dev --optimize-autoloader --no-interaction --no-progress

# Siapkan folder writable (mendukung container root maupun non-root, serta Kaniko/Back4app)
RUN mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache /var/log/apache2 /var/run/apache2 /var/lock/apache2 \
    && chmod -R a+rwX storage bootstrap/cache /var/log/apache2 /var/run/apache2 /var/lock/apache2 \
    && chmod 666 /etc/apache2/ports.conf /etc/apache2/sites-available/000-default.conf

COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.sh && chmod +x /usr/local/bin/entrypoint.sh

EXPOSE 7860

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["apache2-foreground"]
