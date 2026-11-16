# Sistema de Gestión de Residuos Sólidos — Chiclayo Limpia

Proyecto del curso **Tópicos Avanzados en Desarrollo de Software** (USAT). Repositorio único con las tres partes del sistema:

| Carpeta | Qué es | Tecnología |
|---|---|---|
| [`sistema-topicos/`](sistema-topicos) | Sistema web (panel de administración) y API para las apps móviles | Laravel 13, AdminLTE, MySQL, Docker |
| [`mobile_conductor/`](mobile_conductor) | App del conductor: programaciones, recorrido con GPS en segundo plano (Avance 08) | Expo (React Native + TypeScript) |
| [`mobile_ciudadano/`](mobile_ciudadano) | App del ciudadano: zona, programaciones, seguimiento en vivo y calificación (Avance 09) | Expo (React Native + TypeScript) |

```
App conductor ─┐
               ├─ HTTP + token (Sanctum) ─▶ Laravel (/api/mobile, /api/citizen) ─▶ MySQL
App ciudadano ─┘                              ▲
                          Panel web (navegador)┘
```

Las dos apps usan la **misma base de datos** que el panel web a través de la API de `sistema-topicos/routes/api.php`.

## Sistema web

```powershell
cd sistema-topicos
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
php artisan serve --host=0.0.0.0 --port=8000
```

**Con Docker:** todo lo de Docker (Dockerfile, docker-compose y la guía) está dentro de `sistema-topicos`.
Los comandos se ejecutan desde esa carpeta; ver [`sistema-topicos/DOCKER_GUIDE.md`](sistema-topicos/DOCKER_GUIDE.md).
La imagen solo incluye el sistema web: las apps móviles se distribuyen como APK.

## Apps móviles

```powershell
cd mobile_conductor   # o mobile_ciudadano
npm install
npx expo start        # escanear el QR con Expo Go
```

En la pantalla de ingreso, ⚙ → IP de la PC con el servidor (ej. `192.168.1.50:8000`).
APK: `npx eas-cli@latest build -p android --profile preview`.
Más detalle en el README de cada app.

## CI

`.github/workflows/ci.yml` ejecuta las pruebas de Laravel y verifica que las dos apps compilen (TypeScript)
en cada push o pull request a `main` y `develop`.
