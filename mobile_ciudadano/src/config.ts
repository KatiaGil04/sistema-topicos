/**
 * Valores por defecto de la app del ciudadano.
 *
 * La dirección del servidor Laravel se cambia desde la propia app (⚙ Conexión en la
 * pantalla de ingreso), igual que en la app del conductor.
 */

/**
 * Servidor inicial. Ejemplos:
 * - PC en la misma red Wi-Fi:  http://192.168.1.50:8000  (php artisan serve --host=0.0.0.0)
 * - Emulador de Android:        http://10.0.2.2:8000
 * - Servidor desplegado:        https://rsu.midominio.com
 */
export const DEFAULT_SERVER_URL = '';

/** Prefijo de la API del ciudadano en Laravel (routes/api.php). */
export const API_PREFIX = '/api/citizen';

/** Cada cuánto se actualiza la posición del camión en "Seguimiento del recorrido". */
export const TRACKING_POLL_MS = 5000;

export const REQUEST_TIMEOUT_MS = 15000;

/** Centro por defecto del mapa (Chiclayo). */
export const DEFAULT_MAP_CENTER = { latitude: -6.7714, longitude: -79.8409 };

export const COMMENT_MAX_LENGTH = 500;
