# API del ciudadano — `/api/citizen` (Avance 09)

Implementada en `sistema-topicos` (`app/Http/Controllers/Api/Citizen`, `app/Support/CitizenOperationPresenter.php`)
y probada en `tests/Feature/CitizenApiTest.php`. Todas las respuestas son JSON; los errores de validación
devuelven 422 con `{ message, errors }`.

Autenticación: token de **Sanctum** (`Authorization: Bearer <token>`) de la tabla `citizens`.

## Públicos

| Método | Ruta | Cuerpo / parámetros | Respuesta |
|---|---|---|---|
| POST | `/register` | `dni` (8 dígitos), `first_name`, `last_name`, `email`, `password` (mín. 8), `zone_id?`, `device_name?` | 201 `{ token, citizen }` |
| POST | `/login` | `email`, `password`, `device_name?` | `{ token, citizen }` |
| GET | `/zones` | — | `Zone[]` |
| GET | `/zones/locate` | `latitude`, `longitude` | `{ zone: Zone \| null }` |

## Con token

| Método | Ruta | Descripción |
|---|---|---|
| POST | `/logout` | Revoca el token actual. |
| GET | `/me` | `Citizen` |
| PUT | `/me/zone` | `{ zone_id }` → `Citizen` |
| GET | `/schedules?month=YYYY-MM` | Programaciones de la zona del ciudadano en el mes: `{ month, zone, schedules: ScheduleSummary[] }` |
| GET | `/schedules/{id}` | `ScheduleDetail` (conductor, ayudantes, perímetro de la zona, `can_rate`) |
| GET | `/schedules/{id}/tracking` | `{ id, status, started_at, ended_at, zone, vehicle, points[], last_point }` |
| POST | `/schedules/{id}/rating` | `{ rating: 1..5, comment? }` → `ScheduleDetail`. 422 si no está finalizado, 403 si no es de tu zona. |
| GET | `/history` | Recorridos FINALIZADOS de tu zona (y los que calificaste): `ScheduleSummary[]` |

## Tipos

```ts
Zone = { id, name, sector, description, coordinates: [lat, lng][] }
Citizen = { id, dni, first_name, last_name, full_name, email, zone: Zone | null, ratings_count, member_since }
ScheduleSummary = {
  id, code, date: 'YYYY-MM-DD',
  status: 'scheduled' | 'in_progress' | 'completed' | 'cancelled',   // PROGRAMADA/REPROGRAMADO, EN_RECORRIDO, FINALIZADA, CANCELADA
  zone: { id, name }, vehicle: { id, name, plate, code }, shift: { id, name, start_time, end_time },
  started_at, ended_at,
  rating: { average: number | null, count, mine: { rating, comment } | null }
}
ScheduleDetail = ScheduleSummary & { zone_detail: Zone, driver: string | null, helpers: {id, name}[], can_rate: boolean }
```

## Tablas nuevas

- `citizens`: dni (único), first_name, last_name, email (único), password, zone_id, status.
- `service_ratings`: operation_id, citizen_id, rating (1–5), comment; único (operation_id, citizen_id).
