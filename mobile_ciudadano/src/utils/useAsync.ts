import { useFocusEffect } from 'expo-router';
import { useCallback, useEffect, useRef, useState } from 'react';
import { errorMessage } from '../api/client';

/**
 * Carga datos cada vez que la pantalla gana el foco (al volver de otra pantalla la
 * información está actualizada) y cuando cambian `deps`. Devuelve data/error/loading/reload.
 */
export function useFocusData<T>(loader: () => Promise<T>, deps: unknown[] = []) {
  const [data, setData] = useState<T | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const loaderRef = useRef(loader);
  loaderRef.current = loader;
  const callId = useRef(0);

  const run = useCallback(async (isRefresh: boolean) => {
    const id = ++callId.current;
    isRefresh ? setRefreshing(true) : setLoading(true);
    setError(null);
    try {
      const result = await loaderRef.current();
      if (id === callId.current) setData(result);
    } catch (e) {
      if (id === callId.current) setError(errorMessage(e));
    } finally {
      if (id === callId.current) (isRefresh ? setRefreshing(false) : setLoading(false));
    }
  }, []);

  useFocusEffect(
    useCallback(() => {
      void run(false);
    }, [run]),
  );

  const first = useRef(true);
  useEffect(() => {
    if (first.current) {
      first.current = false;
      return;
    }
    setData(null);
    void run(false);
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, deps);

  return { data, error, loading, refreshing, reload: () => run(false), refresh: () => run(true) };
}
