import AsyncStorage from '@react-native-async-storage/async-storage';
import * as SecureStore from 'expo-secure-store';
import { Platform } from 'react-native';
import type { Citizen } from '../api/types';

const TOKEN_KEY = 'rsu_citizen_token';
const USER_KEY = 'rsu_citizen_user';

// En el teléfono el token va cifrado (SecureStore); en la vista web de desarrollo, AsyncStorage.
const store =
  Platform.OS === 'web'
    ? { get: AsyncStorage.getItem, set: AsyncStorage.setItem, del: AsyncStorage.removeItem }
    : { get: SecureStore.getItemAsync, set: SecureStore.setItemAsync, del: SecureStore.deleteItemAsync };

/** Sesión del ciudadano guardada en el teléfono. */
export const tokenStorage = {
  get: () => store.get(TOKEN_KEY),
  async getUser(): Promise<Citizen | null> {
    const raw = await store.get(USER_KEY);
    return raw ? (JSON.parse(raw) as Citizen) : null;
  },
  async save(token: string, user: Citizen) {
    await store.set(TOKEN_KEY, token);
    await store.set(USER_KEY, JSON.stringify(user));
  },
  async saveUser(user: Citizen) {
    await store.set(USER_KEY, JSON.stringify(user));
  },
  async clear() {
    await store.del(TOKEN_KEY);
    await store.del(USER_KEY);
  },
};
