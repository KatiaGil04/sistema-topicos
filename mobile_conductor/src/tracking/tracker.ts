import * as Location from 'expo-location';
import * as TaskManager from 'expo-task-manager';
import { api } from '../api';
import { ApiError } from '../api/client';
import type { RoutePoint, RouteSummary } from '../api/types';
import { POINTS_BATCH_SIZE, POINTS_MAX_PER_REQUEST, TRACKING_INTERVAL_MS } from '../config';
import { routeStore, type ActiveRoute, type TrackingMode } from './routeStore';

export const LOCATION_TASK = 'rsu-route-location';

type Listener = (points: RoutePoint[]) => void;
const listeners = new Set<Listener>();

export function subscribeToPoints(listener: Listener): () => void {
  listeners.add(listener);
  return () => listeners.delete(listener);
}

function toPoint(loc: Location.LocationObject): RoutePoint {
  return {
    latitude: loc.coords.latitude,
    longitude: loc.coords.longitude,
    accuracy: loc.coords.accuracy ?? null,
    speed: loc.coords.speed ?? null,
    recorded_at: new Date(loc.timestamp).toISOString(),
  };
}

async function handleLocations(locations: Location.LocationObject[]) {
  if (!locations.length) return;
  const active = await routeStore.getActive();
  if (!active) return;
  const points = locations.map(toPoint);
  const pendingCount = await routeStore.append(points);
  listeners.forEach((l) => l(points));
  if (pendingCount >= POINTS_BATCH_SIZE) await flushPoints();
}

TaskManager.defineTask<{ locations: Location.LocationObject[] }>(LOCATION_TASK, async ({ data, error }) => {
  if (error) {
    console.warn('[GPS] error en la tarea de ubicación:', error.message);
    return;
  }
  if (data?.locations) await handleLocations(data.locations);
});

let flushing: Promise<boolean> | null = null;

export function flushPoints(): Promise<boolean> {
  if (flushing) return flushing;
  flushing = (async () => {
    try {
      const active = await routeStore.getActive();
      if (!active) return true;
      for (;;) {
        const pending = await routeStore.getPending();
        if (pending.length === 0) return true;
        const chunk = pending.slice(0, POINTS_MAX_PER_REQUEST);
        await api.sendPoints(active.route.id, chunk);
        await routeStore.dropSent(chunk.length);
      }
    } catch (e) {
      console.warn('[GPS] no se pudieron enviar los puntos, se reintentará:', e);
      return false;
    } finally {
      flushing = null;
    }
  })();
  return flushing;
}

let foregroundSub: Location.LocationSubscription | null = null;

export class PermissionDeniedError extends Error {}

async function ensurePermissions(): Promise<boolean> {
  const fg = await Location.requestForegroundPermissionsAsync();
  if (fg.status !== 'granted') {
    throw new PermissionDeniedError(
      'Se necesita permiso de ubicación para registrar el recorrido. Actívalo en los ajustes del teléfono.',
    );
  }
  if (!(await Location.hasServicesEnabledAsync())) {
    throw new PermissionDeniedError('El GPS del teléfono está apagado. Enciéndelo para iniciar el recorrido.');
  }
  try {
    const bg = await Location.requestBackgroundPermissionsAsync();
    return bg.status === 'granted';
  } catch {
    return false;
  }
}

async function startUpdates(): Promise<TrackingMode> {
  const canBackground = await ensurePermissions();

  if (canBackground) {
    try {
      await Location.startLocationUpdatesAsync(LOCATION_TASK, {
        accuracy: Location.Accuracy.High,
        timeInterval: TRACKING_INTERVAL_MS,
        distanceInterval: 0,
        pausesUpdatesAutomatically: false,
        showsBackgroundLocationIndicator: true,
        foregroundService: {
          notificationTitle: 'Recorrido en curso',
          notificationBody: 'Registrando ubicación cada 5 segundos…',
          notificationColor: '#002448',
          killServiceOnDestroy: false,
        },
      });
      return 'background';
    } catch (e) {
      console.warn('[GPS] sin modo segundo plano (¿Expo Go?), se usa primer plano:', e);
    }
  }

  foregroundSub?.remove();
  foregroundSub = await Location.watchPositionAsync(
    { accuracy: Location.Accuracy.High, timeInterval: TRACKING_INTERVAL_MS, distanceInterval: 0 },
    (loc) => void handleLocations([loc]),
  );
  return 'foreground';
}

async function stopUpdates() {
  foregroundSub?.remove();
  foregroundSub = null;
  try {
    if (await Location.hasStartedLocationUpdatesAsync(LOCATION_TASK)) {
      await Location.stopLocationUpdatesAsync(LOCATION_TASK);
    }
  } catch {
  }
}

export const tracker = {
  async start(route: RouteSummary): Promise<TrackingMode> {
    await routeStore.clear();
    await routeStore.setActive({ route, mode: 'foreground' });
    try {
      const mode = await startUpdates();
      await routeStore.setActive({ route, mode });
      Location.getCurrentPositionAsync({ accuracy: Location.Accuracy.High })
        .then((loc) => handleLocations([loc]))
        .catch(() => undefined);
      return mode;
    } catch (e) {
      await routeStore.clear();
      throw e;
    }
  },

  async adopt(routeId: number): Promise<TrackingMode> {
    const detail = await api.getRoute(routeId);
    if (detail.status !== 'in_progress') throw new Error('Ese recorrido ya no está en curso.');
    const { points, ...route } = detail;
    await routeStore.clear();
    await routeStore.setActive({ route, mode: 'foreground' });
    await routeStore.setTrail(points ?? []);
    try {
      const mode = await startUpdates();
      await routeStore.setActive({ route, mode });
      Location.getCurrentPositionAsync({ accuracy: Location.Accuracy.High })
        .then((loc) => handleLocations([loc]))
        .catch(() => undefined);
      return mode;
    } catch (e) {
      await routeStore.clear();
      throw e;
    }
  },

  async resume(): Promise<TrackingMode | null> {
    const active = await routeStore.getActive();
    if (!active) return null;
    const running =
      foregroundSub !== null ||
      (await Location.hasStartedLocationUpdatesAsync(LOCATION_TASK).catch(() => false));
    if (running) return active.mode;
    const mode = await startUpdates();
    await routeStore.setActive({ ...active, mode });
    return mode;
  },

  async stop(): Promise<boolean> {
    await stopUpdates();
    return flushPoints();
  },

  clear: () => routeStore.clear(),

  async reconcile(): Promise<ActiveRoute | null> {
    const active = await routeStore.getActive();
    if (!active) return null;
    try {
      const remote = await api.getRoute(active.route.id);
      if (remote.status === 'in_progress') return active;
    } catch (e) {
      if (!(e instanceof ApiError) || ![403, 404].includes(e.status)) return active;
    }
    await stopUpdates();
    await routeStore.clear();
    return null;
  },

  getActive: () => routeStore.getActive(),
  getTrail: () => routeStore.getTrail(),
};
