import { REQUEST_TIMEOUT_MS } from '../config';
import { apiBaseUrl, getServerConfig, loadServerConfig } from '../serverConfig';
import { tokenStorage } from '../auth/tokenStorage';

/** Error de la API con el mensaje listo para mostrar al usuario. */
export class ApiError extends Error {
  status: number;
  errors?: Record<string, string[]>;

  constructor(message: string, status: number, errors?: Record<string, string[]>) {
    super(message);
    this.status = status;
    this.errors = errors;
  }
}

/** Se llama cuando el servidor responde 401 (token vencido/revocado). Lo registra AuthContext. */
let onUnauthorized: (() => void) | null = null;
export function setUnauthorizedHandler(handler: (() => void) | null) {
  onUnauthorized = handler;
}

type Method = 'GET' | 'POST' | 'PUT' | 'PATCH' | 'DELETE';

/**
 * fetch con: token Bearer de Sanctum, JSON, timeout y errores de Laravel
 * (422 de validación, 401, 403, 500) convertidos en ApiError con mensaje en español.
 */
export async function request<T>(method: Method, path: string, body?: unknown): Promise<T> {
  await loadServerConfig();
  if (!getServerConfig().serverUrl) {
    throw new ApiError('Configura la dirección del servidor en ⚙ Conexión (pantalla de inicio de sesión).', 0);
  }
  const token = await tokenStorage.get();
  const controller = new AbortController();
  const timer = setTimeout(() => controller.abort(), REQUEST_TIMEOUT_MS);

  let response: Response;
  try {
    response = await fetch(`${apiBaseUrl()}${path}`, {
      method,
      headers: {
        Accept: 'application/json',
        'Content-Type': 'application/json',
        ...(token ? { Authorization: `Bearer ${token}` } : {}),
      },
      body: body === undefined ? undefined : JSON.stringify(body),
      signal: controller.signal,
    });
  } catch (e) {
    const aborted = e instanceof Error && e.name === 'AbortError';
    throw new ApiError(
      aborted
        ? 'El servidor tardó demasiado en responder.'
        : `No se pudo conectar con el servidor (${getServerConfig().serverUrl}). Revisa la conexión y que Laravel esté encendido.`,
      0,
    );
  } finally {
    clearTimeout(timer);
  }

  const text = await response.text();
  let data: any = null;
  try {
    data = text ? JSON.parse(text) : null;
  } catch {
    data = null;
  }

  if (!response.ok) {
    if (response.status === 401 && onUnauthorized) onUnauthorized();
    const message =
      data?.message ??
      (response.status === 401
        ? 'Tu sesión expiró. Vuelve a ingresar.'
        : response.status === 403
          ? 'No tienes permiso para esta acción.'
          : `Error del servidor (${response.status}).`);
    throw new ApiError(message, response.status, data?.errors);
  }

  // Laravel API Resources envuelven en { data: ... }; aceptamos ambos formatos.
  return (data && typeof data === 'object' && 'data' in data && Object.keys(data).length === 1
    ? data.data
    : data) as T;
}

export function errorMessage(e: unknown): string {
  if (e instanceof ApiError) {
    const first = e.errors ? Object.values(e.errors)[0]?.[0] : undefined;
    return first ?? e.message;
  }
  if (e instanceof Error) return e.message;
  return 'Ocurrió un error inesperado.';
}
