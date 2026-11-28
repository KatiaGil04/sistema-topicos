
export interface Driver {
  id: number;
  name: string;
  dni: string;
  email: string;
  photo_url: string | null;
}

export interface LoginResponse {
  token: string;
  user: Driver;
}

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
  code?: string;
}

export interface Zone {
  id: number;
  name: string;
  coordinates?: [number, number][];
}

export interface Helper {
  id: number;
  name: string;
}

export interface Schedule {
  id: number;
  code?: string;
  status?: string;
  date: string;
  zone: Zone;
  vehicle: Vehicle;
  shift: Shift;
  days: string[];
  helpers: Helper[];
}

export type AttendanceStatus = 'present' | 'absent' | 'pending';

export interface AttendanceEntry {
  employee_id: number;
  name: string;
  full_name?: string;
  dni?: string | null;
  role: 'driver' | 'helper';
  is_me: boolean;
  status: AttendanceStatus;
}

export interface TodaySchedule {
  date: string;
  schedule: Schedule | null;
  attendance: AttendanceEntry[];
  all_present: boolean;
  active_route_id: number | null;
  blocking_reasons?: string[];
  can_mark_attendance?: boolean;
}

export type RouteStatus = 'scheduled' | 'in_progress' | 'completed' | 'cancelled';

export interface RoutePoint {
  latitude: number;
  longitude: number;
  accuracy: number | null;
  speed: number | null;
  recorded_at: string;
}

export interface RouteSummary {
  id: number;
  code?: string;
  schedule_id: number;
  status: RouteStatus;
  started_at: string;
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
