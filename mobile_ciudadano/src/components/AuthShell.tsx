/** Marco común de Ingreso y Registro: logo, lema y fondo con la ciudad (como en el Avance 09). */
import { type ReactNode } from 'react';
import { Image, KeyboardAvoidingView, Platform, ScrollView, StyleSheet, Text, View } from 'react-native';
import { colors, fonts, spacing } from '../theme';

export function AuthShell({ header, children }: { header: ReactNode; children: ReactNode }) {
  return (
    <View style={styles.screen}>
      {header}
      <KeyboardAvoidingView style={{ flex: 1 }} behavior={Platform.OS === 'ios' ? 'padding' : undefined}>
        <ScrollView contentContainerStyle={styles.content} keyboardShouldPersistTaps="handled">
          <Image source={require('../../assets/logo.png')} style={styles.logo} resizeMode="contain" />
          <Text style={styles.title}>RSU Ciudadano</Text>
          <Text style={styles.subtitle}>Juntos por una ciudad más limpia</Text>
          {children}
          <Skyline />
        </ScrollView>
      </KeyboardAvoidingView>
    </View>
  );
}

/** Silueta de edificios y árboles al pie (dibujada con vistas, sin imágenes externas). */
function Skyline() {
  const buildings = [26, 40, 30, 52, 34, 46, 28, 38, 56, 32, 44, 30];
  return (
    <View style={styles.skyline} pointerEvents="none">
      <View style={styles.buildings}>
        {buildings.map((h, i) => (
          <View key={i} style={[styles.building, { height: h, opacity: 0.12 + (i % 3) * 0.05 }]} />
        ))}
      </View>
      <View style={[styles.tree, { left: 6 }]} />
      <View style={[styles.tree, { right: 10, width: 40, height: 40 }]} />
      <View style={styles.grass} />
    </View>
  );
}

const styles = StyleSheet.create({
  screen: { flex: 1, backgroundColor: colors.background },
  content: { flexGrow: 1, paddingHorizontal: spacing.lg, paddingTop: spacing.lg },
  logo: { width: 190, height: 92, alignSelf: 'center' },
  title: { fontFamily: fonts.extrabold, fontSize: 25, color: colors.primary, textAlign: 'center', marginTop: spacing.xs, letterSpacing: -0.3 },
  subtitle: { fontFamily: fonts.medium, fontSize: 14.5, color: colors.text, textAlign: 'center', marginTop: 2, marginBottom: spacing.lg },
  skyline: { height: 70, marginTop: 'auto', marginHorizontal: -spacing.lg, justifyContent: 'flex-end' },
  buildings: { flexDirection: 'row', alignItems: 'flex-end', justifyContent: 'center', gap: 4, paddingHorizontal: 30 },
  building: { width: 22, backgroundColor: colors.primaryHover, borderTopLeftRadius: 2, borderTopRightRadius: 2 },
  tree: { position: 'absolute', bottom: 8, width: 34, height: 34, borderRadius: 17, backgroundColor: colors.brandGreenLight, opacity: 0.55 },
  grass: { height: 12, backgroundColor: colors.brandGreenLight, opacity: 0.45 },
});
