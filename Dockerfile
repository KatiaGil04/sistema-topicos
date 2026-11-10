# ==============================================================================
# ETAPA 1: Construcción de assets del frontend (Vite / Tailwind / JS)
# ==============================================================================
FROM node:20-alpine AS node_builder

WORKDIR /app

# Copiar manifiestos de dependencias e instalarlas limpiamente
COPY package.json package-lock.json ./
RUN npm ci --ignore-scripts

# Copiar archivos fuente necesarios para compilar assets
COPY resources/ ./resources/
COPY vite.config.js postcss.config.js tailwind.config.js ./

# Compilar assets para producción
RUN npm run build

# ==============================================================================
# ETAPA 2: Instalación de dependencias de PHP (Composer sin dev tools)
# ==============================================================================
FROM composer:2 AS composer_builder

WORKDIR /app

COPY composer.json composer.lock ./

# Instalar dependencias excluyendo las de desarrollo
RUN composer install \
    --no-dev \
    --no-interaction \
    --prefer-dist \
    --optimize-autoloader \
    --no-scripts \
    --ignore-platform-reqs

# ==============================================================================
# ETAPA 3: Imagen final de producción (PHP-FPM, Alpine, No-Root)
# ==============================================================================
FROM php:8.4-fpm-alpine AS final

LABEL maintainer="Alexis - USAT" \
      description="Imagen personalizada para Sistema Tópicos Laravel"

# Instalar dependencias del sistema y utilidades esenciales (incluyendo su-exec y netcat)
RUN apk add --no-cache \
    bash \
    su-exec \
    netcat-openbsd \
    curl \
    libpng-dev \
    libjpeg-turbo-dev \
    freetype-dev \
    libzip-dev \
    icu-dev \
    oniguruma-dev \
    linux-headers

# Configurar e instalar extensiones de PHP requeridas por Laravel y MySQL
RUN docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) \
        pdo_mysql \
        mbstring \
        exif \
        pcntl \
        bcmath \
        gd \
        zip \
        intl \
        calendar \
        opcache

# Copiar configuración personalizada de PHP
COPY docker/php/php.ini /usr/local/etc/php/conf.d/custom.ini

# Copiar binario de Composer para tareas de artisan / autoloader
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Copiar código fuente de la aplicación (respetando .dockerignore)
COPY . .

# Copiar vendor de la etapa de Composer
COPY --from=composer_builder /app/vendor ./vendor

# Copiar assets compilados de la etapa de Node
COPY --from=node_builder /app/public/build ./public/build

# Optimizar el autoloader de Composer con todo el código presente
RUN composer dump-autoload --optimize --no-dev --classmap-authoritative

# Ajustar permisos para el usuario del servidor web (www-data)
RUN chown -R www-data:www-data /var/www/html \
    && chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache \
    && chmod +x /var/www/html/docker/entrypoint.sh

# Exponer el puerto de FastCGI de PHP-FPM
EXPOSE 9000

# Verificación de salud del contenedor
HEALTHCHECK --interval=30s --timeout=5s --start-period=15s --retries=3 \
    CMD nc -z localhost 9000 || exit 1

# Script de entrada para migraciones y optimizaciones
ENTRYPOINT ["/var/www/html/docker/entrypoint.sh"]

# Comando por defecto
CMD ["php-fpm"]

