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

export interface RsuApi {
  login(email: string, password: string, deviceName: string): Promise<LoginResponse>;
  logout(): Promise<void>;
  me(): Promise<DriverProfile>;
  getSchedules(): Promise<Schedule[]>;
  getToday(scheduleId?: number): Promise<TodaySchedule>;
  markAttendance(scheduleId: number): Promise<TodaySchedule>;
  startRoute(scheduleId: number, startedAt: string): Promise<StartRouteResponse>;
  sendPoints(routeId: number, points: RoutePoint[]): Promise<{ saved: number }>;
  finishRoute(routeId: number, observation: string, endedAt: string): Promise<RouteSummary>;
  getRoutes(): Promise<RouteSummary[]>;
  getRoute(routeId: number): Promise<RouteDetail>;
}

export const api: RsuApi = httpApi;

export * from './types';
export { ApiError, errorMessage } from './client';
