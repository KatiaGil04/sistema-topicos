import AsyncStorage from '@react-native-async-storage/async-storage';
import { API_PREFIX, DEFAULT_SERVER_URL } from './config';

export interface ServerConfig {
  serverUrl: string;
}

const KEY = 'rsu_server_config_v1';

let current: ServerConfig = { serverUrl: normalizeServerUrl(DEFAULT_SERVER_URL) };
let loading: Promise<ServerConfig> | null = null;

export function normalizeServerUrl(input: string): string {
  let url = input.trim();
  if (!url) return '';
  if (!/^https?:\/\//i.test(url)) url = `http://${url}`;
  url = url.replace(/\/+$/, '');
  if (url.toLowerCase().endsWith(API_PREFIX)) url = url.slice(0, -API_PREFIX.length);
  return url.replace(/\/+$/, '');
}

export function loadServerConfig(): Promise<ServerConfig> {
  if (!loading) {
    loading = AsyncStorage.getItem(KEY)
      .then((raw) => {
        if (raw) {
          const saved = JSON.parse(raw) as Partial<ServerConfig>;
          current = { serverUrl: normalizeServerUrl(saved.serverUrl ?? '') };
        }
        return current;
      })
      .catch(() => current);
  }
  return loading;
}

export function getServerConfig(): ServerConfig {
  return current;
}

export async function saveServerConfig(next: ServerConfig): Promise<void> {
  current = { serverUrl: normalizeServerUrl(next.serverUrl) };
  loading = Promise.resolve(current);
  await AsyncStorage.setItem(KEY, JSON.stringify(current));
}

export function apiBaseUrl(): string {
  return `${current.serverUrl}${API_PREFIX}`;
}

export async function testServer(serverUrl: string): Promise<{ ok: boolean; message: string }> {
  const url = normalizeServerUrl(serverUrl);
  if (!url) return { ok: false, message: 'Escribe la dirección del servidor.' };
  const controller = new AbortController();
  const timer = setTimeout(() => controller.abort(), 6000);
  try {
    const res = await fetch(`${url}/up`, { signal: controller.signal });
    return res.ok
      ? { ok: true, message: 'Conexión correcta con el servidor.' }
      : { ok: false, message: `El servidor respondió con error ${res.status}.` };
  } catch {
    return {
      ok: false,
      message:
        'No se pudo conectar. Revisa que Laravel esté corriendo con --host=0.0.0.0, que la IP sea la de tu PC y que el celular esté en la misma red Wi-Fi.',
    };
  } finally {
    clearTimeout(timer);
  }
}
