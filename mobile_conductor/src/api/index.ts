import { httpApi } from './http';
import type {
  DriverProfile,
  LoginResponse,
  RouteDetail,
  RoutePoint,
  RouteSummary,
  Schedule,
  StartRouteResponse,
  TodaySchedule,
} from './types';

/** Lo que la app necesita del backend. Las pantallas solo conocen esta interfaz. */
export interface RsuApi {
  login(email: string, password: string, deviceName: string): Promise<LoginResponse>;
  logout(): Promise<void>;
  me(): Promise<DriverProfile>;
  getSchedules(): Promise<Schedule[]>;
  /** Sin scheduleId → la programación de hoy del conductor. */
  getToday(scheduleId?: number): Promise<TodaySchedule>;
  startRoute(scheduleId: number, startedAt: string): Promise<StartRouteResponse>;
  sendPoints(routeId: number, points: RoutePoint[]): Promise<{ saved: number }>;
  finishRoute(routeId: number, observation: string, endedAt: string): Promise<RouteSummary>;
  getRoutes(): Promise<RouteSummary[]>;
  getRoute(routeId: number): Promise<RouteDetail>;
}

/** API real de Laravel (/api/mobile). La dirección del servidor se configura en ⚙ Conexión. */
export const api: RsuApi = httpApi;

export * from './types';
export { ApiError, errorMessage } from './client';
