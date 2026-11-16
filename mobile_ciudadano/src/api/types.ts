/** Tipos de la API del ciudadano (/api/citizen). Contrato completo: API_CONTRACT.md */

export interface Zone {
  id: number;
  name: string;
  sector: string | null;
  description: string | null;
  /** Perímetro [[lat, lng], ...] */
  coordinates: [number, number][];
}

export interface Citizen {
  id: number;
  dni: string;
  first_name: string;
  last_name: string;
  full_name: string;
  email: string;
  zone: Zone | null;
  ratings_count: number;
  member_since: string | null;
}

export interface AuthResponse {
  token: string;
  citizen: Citizen;
}

export interface RegisterData {
  dni: string;
  first_name: string;
  last_name: string;
  email: string;
  password: string;
  zone_id: number | null;
  device_name?: string;
}

export type ScheduleStatus = 'scheduled' | 'in_progress' | 'completed' | 'cancelled';

export interface Shift {
  id: number;
  name: string;
  start_time: string;
  end_time: string;
}

export interface Vehicle {
  id: number;
  name: string;
  plate: string;
  code: string;
}

export interface RatingSummary {
  average: number | null;
  count: number;
  mine: { rating: number; comment: string | null } | null;
}

export interface ScheduleSummary {
  id: number;
  code: string;
  date: string; // YYYY-MM-DD
  status: ScheduleStatus;
  zone: { id: number; name: string };
  vehicle: Vehicle;
  shift: Shift;
  started_at: string | null;
  ended_at: string | null;
  rating: RatingSummary;
}

export interface ScheduleDetail extends ScheduleSummary {
  zone_detail: Zone | null;
  driver: string | null;
  helpers: { id: number; name: string }[];
  can_rate: boolean;
}

export interface MonthSchedules {
  month: string; // YYYY-MM
  zone: Zone | null;
  schedules: ScheduleSummary[];
}

export interface GpsPoint {
  latitude: number;
  longitude: number;
  speed: number | null;
  recorded_at: string;
}

export interface Tracking {
  id: number;
  status: ScheduleStatus;
  started_at: string | null;
  ended_at: string | null;
  zone: Zone | null;
  vehicle: Vehicle;
  points: GpsPoint[];
  last_point: GpsPoint | null;
}
