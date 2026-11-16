/** Pantalla 2 — Encontrar zona según ubicación (y elegirla tocando el mapa). */
import { Redirect, router, useLocalSearchParams } from 'expo-router';
import { useEffect, useState } from 'react';
import { ActivityIndicator, Alert, Pressable, StyleSheet, Text, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { api } from '../api';
import { errorMessage } from '../api/client';
import type { Zone } from '../api/types';
import { useAuth } from '../auth/AuthContext';
import { CityMap, type LatLng } from '../components/CityMap';
import { AppHeader, Button, Icon, MessageView } from '../components/ui';
import { colors, fonts, radius, spacing } from '../theme';
import { getCurrentLocation } from '../utils/location';

export default function ZonaScreen() {
  const { first } = useLocalSearchParams<{ first?: string }>();
  const isFirst = first === '1';
  const { user, loading: authLoading, setUser } = useAuth();
  const insets = useSafeAreaInsets();
  const [zones, setZones] = useState<Zone[] | null>(null);
  const [selected, setSelected] = useState<Zone | null>(user?.zone ?? null);
  const [here, setHere] = useState<LatLng | null>(null);
  const [locating, setLocating] = useState(false);
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [hint, setHint] = useState<string | null>(null);

  const locate = async () => {
    setLocating(true);
    setHint(null);
    try {
      const pos = await getCurrentLocation();
      setHere(pos);
      const { zone } = await api.locateZone(pos.latitude, pos.longitude);
      if (zone) setSelected(zone);
      else setHint('Tu ubicación no está dentro de ninguna zona. Toca en el mapa la zona más cercana.');
    } catch (e) {
      setHint(errorMessage(e));
    } finally {
      setLocating(false);
    }
  };

  useEffect(() => {
    api
      .zones()
      .then(setZones)
      .catch((e) => setError(errorMessage(e)));
    // La primera vez se busca la zona automáticamente.
    if (isFirst || !user?.zone) void locate();
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, []);

  if (!user && !authLoading) return <Redirect href="/login" />;

  const save = async () => {
    if (!selected) return;
    setSaving(true);
    try {
      await setUser(await api.setZone(selected.id));
      if (isFirst || !router.canGoBack()) router.replace('/inicio');
      else router.back();
    } catch (e) {
      Alert.alert('No se pudo guardar', errorMessage(e));
    } finally {
      setSaving(false);
    }
  };

  const header = (
    <AppHeader
      title="Seleccionar Zona"
      left={isFirst ? undefined : { icon: 'chevron-left', onPress: () => (router.canGoBack() ? router.back() : router.replace('/perfil')), label: 'Volver' }}
    />
  );

  if (error && !zones) {
    return (
      <View style={{ flex: 1 }}>
        {header}
        <MessageView icon="wifi-off" text={error} onAction={() => api.zones().then(setZones).then(() => setError(null)).catch((e) => setError(errorMessage(e)))} />
      </View>
    );
  }

  return (
    <View style={{ flex: 1 }}>
      {header}
      <View style={styles.top}>
        <Pressable style={styles.locate} onPress={locate} disabled={locating}>
          {locating ? <ActivityIndicator color={colors.primary} /> : <Icon name="map-marker" size={20} color={colors.primary} />}
          <Text style={styles.locateText}>{locating ? 'Buscando tu ubicación…' : 'Encontrar mi ubicación'}</Text>
        </Pressable>
        {hint && <Text style={styles.hint}>{hint}</Text>}
      </View>

      <CityMap
        mode="zone"
        zone={selected}
        showZoneLabel
        zones={zones ?? []}
        user={here}
        fitKey={`${selected?.id ?? 'all'}-${zones?.length ?? 0}`}
        onZoneTap={(id) => {
          const z = zones?.find((item) => item.id === id);
          if (z) {
            setSelected(z);
            setHint(null);
          }
        }}
      />

      <View style={[styles.sheet, { paddingBottom: insets.bottom + spacing.md }]}>
        {selected ? (
          <>
            <View style={styles.zoneRow}>
              <Icon name="map-marker" size={30} color={colors.primary} />
              <Text style={styles.zoneName}>{selected.name}</Text>
            </View>
            <View style={styles.zoneInfo}>
              <View style={styles.zoneThumb}>
                <Icon name="home-city" size={30} color={colors.primaryHover} />
              </View>
              <Text style={styles.zoneText}>
                {selected.sector ? `Comprende el sector: ${selected.sector}` : 'Zona de recojo de residuos'}
                {selected.description ? `\n${selected.description}` : ''}
              </Text>
            </View>
          </>
        ) : (
          <Text style={styles.zoneText}>Toca “Encontrar mi ubicación” o elige una zona en el mapa.</Text>
        )}
        <Button title="Seleccionar esta zona" onPress={save} disabled={!selected} loading={saving} style={{ marginTop: spacing.md }} />
      </View>
    </View>
  );
}

const styles = StyleSheet.create({
  top: { padding: spacing.md, backgroundColor: colors.surface, borderBottomWidth: 1, borderBottomColor: colors.border },
  locate: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 8,
    borderWidth: 1,
    borderColor: colors.border,
    borderRadius: radius.md,
    paddingVertical: 11,
    backgroundColor: colors.surface,
  },
  locateText: { fontFamily: fonts.bold, color: colors.primary, fontSize: 15 },
  hint: { fontFamily: fonts.medium, color: colors.warningText, fontSize: 12.5, marginTop: spacing.sm, textAlign: 'center' },
  sheet: {
    backgroundColor: colors.surface,
    padding: spacing.lg,
    borderTopLeftRadius: 16,
    borderTopRightRadius: 16,
    marginTop: -14,
    elevation: 8,
    shadowColor: '#000',
    shadowOpacity: 0.12,
    shadowRadius: 10,
    shadowOffset: { width: 0, height: -2 },
  },
  zoneRow: { flexDirection: 'row', alignItems: 'center', gap: spacing.md },
  zoneName: { fontFamily: fonts.extrabold, fontSize: 19, color: colors.textStrong },
  zoneInfo: { flexDirection: 'row', alignItems: 'center', gap: spacing.md, marginTop: spacing.md },
  zoneThumb: { width: 64, height: 52, borderRadius: radius.md, backgroundColor: colors.primarySoft, alignItems: 'center', justifyContent: 'center' },
  zoneText: { flex: 1, fontFamily: fonts.regular, color: colors.text, fontSize: 14, lineHeight: 20 },
});
