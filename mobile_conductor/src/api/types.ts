/**
 * Tipos de datos que intercambia la app con la API.
 * Usan snake_case para coincidir 1:1 con el JSON que devuelve Laravel.
 * El contrato completo (rutas, ejemplos) está en API_CONTRACT.md.
 */

export interface Driver {
  id: number;
  name: string; // "Juan Pérez"
  dni: string;
  email: string;
  photo_url: string | null;
}

export interface LoginResponse {
  token: string; // token de Sanctum (Bearer)
  user: Driver;
}

export interface Shift {
  id: number;
  name: string; // "Mañana"
  start_time: string; // "06:00"
  end_time: string; // "14:00"
}

export interface Vehicle {
  id: number;
  name: string; // "Camión 01"
  plate: string; // "ABC-123"
  code?: string;
}

export interface Zone {
  id: number;
  name: string; // "Zona Norte"
  /** Perímetro de la zona [[lat, lng], ...] (módulo Zonas); se dibuja en el mapa. */
  coordinates?: [number, number][];
}

export interface Helper {
  id: number;
  name: string;
}

/** Una programación asignada al conductor (item de "Mis programaciones"). */
export interface Schedule {
  id: number;
  code?: string; // "OP-2026-0012"
  status?: string; // estado en la web: PROGRAMADA, REPROGRAMADO, EN_RECORRIDO...
  date: string; // "2026-11-06" (fecha de la ocurrencia que se muestra)
  zone: Zone;
  vehicle: Vehicle;
  shift: Shift;
  days: string[]; // ["Lun", "Mar", "Mié", "Jue", "Vie"]
  helpers: Helper[];
}

export type AttendanceStatus = 'present' | 'absent' | 'pending';

export interface AttendanceEntry {
  employee_id: number;
  name: string;
  role: 'driver' | 'helper';
  is_me: boolean;
  status: AttendanceStatus;
}

/** Respuesta de "Programación de hoy". schedule = null si no hay. */
export interface TodaySchedule {
  date: string;
  schedule: Schedule | null;
  attendance: AttendanceEntry[];
  all_present: boolean;
  /** Si ya hay un recorrido iniciado y sin finalizar para esta programación. */
  active_route_id: number | null;
  /** Motivos por los que aún no se puede iniciar (mismas reglas que el panel web). */
  blocking_reasons?: string[];
}

export type RouteStatus = 'scheduled' | 'in_progress' | 'completed' | 'cancelled';

export interface RoutePoint {
  latitude: number;
  longitude: number;
  accuracy: number | null;
  speed: number | null;
  recorded_at: string; // ISO 8601
}

export interface RouteSummary {
  id: number;
  code?: string;
  schedule_id: number;
  status: RouteStatus;
  started_at: string; // ISO 8601
  ended_at: string | null;
  zone: Zone;
  vehicle: Vehicle;
  shift: Shift;
  helpers: Helper[];
  observation: string | null;
}

export interface RouteDetail extends RouteSummary {
  points: RoutePoint[];
}

export interface StartRouteResponse {
  route: RouteSummary;
}

/** Perfil completo del conductor (GET /me). */
export interface DriverProfile extends Driver {
  first_name?: string;
  last_name?: string;
  phone?: string | null;
  address?: string | null;
  birth_date?: string | null;
  personnel_type?: string | null;
  license?: {
    number: string;
    category: string;
    issue_date: string | null;
    expiration_date: string | null;
    expired: boolean;
  } | null;
  contract?: {
    type: string | null;
    start_date: string | null;
    end_date: string | null;
  } | null;
  stats?: {
    completed_routes: number;
    completed_this_month: number;
    upcoming_schedules: number;
  };
}
