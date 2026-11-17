# RSU Conductor — App móvil (Avance 08)

App Android para el conductor del **Sistema informático para la gestión del recojo de residuos sólidos**
(curso Tópicos Avanzados en Desarrollo de Software, USAT). Hecha con **Expo (React Native + TypeScript)**
y con la misma identidad visual del panel web "Chiclayo Limpia / Gestión RSU".

Trabaja siempre contra **la base de datos real** a través de la API móvil que vive en el proyecto Laravel
(`sistema-topicos/routes/api.php` → `/api/mobile/...`), con tu servidor local por Wi-Fi o con el sistema desplegado.

## Pantallas

| # | Pantalla | Archivo |
|---|---|---|
| 1 | Login (correo y contraseña del módulo de Personal) | `src/app/login.tsx` |
| 2 | Mis programaciones | `src/app/(app)/programaciones.tsx` |
| 3–4 | Programación de hoy + asistencia + confirmación | `src/app/(app)/hoy.tsx` |
| 5 | Recorrido en curso (GPS cada 5 s + mapa en vivo) | `src/app/(app)/recorrido.tsx` |
| 6–7 | Finalizar recorrido + confirmación | `src/app/(app)/finalizar.tsx` |
| 8 | Historial de recorridos | `src/app/(app)/historial/index.tsx` |
| 9 | Detalle del recorrido (trayectoria en el mapa) | `src/app/(app)/historial/[id].tsx` |
| — | Perfil del conductor (datos, licencia, contrato, resumen) | `src/app/(app)/perfil.tsx` |

## 1. Correr la app (Expo Go)

Requisitos: Node.js 20 o superior y **Expo Go** actualizado en el celular (el proyecto usa Expo SDK 58).

```powershell
cd mobile_conductor
npm install
npx expo start
```

Escanea el QR con Expo Go (celular y PC en la misma red Wi-Fi; si no conecta, `npx expo start --tunnel`).

## 2. Conectarla a tu base de datos local por Wi-Fi

**En la PC, dentro de `sistema-topicos`:**

```powershell
php artisan migrate        # agrega operations.driver_observation (observación del conductor)
php artisan storage:link   # para que se vean las fotos del personal (si no lo hiciste antes)
php artisan serve --host=0.0.0.0 --port=8000
```

`--host=0.0.0.0` es obligatorio: sin eso Laravel solo acepta conexiones de la misma PC.

**Averigua la IP de tu PC:** `ipconfig` → "Dirección IPv4" del adaptador Wi-Fi (ej. `192.168.1.50`).

**Firewall de Windows:** la primera vez puede salir un aviso para PHP; acepta "Redes privadas".
Si no salió y el celular no conecta, abre PowerShell **como administrador**:

```powershell
New-NetFirewallRule -DisplayName "Laravel 8000" -Direction Inbound -Protocol TCP -LocalPort 8000 -Action Allow -Profile Private
```

(La red Wi-Fi debe estar marcada como **Privada** en Windows.)

**En la app:** pantalla de login → ⚙ (arriba a la derecha) → escribe `192.168.1.50:8000` →
**Probar conexión** → **Guardar**.

**Con qué cuenta entrar** (cualquiera de las dos):

- El **correo y contraseña del registro en Gestión de personal**, con función **Conductor** y activo.
  Los conductores de los seeders tienen contraseña `123456` (PersonnelSeeder) o su DNI
  (AddMoreDriversAndAssistantsSeeder / AddTenPersonnelSeeder).
- Un **usuario del panel (Gestión de usuarios)** cuyo **DNI** coincida con un personal de función Conductor.
  Si el DNI no está en Personal como Conductor, la app lo explica en el mensaje de error.

**Qué datos ve:** las operaciones (Programaciones → Operación del día) donde esa persona es el conductor
(`operations.driver_id` o tripulación con rol Conductor):

- "Mis programaciones": de hoy en adelante, en estado PROGRAMADA / REPROGRAMADO, más la que esté EN_RECORRIDO.
- "Programación de hoy": la asistencia sale de `operation_crews`, sincronizada con las marcaciones reales
  (módulo Asistencias) igual que en el panel. Si el panel no permitiría iniciar (alguien faltó, vehículo no
  disponible, vacaciones...), la app muestra los mismos motivos y el botón queda deshabilitado.
- Al iniciar, la operación pasa a **EN_RECORRIDO**; los puntos GPS se guardan en **`operation_gps_points`**,
  así que el **monitoreo del panel web** muestra el recorrido del camión en tiempo real.
- Al finalizar, pasa a **FINALIZADA** con la hora real y la observación del conductor.

## 3. Generar el APK (GPS con la pantalla apagada)

Expo Go solo registra la ubicación con la app abierta. El APK levanta un servicio en primer plano
("Recorrido en curso") que sigue registrando cada 5 s con la pantalla apagada.

```powershell
npx eas-cli@latest login
npx eas-cli@latest build -p android --profile preview
```

Al terminar da un enlace para instalar el `.apk`. La dirección del servidor **no** queda fija en el APK:
se cambia en ⚙ Conexión, así que el mismo APK sirve para tu PC o para el servidor desplegado.

## Cómo funciona

- **GPS** (`src/tracking/`): APK → `startLocationUpdatesAsync` con servicio en primer plano; Expo Go →
  `watchPositionAsync`. Cada punto se guarda primero en el teléfono y se envía en lotes de 6 (~30 s);
  sin internet no se pierde nada, se reenvía después en bloques de hasta 300.
- **Mapa** (`src/components/map/`): Leaflet **incluido en la app** (no se descarga de un CDN) + mosaicos de
  OpenStreetMap/CARTO. Sin internet muestra un aviso pero sigue dibujando la ruta y el perímetro de la zona.
  Si actualizas `leaflet`, regenera con `node scripts/generate-leaflet.mjs`.
- **Conexión** (`src/serverConfig.ts`): dirección del servidor guardada en el teléfono, editable desde ⚙.
- **Diseño** (`src/theme.ts`): tokens de `public/css/admin/crud-base.css` del panel (azul `#002448`,
  acento `#f4c20d`, Inter), logo Chiclayo Limpia y la mascota.

## Estructura

```
src/
  app/                 pantallas (Expo Router: cada archivo es una ruta)
  api/                 http.ts (rutas), client.ts (fetch + token + errores), types.ts
  auth/                sesión (token de Sanctum en SecureStore)
  tracking/            GPS en segundo plano y cola offline de puntos
  components/          UI, mapa, menú lateral, ⚙ Conexión
  serverConfig.ts      dirección del servidor
  theme.ts             colores y tipografía del panel web
  config.ts            intervalos y valores por defecto
```

## Comandos

```powershell
npx expo start          # servidor de desarrollo
npx tsc --noEmit        # verificación de tipos
npx expo install <pkg>  # instalar dependencias compatibles con el SDK
```
