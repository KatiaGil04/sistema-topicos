# RSU Ciudadano — App móvil (Avance 09)

App Android para el **ciudadano** del Sistema de gestión del recojo de residuos sólidos (Tópicos Avanzados
en Desarrollo de Software, USAT). Misma tecnología e identidad visual que la app del conductor
(`../mobile_conductor`): **Expo (React Native + TypeScript)**, mapas Leaflet + OpenStreetMap sin API key.

Trabaja contra **la base de datos real** mediante la API del ciudadano del proyecto Laravel
(`sistema-topicos/routes/api.php` → `/api/citizen/...`).

## Pantallas

| # | Pantalla del Avance 09 | Archivo |
|---|---|---|
| 1 | Acceso al sistema (correo y contraseña) y Registro de Ciudadano | `src/app/login.tsx`, `src/app/registro.tsx` |
| 2 | Encontrar zona según ubicación | `src/app/zona.tsx` |
| 3 | Mis programaciones (de mi zona, por mes) | `src/app/(tabs)/inicio.tsx` |
| 4 | Detalle de la programación | `src/app/programacion/[id].tsx` |
| 5 | Seguimiento del recorrido (camión en vivo, cada 5 s) | `src/app/seguimiento/[id].tsx` |
| 6 | Calificar el servicio | `src/app/calificar/[id].tsx` |
| 7 | Historial de recorridos | `src/app/(tabs)/historial.tsx` |
| 8 | Detalle del recorrido | `src/app/recorrido/[id].tsx` |
| — | Perfil (datos, cambiar zona, cerrar sesión) | `src/app/(tabs)/perfil.tsx` |

## 1. Preparar Laravel (una sola vez)

Dentro de `sistema-topicos`:

```powershell
php artisan migrate     # crea las tablas citizens y service_ratings
php artisan serve --host=0.0.0.0 --port=8000
```

Para ver algo en el mapa, las **zonas** deben tener su perímetro dibujado (módulo Zonas) y las
**operaciones** deben tener `zone_id` (las de Programación ya lo tienen).

## 2. Correr la app (Expo Go)

```powershell
cd mobile_ciudadano
npm install
npx expo start
```

Escanea el QR con Expo Go. En la pantalla de acceso toca ⚙ y escribe la IP de tu PC
(`ipconfig` → Dirección IPv4), por ejemplo `192.168.1.50:8000` → Probar conexión → Guardar.
Es la misma configuración que en la app del conductor (mismo firewall, misma red Wi-Fi).

El ciudadano **se registra desde la app** (no se crea en el panel). Las cuentas quedan en la tabla `citizens`,
separada de los usuarios del panel y del personal.

## 3. Demostración completa con las dos apps

1. **Ciudadano:** regístrate eligiendo la zona (o "Usar mi ubicación actual"). En *Mis programaciones*
   aparecen los recojos programados de esa zona.
2. **Conductor** (otro celular o el mismo con la otra app): inicia el recorrido de una operación de esa zona.
3. **Ciudadano:** la programación pasa a **En curso** → *Ver recorrido en mapa*: se ve el camión moverse
   cada 5 s, el trazo y tu ubicación.
4. **Conductor:** finaliza el recorrido.
5. **Ciudadano:** aparece "¡Recorrido finalizado!" → califica de 1 a 5 estrellas con comentario.
   En *Historial* se ve el promedio de todos los vecinos y tu calificación.

## 4. Reglas de negocio

- Solo se puede calificar un recorrido **FINALIZADO** de **tu zona**; una calificación por ciudadano y
  recorrido (se puede corregir después).
- La zona se encuentra con la ubicación del teléfono (punto dentro del polígono de la zona, el mismo
  que se dibuja en el módulo Zonas del panel).
- El token del ciudadano no sirve en la API del conductor y viceversa (middleware `mobile.actor`).

## 5. Generar el APK

```powershell
npx eas-cli@latest login
npx eas-cli@latest build -p android --profile preview
```

A diferencia del conductor, esta app **no necesita ubicación en segundo plano**: solo la usa con la app
abierta (encontrar la zona y mostrar "Tu ubicación"), así que también funciona completa en Expo Go.

## Estructura

```
src/
  api/          cliente HTTP (token Sanctum) y endpoints /api/citizen
  auth/         sesión persistente (token cifrado con SecureStore)
  components/   UI con los colores del panel web, mapa (CityMap + map/mapHtml.ts), formularios
  app/          pantallas (expo-router)
```
