import { createContext, useCallback, useContext, useEffect, useMemo, useState, type ReactNode } from 'react';
import { Platform } from 'react-native';
import { api } from '../api';
import { setUnauthorizedHandler } from '../api/client';
import type { Citizen, RegisterData } from '../api/types';
import { tokenStorage } from './tokenStorage';

interface AuthState {
  user: Citizen | null;
  loading: boolean;
  signIn(email: string, password: string): Promise<void>;
  register(data: RegisterData): Promise<void>;
  /** Actualiza los datos guardados (por ejemplo, al cambiar de zona). */
  setUser(user: Citizen): Promise<void>;
  signOut(): Promise<void>;
}

const AuthContext = createContext<AuthState | null>(null);
const DEVICE = `rsu-ciudadano-${Platform.OS}`;

export function AuthProvider({ children }: { children: ReactNode }) {
  const [user, setUserState] = useState<Citizen | null>(null);
  const [loading, setLoading] = useState(true);

  // Sesión persistente: con token guardado se entra directo.
  useEffect(() => {
    tokenStorage
      .getUser()
      .then(setUserState)
      .finally(() => setLoading(false));
  }, []);

  const clearSession = useCallback(async () => {
    await tokenStorage.clear();
    setUserState(null);
  }, []);

  useEffect(() => {
    setUnauthorizedHandler(() => void clearSession());
    return () => setUnauthorizedHandler(null);
  }, [clearSession]);

  const signIn = useCallback(async (email: string, password: string) => {
    const res = await api.login(email.trim(), password, DEVICE);
    await tokenStorage.save(res.token, res.citizen);
    setUserState(res.citizen);
  }, []);

  const register = useCallback(async (data: RegisterData) => {
    const res = await api.register({ ...data, device_name: DEVICE });
    await tokenStorage.save(res.token, res.citizen);
    setUserState(res.citizen);
  }, []);

  const setUser = useCallback(async (next: Citizen) => {
    await tokenStorage.saveUser(next);
    setUserState(next);
  }, []);

  const signOut = useCallback(async () => {
    try {
      await api.logout();
    } catch {
      // sin red igual se cierra la sesión local
    }
    await clearSession();
  }, [clearSession]);

  const value = useMemo(
    () => ({ user, loading, signIn, register, setUser, signOut }),
    [user, loading, signIn, register, setUser, signOut],
  );
  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
}

export function useAuth(): AuthState {
  const ctx = useContext(AuthContext);
  if (!ctx) throw new Error('useAuth debe usarse dentro de <AuthProvider>');
  return ctx;
}
