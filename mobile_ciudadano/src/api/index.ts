import { request } from './client';
import type {
  AuthResponse,
  Citizen,
  MonthSchedules,
  RegisterData,
  ScheduleDetail,
  ScheduleSummary,
  Tracking,
  Zone,
} from './types';

/** Endpoints de /api/citizen (Laravel: app/Http/Controllers/Api/Citizen). */
export const api = {
  login: (email: string, password: string, device_name: string) =>
    request<AuthResponse>('POST', '/login', { email, password, device_name }),
  register: (data: RegisterData) => request<AuthResponse>('POST', '/register', data),
  logout: () => request<void>('POST', '/logout'),
  me: () => request<Citizen>('GET', '/me'),
  setZone: (zoneId: number) => request<Citizen>('PUT', '/me/zone', { zone_id: zoneId }),

  zones: () => request<Zone[]>('GET', '/zones'),
  locateZone: (latitude: number, longitude: number) =>
    request<{ zone: Zone | null }>('GET', `/zones/locate?latitude=${latitude}&longitude=${longitude}`),

  schedules: (month: string) => request<MonthSchedules>('GET', `/schedules?month=${month}`),
  schedule: (id: number) => request<ScheduleDetail>('GET', `/schedules/${id}`),
  tracking: (id: number) => request<Tracking>('GET', `/schedules/${id}/tracking`),
  rate: (id: number, rating: number, comment: string) =>
    request<ScheduleDetail>('POST', `/schedules/${id}/rating`, { rating, comment: comment.trim() || null }),
  history: () => request<ScheduleSummary[]>('GET', '/history'),
};
