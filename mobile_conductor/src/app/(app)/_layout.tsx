/** Todo lo que está en (app)/ requiere sesión iniciada. */
import { Redirect, Stack } from 'expo-router';
import { useEffect } from 'react';
import { Alert } from 'react-native';
import { useAuth } from '../../auth/AuthContext';
import { LoadingView } from '../../components/ui';
import { tracker } from '../../tracking/tracker';
import { colors } from '../../theme';

export default function ProtectedLayout() {
  const { user, loading } = useAuth();

  // Si la app se cerró en pleno recorrido, al volver a abrirla reanuda el GPS.
  useEffect(() => {
    if (!user) return;
    // Primero se valida contra el servidor: un recorrido viejo o ya cerrado se descarta.
    tracker
      .reconcile()
      .then((active) => (active ? tracker.resume() : null))
      .catch((e) =>
      Alert.alert('Recorrido en curso', `No se pudo reanudar el registro de ubicación: ${e?.message ?? e}`),
    );
  }, [user]);

  if (loading) return <LoadingView />;
  if (!user) return <Redirect href="/login" />;

  return <Stack screenOptions={{ headerShown: false, contentStyle: { backgroundColor: colors.background } }} />;
}
