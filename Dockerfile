FROM php:8.2-apache

# Extensiones PHP necesarias para MySQL y manejo UTF-8
RUN apt-get update \
    && apt-get install -y --no-install-recommends libonig-dev unzip git \
    && docker-php-ext-install mysqli pdo_mysql mbstring \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

# Instalar Composer desde imagen oficial
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Configurar DocumentRoot en /public y puerto dinámico no privilegiado
COPY docker/000-default.conf /etc/apache2/sites-available/000-default.conf
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh \
    && printf 'Listen ${PORT}\n' > /etc/apache2/ports.conf

# Instalar dependencias de producción primero (aprovecha caché de capas)
COPY composer.json composer.lock ./
RUN composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist

# Copiar código de la aplicación
COPY config ./config
COPY src ./src
COPY views ./views
COPY public ./public
COPY database ./database
COPY .env.example ./.env.example

# Ajustar permisos para ejecutar Apache con usuario no-root (www-data)
RUN mkdir -p /var/run/apache2 /var/lock/apache2 /var/log/apache2 \
    && chown -R www-data:www-data /var/www/html /var/run/apache2 /var/lock/apache2 /var/log/apache2

ENV PORT=8080
EXPOSE 8080

USER www-data

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
