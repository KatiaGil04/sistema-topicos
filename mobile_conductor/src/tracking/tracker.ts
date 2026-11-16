/**
 * Registro de ubicación durante el recorrido (Avance 08, pantalla 5).
 *
 * Modo 'background' (APK / build de desarrollo):
 *   Android levanta un "servicio en primer plano" con una notificación fija
 *   ("Recorrido en curso"). Sigue registrando cada 5 s aunque la pantalla se
 *   apague o el conductor cambie de app.
 *
 * Modo 'foreground' (Expo Go):
 *   Expo Go no permite ubicación en segundo plano en Android, así que se usa
 *   watchPositionAsync: funciona igual mientras la app esté abierta en pantalla.
 *   Sirve para probar y presentar; para producción usa el APK.
 */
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

/** La pantalla "Recorrido en curso" se suscribe aquí para mover el mapa en vivo. */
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
  if (!active) return; // llegó un punto después de finalizar: se descarta
  const points = locations.map(toPoint);
  const pendingCount = await routeStore.append(points);
  listeners.forEach((l) => l(points));
  if (pendingCount >= POINTS_BATCH_SIZE) await flushPoints();
}

/*
 * La tarea se define a nivel de módulo (no dentro de un componente), como exige
 * expo-task-manager. Este archivo se importa en src/app/_layout.tsx.
 */
TaskManager.defineTask<{ locations: Location.LocationObject[] }>(LOCATION_TASK, async ({ data, error }) => {
  if (error) {
    console.warn('[GPS] error en la tarea de ubicación:', error.message);
    return;
  }
  if (data?.locations) await handleLocations(data.locations);
});

let flushing: Promise<boolean> | null = null;

/**
 * Envía al servidor los puntos pendientes. Si no hay internet, quedan en la cola
 * y se reintentan en el siguiente lote. Devuelve true si la cola quedó vacía.
 */
export function flushPoints(): Promise<boolean> {
  if (flushing) return flushing;
  flushing = (async () => {
    try {
      const active = await routeStore.getActive();
      if (!active) return true;
      // En bloques: si el teléfono estuvo sin red puede haber cientos de puntos acumulados.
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

/** Pide permisos. Devuelve si se concedió el permiso de "todo el tiempo" (segundo plano). */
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
    // En Android 11+ esto abre los ajustes para elegir "Permitir todo el tiempo".
    const bg = await Location.requestBackgroundPermissionsAsync();
    return bg.status === 'granted';
  } catch {
    return false; // Expo Go: no disponible
  }
}

async function startUpdates(): Promise<TrackingMode> {
  const canBackground = await ensurePermissions();

  if (canBackground) {
    try {
      await Location.startLocationUpdatesAsync(LOCATION_TASK, {
        accuracy: Location.Accuracy.High,
        timeInterval: TRACKING_INTERVAL_MS,
        distanceInterval: 0, // registrar cada 5 s aunque el camión esté detenido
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
    // no estaba iniciada
  }
}

export const tracker = {
  /** Inicia el registro para un recorrido recién creado en el servidor. */
  async start(route: RouteSummary): Promise<TrackingMode> {
    await routeStore.clear();
    await routeStore.setActive({ route, mode: 'foreground' });
    try {
      const mode = await startUpdates();
      await routeStore.setActive({ route, mode });
      // Primer punto inmediato, sin esperar los primeros 5 s.
      Location.getCurrentPositionAsync({ accuracy: Location.Accuracy.High })
        .then((loc) => handleLocations([loc]))
        .catch(() => undefined);
      return mode;
    } catch (e) {
      await routeStore.clear();
      throw e;
    }
  },

  /**
   * Retoma en este teléfono un recorrido que el servidor ya tiene "en curso" pero que el
   * teléfono no está registrando (se inició desde el panel web, en otro celular o se
   * reinstaló la app). Carga los puntos ya guardados y vuelve a encender el GPS.
   */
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

  /**
   * Al abrir la app: si había un recorrido en curso, se asegura de que el GPS
   * siga corriendo (por ejemplo, si el sistema cerró la app o se usó Expo Go).
   */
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

  /** Detiene el GPS y envía lo pendiente. Devuelve true si no quedó nada sin enviar. */
  async stop(): Promise<boolean> {
    await stopUpdates();
    return flushPoints();
  },

  /** Borra el estado local. Llamar solo después de finalizar el recorrido en el servidor. */
  clear: () => routeStore.clear(),

  /**
   * Compara el recorrido guardado en el teléfono con el servidor. Si allá ya no está en curso
   * (se finalizó desde la web, es de otro conductor o quedó de una sesión anterior),
   * detiene el GPS y lo descarta. Devuelve el recorrido activo válido o null.
   */
  async reconcile(): Promise<ActiveRoute | null> {
    const active = await routeStore.getActive();
    if (!active) return null;
    try {
      const remote = await api.getRoute(active.route.id);
      if (remote.status === 'in_progress') return active;
    } catch (e) {
      // Sin red: se conserva para no perder el recorrido real.
      if (!(e instanceof ApiError) || ![403, 404].includes(e.status)) return active;
    }
    await stopUpdates();
    await routeStore.clear();
    return null;
  },

  getActive: () => routeStore.getActive(),
  getTrail: () => routeStore.getTrail(),
};
