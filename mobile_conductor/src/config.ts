/**
 * Valores por defecto de la app del conductor.
 *
 * La dirección del servidor Laravel se cambia desde la propia app: botón ⚙ "Conexión"
 * en la pantalla de login. No hace falta tocar código ni recompilar el APK para apuntar
 * a otra PC o al servidor desplegado.
 */

/**
 * Servidor inicial (se puede cambiar en ⚙ Conexión). Ejemplos:
 * - PC en la misma red Wi-Fi:  http://192.168.1.50:8000  (php artisan serve --host=0.0.0.0)
 * - Emulador de Android:        http://10.0.2.2:8000
 * - Servidor desplegado:        https://rsu.midominio.com
 * Vacío = la app pide configurarlo antes de iniciar sesión.
 */
export const DEFAULT_SERVER_URL = '';

/** Prefijo de las rutas de la API móvil en Laravel (routes/api.php). */
export const API_PREFIX = '/api/mobile';

/** Cada cuánto se registra la ubicación durante el recorrido (lo pide el Avance 08: 5 s). */
export const TRACKING_INTERVAL_MS = 5000;

/**
 * Cuántos puntos se juntan antes de enviarlos al servidor en un solo POST.
 * 6 puntos × 5 s = un envío cada ~30 s. Si no hay internet, los puntos se quedan
 * guardados en el teléfono y se reintentan en el siguiente envío.
 */
export const POINTS_BATCH_SIZE = 6;

/** Máximo de puntos por petición al reenviar lo acumulado sin red (la API acepta hasta 500). */
export const POINTS_MAX_PER_REQUEST = 300;

/** Tiempo máximo de espera de cada petición HTTP. */
export const REQUEST_TIMEOUT_MS = 15000;

/** Centro por defecto del mapa (Chiclayo) cuando aún no hay coordenadas. */
export const DEFAULT_MAP_CENTER = { latitude: -6.7714, longitude: -79.8409 };

/** Límite de caracteres de la observación al finalizar el recorrido. */
export const OBSERVATION_MAX_LENGTH = 500;
