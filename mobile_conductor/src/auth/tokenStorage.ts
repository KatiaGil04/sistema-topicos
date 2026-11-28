import AsyncStorage from '@react-native-async-storage/async-storage';
import * as SecureStore from 'expo-secure-store';
import { Platform } from 'react-native';
import type { Driver } from '../api/types';

const TOKEN_KEY = 'rsu_token';
const USER_KEY = 'rsu_user';

const store =
  Platform.OS === 'web'
    ? { get: AsyncStorage.getItem, set: AsyncStorage.setItem, del: AsyncStorage.removeItem }
    : { get: SecureStore.getItemAsync, set: SecureStore.setItemAsync, del: SecureStore.deleteItemAsync };

export const tokenStorage = {
  get: () => store.get(TOKEN_KEY),
  async getUser(): Promise<Driver | null> {
    const raw = await store.get(USER_KEY);
    return raw ? (JSON.parse(raw) as Driver) : null;
  },
  async save(token: string, user: Driver) {
    await store.set(TOKEN_KEY, token);
    await store.set(USER_KEY, JSON.stringify(user));
  },
  async clear() {
    await store.del(TOKEN_KEY);
    await store.del(USER_KEY);
  },
};
