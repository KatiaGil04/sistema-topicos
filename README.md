# Proyecto RSU

Aplicación web desarrollada con Laravel para la gestión del proyecto RSU. Actualmente incluye el módulo administrativo de marcas, con filtros, DataTables y operaciones CRUD mediante modales reutilizables.

## Requisitos

Instala estas herramientas antes de iniciar:

- PHP 8.3 o superior.
- Composer 2.
- Node.js y npm.
- Una base de datos:
  - SQLite para una instalación rápida.
  - MySQL/MariaDB si utilizarás una base de datos compartida.

Puedes comprobar las versiones instaladas con:

```bash
php -v
composer --version
node --version
npm --version
```

## Instalación

Clona el proyecto y entra en su carpeta:

```bash
git clone <URL_DEL_REPOSITORIO>
cd example-app
```

Instala las dependencias de PHP y JavaScript:

```bash
composer install
npm install
```

Crea el archivo de configuración local y genera la clave de la aplicación:

```bash
cp .env.example .env
php artisan key:generate
```

> En Windows PowerShell, si `cp` no está disponible, utiliza:
>
> ```powershell
> Copy-Item .env.example .env
> ```

## Configuración de la base de datos

### Opción rápida: SQLite

Configura SQLite en `.env`:

```dotenv
DB_CONNECTION=sqlite
```

Crea el archivo de base de datos si no existe:

```bash
php -r "file_exists('database/database.sqlite') || touch('database/database.sqlite');"
```

En Windows PowerShell puedes usar:

```powershell
New-Item database/database.sqlite -ItemType File -Force
```

### Opción MySQL/MariaDB

Reemplaza la configuración de base de datos en `.env`:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=nombre_de_la_base
DB_USERNAME=usuario
DB_PASSWORD=contraseña
```

Primero crea la base de datos indicada y luego ejecuta las migraciones.

## Migraciones

Ejecuta las migraciones para crear las tablas:

```bash
php artisan migrate
```

Si necesitas datos de prueba y existen seeders configurados:

```bash
php artisan db:seed
```

## Archivos públicos

Si el proyecto utiliza archivos almacenados en `storage/app/public`, crea el enlace público:

```bash
php artisan storage:link
```

## Ejecutar el proyecto

Para trabajar en desarrollo, inicia Laravel:

```bash
php artisan serve
```

En otra terminal, inicia Vite para recompilar los recursos durante el desarrollo:

```bash
npm run dev
```

Abre la aplicación en:

```text
http://localhost:8000
```

También puedes usar el script combinado definido en `composer.json`:

```bash
composer run dev
```

## Compilar recursos para producción

```bash
npm run build
```

## Módulo de marcas

El CRUD de marcas está disponible en:

```text
http://localhost:8000/brands
```

Incluye:

- Listado con DataTables.
- Búsqueda global.
- Filtro por marca.
- Filtro por estado.
- Paginación.
- Registro mediante modal Bootstrap.
- Edición mediante modal Bootstrap.
- Vista de detalle mediante modal Bootstrap.
- Eliminación con confirmación SweetAlert2.

## Pruebas y mantenimiento

Ejecuta las pruebas existentes con:

```bash
php artisan test
```

Limpia las cachés de Laravel cuando cambies configuración, rutas o vistas:

```bash
php artisan optimize:clear
```

Para validar que las vistas Blade compilan:

```bash
php artisan view:cache
```

## Variables de entorno y seguridad

El archivo `.env` contiene configuración local y secretos. No lo subas al repositorio. Está excluido mediante `.gitignore`, junto con `.env.backup` y `.env.production`.

Para un nuevo entorno:

1. Copia `.env.example` a `.env`.
2. Configura la base de datos.
3. Ejecuta `php artisan key:generate`.
4. Ejecuta las migraciones.

## Estructura relevante

```text
app/
  Http/Controllers/Admin/       Controladores administrativos
  Models/                       Modelos Eloquent
public/css/admin/               Estilos reutilizables del panel CRUD
resources/views/admin/brands/   Vista del módulo de marcas y su modal
resources/views/components/admin/ Componentes Blade reutilizables
routes/web.php                  Rutas web
database/migrations/            Estructura de la base de datos
```

## Tecnologías principales

- Laravel 13.
- PHP 8.3 o superior.
- AdminLTE 4.
- Bootstrap 5.
- DataTables.
- SweetAlert2.
- Livewire 3.
- Vite.
