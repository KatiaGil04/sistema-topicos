# API móvil del conductor — `/api/mobile`

**Ya implementada** en `sistema-topicos` y probada (`tests/Feature/MobileApiTest.php`, 15 pruebas).
Este documento describe lo que la app espera, para quien la mantenga o despliegue.

## Archivos en Laravel

| Archivo | Qué hace |
|---|---|
| `routes/api.php` | Grupo `prefix('mobile')`; todo menos login con `auth:sanctum` |
| `app/Http/Controllers/Api/Mobile/AuthController.php` | login, logout, perfil (`/me`) |
| `app/Http/Controllers/Api/Mobile/ScheduleController.php` | Mis programaciones, Programación de hoy |
| `app/Http/Controllers/Api/Mobile/RouteController.php` | Iniciar, puntos GPS, finalizar, historial, detalle |
| `app/Support/MobileOperationPresenter.php` | Arma el JSON a partir de `Operation` |
| `app/Models/Personnel.php` | **Único cambio a un archivo existente:** `use HasApiTokens;` |
| `database/migrations/2026_11_07_100000_add_driver_observation_to_operations_table.php` | Columna `operations.driver_observation` |

## Cómo se mapea a la base de datos

| App | Base de datos |
|---|---|
| Conductor (login) | `personnels` con `personnel_types.name = 'Conductor'` y `status = 1`. Se entra con el correo y contraseña de Personal, **o** con un `users` del panel cuyo `dni` coincide con ese personal |
| Token | `personal_access_tokens` (Sanctum, `tokenable_type = App\Models\Personnel`) |
| Programación | una fila de `operations` (una fecha) donde `driver_id` = el conductor o su tripulación activa tiene rol Conductor |
| Asistencia | `operation_crews.attendance_status` tras `Operation::syncCrewAttendances()` (marcaciones reales de `attendances`) |
| ¿Puede iniciar? | `Operation::canStart()` — las mismas reglas que "Operación del día" en el panel |
| Iniciar / Finalizar | `Operation::start()` → `EN_RECORRIDO`; `Operation::finish()` → `FINALIZADA` |
| Puntos GPS | `operation_gps_points` (los ve el monitoreo del panel) |
| Observación final | `operations.driver_observation` (no toca `notes`, que usa Programaciones) |
| Perfil | `personnels` + `driver_profiles` (licencia) + `contracts` activo |

## Reglas generales

- Cabeceras: `Accept: application/json`, `Authorization: Bearer <token>`.
- Errores en el formato normal de Laravel (`bootstrap/app.php` ya fuerza JSON en `api/*`):
  `401` → la app vuelve al login; `422` → `{ "message": "...", "errors": {...} }`; `404` si la
  operación no es del conductor.
- Fechas ISO 8601 con zona (`2026-11-07T06:15:00-05:00`); horas de turno `HH:mm`. Zona horaria: `America/Lima`.

## Endpoints

| Método y ruta | Pantalla | Respuesta |
|---|---|---|
| `POST /login` `{email, password, device_name}` | Login | `{ token, user: Driver }` (throttle 10/min) |
| `POST /logout` | Menú / Perfil | `204` |
| `GET /me` | Perfil | `DriverProfile` |
| `GET /schedules` | Mis programaciones | `Schedule[]` (hoy en adelante PROGRAMADA/REPROGRAMADO + la EN_RECORRIDO) |
| `GET /schedules/today` | Programación de hoy | `TodaySchedule` (la EN_RECORRIDO o la próxima de hoy) |
| `GET /schedules/{operation}/today` | Programación de hoy (desde la lista) | `TodaySchedule` |
| `POST /schedules/{operation}/attendance` | Programación de hoy → "Marcar mi asistencia" | `TodaySchedule` actualizado. Registra en `attendances` la asistencia **del conductor que usa la app** (entrada, presente, turno de la operación). `422` si no es el día, si la programación ya finalizó o se canceló, o si ya marcó en ese turno |
| `POST /routes` `{schedule_id}` | Iniciar recorrido | `201 { route }` (si ya estaba en curso: `200` con la misma) |
| `POST /routes/{operation}/points` `{points: RoutePoint[]}` | Recorrido en curso | `{ saved }` (máx. 500 por envío; solo EN_RECORRIDO) |
| `POST /routes/{operation}/finish` `{observation}` | Finalizar | `RouteSummary` (observación obligatoria, máx. 500) |
| `GET /routes` | Historial | `RouteSummary[]` (FINALIZADA/CANCELADA, recientes primero) |
| `GET /routes/{operation}` | Detalle | `RouteSummary + points[]` |

## Objetos

```jsonc
// Driver
{ "id": 7, "name": "Rosa Quispe Távara", "dni": "45678912", "email": "rosa@rsu.pe", "photo_url": "http://…/storage/…" }

// Schedule
{
  "id": 12, "code": "OP-2026-0012", "date": "2026-11-07", "status": "PROGRAMADA",
  "zone":    { "id": 3, "name": "Zona Norte - JLO", "coordinates": [[-6.762, -79.842], …] },
  "vehicle": { "id": 1, "name": "Compactadora 01", "plate": "ABC-123", "code": "CMP-001" },
  "shift":   { "id": 1, "name": "Mañana", "start_time": "06:00", "end_time": "14:00" },
  "days": ["Lun", "Mié", "Vie"],
  "helpers": [{ "id": 8, "name": "Carlos López" }, { "id": 9, "name": "Luis García" }]
}

// TodaySchedule
{
  "date": "2026-11-07", "schedule": { Schedule } | null,
  "attendance": [
    { "employee_id": 7, "name": "Conductor (Tú)", "full_name": "Rosa Quispe Távara", "dni": "45678912", "role": "driver", "is_me": true, "status": "present" },
    { "employee_id": 9, "name": "Luis García", "full_name": "Luis García", "dni": "41234567", "role": "helper", "is_me": false, "status": "absent" }
  ],
  "all_present": false,
  "active_route_id": null,
  "blocking_reasons": ["El tripulante Luis García (Ayudante) no tiene asistencia confirmada (Estado: falto)."],
  "can_mark_attendance": false   // true si es hoy, no finalizó y el conductor aún no figura como presente
}

// RouteSummary (status: scheduled | in_progress | completed | cancelled)
{ "id": 12, "schedule_id": 12, "code": "OP-2026-0012", "status": "completed",
  "started_at": "2026-11-07T06:05:00-05:00", "ended_at": "2026-11-07T13:58:00-05:00",
  "zone": {…}, "vehicle": {…}, "shift": {…}, "helpers": […], "observation": "Sin incidencias." }

// RoutePoint
{ "latitude": -6.7714, "longitude": -79.8409, "accuracy": null, "speed": 4.2, "recorded_at": "2026-11-07T06:05:05-05:00" }

// DriverProfile = Driver + …
{ "first_name": "Rosa", "last_name": "Quispe Távara", "phone": "987111222", "address": "…", "birth_date": "1990-03-21",
  "personnel_type": "Conductor",
  "license": { "number": "Q45678912", "category": "A-IIIc", "issue_date": "2024-01-10", "expiration_date": "2030-01-10", "expired": false },
  "contract": { "type": "Permanente", "start_date": "2025-03-01", "end_date": null },
  "stats": { "completed_routes": 12, "completed_this_month": 4, "upcoming_schedules": 3 } }
```

## Desplegar

Al subir el proyecto a un servidor no hay que cambiar nada en la app: en ⚙ Conexión se escribe el
dominio (`https://rsu.midominio.com`). Recuerda correr `php artisan migrate` allí también.
