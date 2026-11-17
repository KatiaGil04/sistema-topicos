import { request } from './client';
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
import type { RsuApi } from './index';

/**
 * Implementación real: llama a la API de Laravel.
 * Cada método corresponde a una ruta de API_CONTRACT.md.
 */
export const httpApi: RsuApi = {
  login: (email, password, deviceName) =>
    request<LoginResponse>('POST', '/login', { email, password, device_name: deviceName }),

  logout: () => request<void>('POST', '/logout'),

  me: () => request<DriverProfile>('GET', '/me'),

  getSchedules: () => request<Schedule[]>('GET', '/schedules'),

  getToday: (scheduleId) =>
    request<TodaySchedule>('GET', scheduleId ? `/schedules/${scheduleId}/today` : '/schedules/today'),

  startRoute: (scheduleId, startedAt) =>
    request<StartRouteResponse>('POST', '/routes', { schedule_id: scheduleId, started_at: startedAt }),

  sendPoints: (routeId, points: RoutePoint[]) =>
    request<{ saved: number }>('POST', `/routes/${routeId}/points`, { points }),

  finishRoute: (routeId, observation, endedAt) =>
    request<RouteSummary>('POST', `/routes/${routeId}/finish`, { observation, ended_at: endedAt }),

  getRoutes: () => request<RouteSummary[]>('GET', '/routes'),

  getRoute: (routeId) => request<RouteDetail>('GET', `/routes/${routeId}`),
};
