
FROM php:8.3-apache

# Instalar extensiones necesarias para MySQL y Google Sheets API
RUN apt-get update \
    && apt-get install -y --no-install-recommends libcurl4-openssl-dev \
    && docker-php-ext-install pdo pdo_mysql curl \
    && rm -rf /var/lib/apt/lists/*

# Configurar Apache con un único módulo MPM
RUN find /etc/apache2/mods-enabled -maxdepth 1 \
    \( -name 'mpm_*.load' -o -name 'mpm_*.conf' \) \
    -delete \
    && ln -s ../mods-available/mpm_prefork.load /etc/apache2/mods-enabled/mpm_prefork.load \
    && ln -s ../mods-available/mpm_prefork.conf /etc/apache2/mods-enabled/mpm_prefork.conf \
    && a2enmod rewrite \
    && apache2ctl -t

WORKDIR /var/www/html

# Copiar los archivos del backend
COPY . /var/www/html/

# Eliminar BOM de archivos PHP
RUN find /var/www/html -type f -name "*.php" \
    -exec sed -i '1s/^\xEF\xBB\xBF//' {} +

EXPOSE 80
