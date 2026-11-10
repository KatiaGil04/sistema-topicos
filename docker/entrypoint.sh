#!/bin/sh
set -e

echo "=== Iniciando contenedor Laravel (Sistema Tópicos) ==="

# 1. Espera activa a que el motor de Base de Datos responda
if [ "$DB_CONNECTION" = "mysql" ] || [ "$DB_CONNECTION" = "mariadb" ]; then
    DB_PORT="${DB_PORT:-3306}"
    DB_HOST="${DB_HOST:-db}"
    echo "Esperando que la base de datos en $DB_HOST:$DB_PORT esté lista..."
    
    # Intenta conectar con netcat hasta 30 intentos (60 segundos)
    attempts=0
    until nc -z -v -w3 "$DB_HOST" "$DB_PORT" > /dev/null 2>&1; do
        attempts=$((attempts + 1))
        if [ $attempts -ge 30 ]; then
            echo "ERROR: Tiempo de espera agotado para la base de datos en $DB_HOST:$DB_PORT."
            exit 1
        fi
        echo "Base de datos aún no disponible. Reintentando en 2 segundos... ($attempts/30)"
        sleep 2
    done
    echo "¡Base de datos disponible y lista para aceptar conexiones!"
fi

# 2. Asegurar estructura y permisos de carpetas requeridas por Laravel
mkdir -p /var/www/html/storage/framework/cache/data \
         /var/www/html/storage/framework/sessions \
         /var/www/html/storage/framework/views \
         /var/www/html/storage/logs \
         /var/www/html/bootstrap/cache

# Limpiar posibles cachés heredadas del host (como packages.php o services.php)
rm -f /var/www/html/bootstrap/cache/packages.php \
      /var/www/html/bootstrap/cache/services.php \
      /var/www/html/bootstrap/cache/config.php \
      /var/www/html/bootstrap/cache/routes-*.php

chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache
chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

# 3. Generar APP_KEY si no está configurada
if [ -z "$APP_KEY" ]; then
    echo "APP_KEY no detectada. Generando llave de aplicación..."
    php artisan key:generate --force
fi

# 4. Crear enlace simbólico de almacenamiento público
if [ ! -L "/var/www/html/public/storage" ]; then
    echo "Creando symlink de public/storage..."
    php artisan storage:link || true
fi

# 5. Ejecutar migraciones automáticas
if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
    echo "Ejecutando migraciones de base de datos..."
    php artisan migrate --force
fi

# 6. Ejecutar seeders si está habilitado
if [ "${RUN_SEEDER:-true}" = "true" ]; then
    echo "Ejecutando seeders de datos iniciales..."
    php artisan db:seed --force || echo "Aviso: El seeder ya fue ejecutado o se ignoró."
fi

# 7. Optimización de Laravel en modo producción
if [ "${APP_ENV:-production}" = "production" ]; then
    echo "Modo producción detectado: Optimizando cachés de Laravel..."
    php artisan config:cache || true
    php artisan route:cache || true
    php artisan view:cache || true
else
    echo "Modo desarrollo detectado: Limpiando cachés..."
    php artisan config:clear || true
    php artisan route:clear || true
    php artisan view:clear || true
fi

echo "=== Configuración completada. Iniciando proceso: $@ ==="

# PHP-FPM gestiona automáticamente los procesos worker bajo el usuario www-data
exec "$@"

