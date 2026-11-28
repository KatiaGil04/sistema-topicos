import * as Location from 'expo-location';
import type { LatLng } from '../components/CityMap';

export class LocationError extends Error {}

export async function getCurrentLocation(): Promise<LatLng> {
  const { status } = await Location.requestForegroundPermissionsAsync();
  if (status !== 'granted') {
    throw new LocationError('Activa el permiso de ubicación para encontrar tu zona.');
  }
  if (!(await Location.hasServicesEnabledAsync())) {
    throw new LocationError('El GPS del teléfono está apagado. Enciéndelo e inténtalo de nuevo.');
  }
  const last = await Location.getLastKnownPositionAsync({ maxAge: 60_000 }).catch(() => null);
  const pos = last ?? (await Location.getCurrentPositionAsync({ accuracy: Location.Accuracy.Balanced }));
  return { latitude: pos.coords.latitude, longitude: pos.coords.longitude };
}

export async function tryCurrentLocation(): Promise<LatLng | null> {
  try {
    const perm = await Location.getForegroundPermissionsAsync();
    if (perm.status !== 'granted') {
      if (!perm.canAskAgain) return null;
      const asked = await Location.requestForegroundPermissionsAsync();
      if (asked.status !== 'granted') return null;
    }
    return await getCurrentLocation();
  } catch {
    return null;
  }
}
