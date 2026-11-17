// Registra la tarea de GPS en segundo plano. Debe importarse aquí, en la raíz,
// para que exista aunque Android despierte la app solo para entregar ubicaciones.
import '../tracking/tracker';

import {
  Inter_400Regular,
  Inter_500Medium,
  Inter_600SemiBold,
  Inter_700Bold,
  Inter_800ExtraBold,
  useFonts,
} from '@expo-google-fonts/inter';
import { Stack } from 'expo-router';
import { StatusBar } from 'expo-status-bar';
import { useEffect, useState } from 'react';
import { View } from 'react-native';
import { SafeAreaProvider } from 'react-native-safe-area-context';
import { AuthProvider } from '../auth/AuthContext';
import { loadServerConfig } from '../serverConfig';
import { colors } from '../theme';

export default function RootLayout() {
  // Inter: la misma tipografía del panel web.
  const [fontsLoaded, fontError] = useFonts({
    Inter_400Regular,
    Inter_500Medium,
    Inter_600SemiBold,
    Inter_700Bold,
    Inter_800ExtraBold,
  });
  const [configLoaded, setConfigLoaded] = useState(false);

  useEffect(() => {
    loadServerConfig().finally(() => setConfigLoaded(true));
  }, []);

  if ((!fontsLoaded && !fontError) || !configLoaded) {
    return <View style={{ flex: 1, backgroundColor: colors.primary }} />;
  }

  return (
    <SafeAreaProvider>
      <AuthProvider>
        <StatusBar style="light" />
        <Stack screenOptions={{ headerShown: false, contentStyle: { backgroundColor: colors.background } }} />
      </AuthProvider>
    </SafeAreaProvider>
  );
}
