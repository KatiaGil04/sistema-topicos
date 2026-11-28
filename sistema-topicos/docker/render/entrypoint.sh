#!/bin/sh
set -e

echo "=== Iniciando Contenedor Laravel para Render (Nginx + PHP-FPM) ==="

# 1. Adaptar el puerto de Nginx según la variable $PORT que Render asigna dinámicamente
TARGET_PORT="${PORT:-80}"
echo "Configurando Nginx para escuchar en el puerto: $TARGET_PORT"
sed -i "s/listen [0-9]\+;/listen ${TARGET_PORT};/g" /etc/nginx/nginx.conf

# 2. Verificar disponibilidad de la base de datos remota (Alwaysdata)
if [ "$DB_CONNECTION" = "mysql" ] || [ "$DB_CONNECTION" = "mariadb" ]; then
    DB_PORT="${DB_PORT:-3306}"
    DB_HOST="${DB_HOST:-127.0.0.1}"
    echo "Comprobando conexión con base de datos en $DB_HOST:$DB_PORT..."

    attempts=0
    until nc -z -v -w3 "$DB_HOST" "$DB_PORT" > /dev/null 2>&1; do
        attempts=$((attempts + 1))
        if [ $attempts -ge 15 ]; then
            echo "Aviso: No se pudo verificar $DB_HOST:$DB_PORT con netcat tras 15 intentos."
            echo "Continuando inicio (las consultas PDO de Laravel intentarán la conexión directamente)..."
            break
        fi
        echo "Esperando base de datos... ($attempts/15)"
        sleep 2
    done
    if [ $attempts -lt 15 ]; then
        echo "¡Conexión a la base de datos confirmada exitosamente!"
    fi
fi

# 3. Asegurar estructura de carpetas de almacenamiento y logs
mkdir -p /var/www/html/storage/framework/cache/data \
         /var/www/html/storage/framework/sessions \
         /var/www/html/storage/framework/views \
         /var/www/html/storage/logs \
         /var/www/html/bootstrap/cache \
         /run/nginx \
         /var/log/nginx

# Limpiar cachés residuales y archivo hot de Vite
rm -f /var/www/html/bootstrap/cache/packages.php \
      /var/www/html/bootstrap/cache/services.php \
      /var/www/html/bootstrap/cache/config.php \
      /var/www/html/bootstrap/cache/routes-*.php \
      /var/www/html/public/hot

# Permisos para el usuario web www-data
chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache
chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

# 4. Generar APP_KEY si no fue definida en las variables de entorno
if [ -z "$APP_KEY" ]; then
    echo "Aviso: APP_KEY no encontrada. Generando una llave temporal..."
    php artisan key:generate --force
fi

# 5. Enlace simbólico de almacenamiento público
rm -f /var/www/html/public/storage
php artisan storage:link --force || true

# 6. Migraciones automáticas a Alwaysdata
if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
    echo "Ejecutando migraciones de base de datos..."
    php artisan migrate --force || echo "Aviso: Las migraciones arrojaron un error o ya estaban aplicadas."
fi

# 7. Seeders de datos iniciales
if [ "${RUN_SEEDER:-false}" = "true" ]; then
    echo "Ejecutando seeders de datos iniciales..."
    php artisan db:seed --force || echo "Aviso: Los seeders ya fueron ejecutados o fueron ignorados."
fi

# 8. Optimización de Laravel para producción
if [ "${APP_ENV:-production}" = "production" ]; then
    echo "Optimizando cachés de Laravel para producción..."
    php artisan config:cache || true
    php artisan route:cache || true
    php artisan view:cache || true
else
    echo "Modo desarrollo: Limpiando cachés..."
    php artisan config:clear || true
    php artisan route:clear || true
    php artisan view:clear || true
fi

echo "=== Configuración completada. Iniciando Supervisord (PHP-FPM + Nginx) ==="
exec /usr/bin/supervisord -n -c /etc/supervisor/conf.d/supervisord.conf
