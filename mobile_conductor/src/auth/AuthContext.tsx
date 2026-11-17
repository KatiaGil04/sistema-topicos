import { createContext, useCallback, useContext, useEffect, useMemo, useState, type ReactNode } from 'react';
import { Platform } from 'react-native';
import { api } from '../api';
import type { Driver } from '../api/types';
import { setUnauthorizedHandler } from '../api/client';
import { tokenStorage } from './tokenStorage';

interface AuthState {
  user: Driver | null;
  loading: boolean; // true mientras se lee la sesión guardada al abrir la app
  signIn(email: string, password: string): Promise<void>;
  signOut(): Promise<void>;
}

const AuthContext = createContext<AuthState | null>(null);

export function AuthProvider({ children }: { children: ReactNode }) {
  const [user, setUser] = useState<Driver | null>(null);
  const [loading, setLoading] = useState(true);

  // Sesión persistente: si hay token guardado, se entra directo sin volver a loguearse.
  useEffect(() => {
    tokenStorage
      .getUser()
      .then(setUser)
      .finally(() => setLoading(false));
  }, []);

  const clearSession = useCallback(async () => {
    await tokenStorage.clear();
    setUser(null);
  }, []);

  useEffect(() => {
    setUnauthorizedHandler(() => void clearSession());
    return () => setUnauthorizedHandler(null);
  }, [clearSession]);

  const signIn = useCallback(async (email: string, password: string) => {
    const res = await api.login(email.trim(), password, `rsu-conductor-${Platform.OS}`);
    await tokenStorage.save(res.token, res.user);
    setUser(res.user);
  }, []);

  const signOut = useCallback(async () => {
    try {
      await api.logout();
    } catch {
      // si no hay red igual cerramos la sesión local
    }
    await clearSession();
  }, [clearSession]);

  const value = useMemo(() => ({ user, loading, signIn, signOut }), [user, loading, signIn, signOut]);
  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
}

export function useAuth(): AuthState {
  const ctx = useContext(AuthContext);
  if (!ctx) throw new Error('useAuth debe usarse dentro de <AuthProvider>');
  return ctx;
}
