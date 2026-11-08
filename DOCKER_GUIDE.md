# Guía de Dockerización, Publicación en Docker Hub y Despliegue
**Proyecto de Investigación: Tópicos Avanzados en Desarrollo de Software (USAT)**
**Docente:** Mg. Miguel Díaz Vidarte

---

## 1. Arquitectura de Contenedores Implementada

Para garantizar el cumplimiento riguroso de la **Rúbrica de Evaluación (Pág. 3: "Utilización de al menos tres imágenes diferentes - 3 puntos")** y replicar un entorno de producción real y seguro, se definieron tres servicios con imágenes oficiales y personalizadas:

| Servicio | Imagen | Finalidad | Exposición de Puertos |
| :--- | :--- | :--- | :--- |
| **`web`** | `nginx:alpine` (Oficial Docker Hub) | Servidor Web de alto rendimiento. Recibe tráfico HTTP/HTTPS, gestiona compresión, seguridad y sirve archivos estáticos (`public/build`, css, js, imágenes). | Puerto `8000:80` hacia el Host |
| **`app`** | `tu_usuario/sistema-topicos:latest` (Personalizada multi-stage) | Backend Laravel (PHP 8.3 FPM). Ejecuta la lógica de negocio, migraciones y seeders sin permisos root (`www-data`). | Puerto `9000` (FastCGI) interno en red Docker |
| **`db`** | `mysql:8.0` (Oficial Docker Hub) | Base de datos relacional con volumen persistente (`sistema_topicos_db_data`). | Solo interno en red (`3306`). Sin exposición al exterior en producción. |

---

## 2. Paso a Paso: Subida de la Imagen a Docker Hub

Docker Hub es el registro oficial donde se publicará tu imagen para que el docente pueda descargarla y ejecutarla en cualquier otro equipo.

### Paso 2.1: Registro e Inicio de Sesión
1. Si aún no tienes cuenta, regístrate gratis en [hub.docker.com](https://hub.docker.com).
2. Abre tu terminal (PowerShell o CMD) con Docker Desktop ejecutándose e inicia sesión:
   ```bash
   docker login
   ```
   *Ingresa tu nombre de usuario y contraseña o Personal Access Token.*

### Paso 2.2: Construir la Imagen con el Tag de tu Usuario
Reemplaza `tu_usuario` por tu nombre de usuario real de Docker Hub (por ejemplo `alexis23`):
```bash
docker build -t tu_usuario/sistema-topicos:latest .
```

### Paso 2.3: Subir la Imagen a Docker Hub
```bash
docker push tu_usuario/sistema-topicos:latest
```

Una vez terminado el push, tu imagen estará disponible públicamente en:
`https://hub.docker.com/r/tu_usuario/sistema-topicos`

---

## 3. Despliegue con Docker Compose (Recomendado para el Docente)

El docente en su computadora solo necesita tener Docker Desktop instalado.

### Paso 3.1: Configuración de la Variable de Imagen
En el archivo `docker-compose.yml`, se puede definir la imagen directamente o establecer la variable de entorno:
```bash
# En Windows (PowerShell)
$env:DOCKER_IMAGE="tu_usuario/sistema-topicos:latest"

# En Linux / Mac / Git Bash
export DOCKER_IMAGE="tu_usuario/sistema-topicos:latest"
```

O si el docente tiene el archivo `.env.docker`, simplemente se renombra o copia como `.env`.

### Paso 3.2: Ejecución del Despliegue
```bash
docker compose up -d
```

### Paso 3.3: Acceso a la Aplicación
1. Abrir el navegador en: `http://localhost:8000`
2. **Credenciales de prueba generadas por el Seeder:**
   - **Usuario:** `test@example.com`
   - **Contraseña:** `password`

Para detener los contenedores:
```bash
docker compose down
```

---

## 4. Despliegue Alternativo con Comandos Puros de Docker CLI (`docker run`)

Si el docente o la rúbrica exige demostrar la ejecución manual sin `docker-compose`, estos son los comandos exactos:

```bash
# 1. Crear la red interna aislada
docker network create sistema_topicos_net

# 2. Crear los volúmenes para persistencia
docker volume create sistema_topicos_db_data
docker volume create sistema_topicos_public

# 3. Descargar y ejecutar la base de datos MySQL
docker run -d \
  --name sistema_topicos_db \
  --network sistema_topicos_net \
  --restart unless-stopped \
  -e MYSQL_DATABASE=sistema_topicos \
  -e MYSQL_USER=topicos_user \
  -e MYSQL_PASSWORD=topicos_secure_pass \
  -e MYSQL_ROOT_PASSWORD=root_super_secure_pass \
  -v sistema_topicos_db_data:/var/lib/mysql \
  mysql:8.0

# 4. Descargar y ejecutar la aplicación Laravel desde Docker Hub
docker run -d \
  --name sistema_topicos_app \
  --network sistema_topicos_net \
  --restart unless-stopped \
  -e DB_CONNECTION=mysql \
  -e DB_HOST=sistema_topicos_db \
  -e DB_PORT=3306 \
  -e DB_DATABASE=sistema_topicos \
  -e DB_USERNAME=topicos_user \
  -e DB_PASSWORD=topicos_secure_pass \
  -e RUN_MIGRATIONS=true \
  -e RUN_SEEDER=true \
  -v sistema_topicos_public:/var/www/html/public \
  tu_usuario/sistema-topicos:latest

# 5. Descargar y ejecutar el servidor web Nginx
docker run -d \
  --name sistema_topicos_web \
  --network sistema_topicos_net \
  --restart unless-stopped \
  -p 8000:80 \
  -v ./docker/nginx/default.conf:/etc/nginx/conf.d/default.conf:ro \
  -v sistema_topicos_public:/var/www/html/public:ro \
  nginx:alpine
```

---

## 5. Entorno de Desarrollo Local (`docker-compose.dev.yml`)

Para programar en tu máquina con recarga en caliente de código y acceso a la base de datos mediante DBeaver, HeidiSQL o TablePlus:

```bash
docker compose -f docker-compose.dev.yml up -d
```
- **Aplicación web:** `http://localhost:8000`
- **phpMyAdmin (Visualizador de Base de Datos):** `http://localhost:8080`
- **Conexión directa MySQL desde el host:** `localhost:3306` (Usuario: `topicos_user`, Pass: `topicos_secure_pass`)

