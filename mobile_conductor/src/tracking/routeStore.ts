/**
 * Estado del recorrido activo guardado en el teléfono (AsyncStorage).
 * Sobrevive a que la app se cierre: al volver a abrirla, el recorrido sigue ahí.
 *
 * - active_route   → qué recorrido está en curso y en qué modo se rastrea.
 * - pending_points → puntos GPS aún no enviados al servidor (cola offline).
 * - route_trail    → todos los puntos del recorrido, para dibujar el mapa.
 */
import AsyncStorage from '@react-native-async-storage/async-storage';
import type { RoutePoint, RouteSummary } from '../api/types';

const ACTIVE_KEY = 'tracking_active_route';
const PENDING_KEY = 'tracking_pending_points';
const TRAIL_KEY = 'tracking_route_trail';
const TRAIL_MAX = 8000; // ~11 h a 5 s por punto

export type TrackingMode = 'background' | 'foreground';

export interface ActiveRoute {
  route: RouteSummary;
  mode: TrackingMode;
}

// Cola de operaciones para que la tarea GPS y la pantalla no se pisen al escribir.
let chain: Promise<unknown> = Promise.resolve();
function serial<T>(fn: () => Promise<T>): Promise<T> {
  const next = chain.then(fn, fn);
  chain = next.catch(() => undefined);
  return next;
}

async function readJson<T>(key: string, fallback: T): Promise<T> {
  const raw = await AsyncStorage.getItem(key);
  return raw ? (JSON.parse(raw) as T) : fallback;
}

export const routeStore = {
  getActive: () => readJson<ActiveRoute | null>(ACTIVE_KEY, null),

  setActive: (active: ActiveRoute) => AsyncStorage.setItem(ACTIVE_KEY, JSON.stringify(active)),

  getTrail: () => readJson<RoutePoint[]>(TRAIL_KEY, []),

  getPending: () => readJson<RoutePoint[]>(PENDING_KEY, []),

  /** Agrega puntos nuevos a la cola de envío y al trazo del mapa. Devuelve el tamaño de la cola. */
  append: (points: RoutePoint[]) =>
    serial(async () => {
      const pending = await readJson<RoutePoint[]>(PENDING_KEY, []);
      const trail = await readJson<RoutePoint[]>(TRAIL_KEY, []);
      pending.push(...points);
      trail.push(...points);
      await AsyncStorage.multiSet([
        [PENDING_KEY, JSON.stringify(pending)],
        [TRAIL_KEY, JSON.stringify(trail.slice(-TRAIL_MAX))],
      ]);
      return pending.length;
    }),

  /** Quita de la cola los primeros `count` puntos (los que el servidor ya confirmó). */
  dropSent: (count: number) =>
    serial(async () => {
      const pending = await readJson<RoutePoint[]>(PENDING_KEY, []);
      await AsyncStorage.setItem(PENDING_KEY, JSON.stringify(pending.slice(count)));
    }),

  /** Reemplaza el trazo (al retomar un recorrido que ya tenía puntos en el servidor). */
  setTrail: (points: RoutePoint[]) =>
    serial(() => AsyncStorage.setItem(TRAIL_KEY, JSON.stringify(points.slice(-TRAIL_MAX)))),

  clear: () => serial(() => AsyncStorage.multiRemove([ACTIVE_KEY, PENDING_KEY, TRAIL_KEY])),
};
