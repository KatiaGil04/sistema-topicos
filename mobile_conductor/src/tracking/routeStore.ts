import AsyncStorage from '@react-native-async-storage/async-storage';
import type { RoutePoint, RouteSummary } from '../api/types';

const ACTIVE_KEY = 'tracking_active_route';
const PENDING_KEY = 'tracking_pending_points';
const TRAIL_KEY = 'tracking_route_trail';
const TRAIL_MAX = 8000;

export type TrackingMode = 'background' | 'foreground';

export interface ActiveRoute {
  route: RouteSummary;
  mode: TrackingMode;
}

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

  dropSent: (count: number) =>
    serial(async () => {
      const pending = await readJson<RoutePoint[]>(PENDING_KEY, []);
      await AsyncStorage.setItem(PENDING_KEY, JSON.stringify(pending.slice(count)));
    }),

  setTrail: (points: RoutePoint[]) =>
    serial(() => AsyncStorage.setItem(TRAIL_KEY, JSON.stringify(points.slice(-TRAIL_MAX)))),

  clear: () => serial(() => AsyncStorage.multiRemove([ACTIVE_KEY, PENDING_KEY, TRAIL_KEY])),
};
