/** Pantalla 5 — Recorrido en curso: ubicación cada 5 s y mapa en tiempo real. */
import { router, useLocalSearchParams } from 'expo-router';
import { useEffect, useRef, useState } from 'react';
import { Alert, AppState, Pressable, StyleSheet, Text, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { api } from '../../api';
import type { RoutePoint } from '../../api/types';
import { RouteMap, type RouteMapHandle } from '../../components/RouteMap';
import { AppHeader, Badge, Icon, LoadingView, MessageView } from '../../components/ui';
import { TRACKING_INTERVAL_MS } from '../../config';
import type { ActiveRoute } from '../../tracking/routeStore';
import { subscribeToPoints, tracker } from '../../tracking/tracker';
import { colors, fonts, spacing } from '../../theme';
import { coords, elapsed } from '../../utils/format';

export default function RecorridoScreen() {
  const { aviso } = useLocalSearchParams<{ aviso?: string }>();
  const insets = useSafeAreaInsets();
  const [active, setActive] = useState<ActiveRoute | null | undefined>(undefined);
  const [trail, setTrail] = useState<RoutePoint[]>([]);
  const [now, setNow] = useState(Date.now());
  const mapRef = useRef<RouteMapHandle>(null);

  // Carga inicial + recarga del trazo al volver de segundo plano.
  useEffect(() => {
    const load = async () => {
      // reconcile(): si el recorrido guardado ya no está en curso en el servidor, se descarta.
      let current = await tracker.reconcile().catch(() => tracker.getActive());
      if (!current) {
        // ¿El servidor tiene un recorrido en curso hoy que este teléfono no registra? Se retoma.
        const today = await api.getToday().catch(() => null);
        if (today?.active_route_id) {
          await tracker.adopt(today.active_route_id).catch(() => undefined);
          current = await tracker.getActive();
        }
      }
      setActive(current);
      setTrail(current ? await tracker.getTrail() : []);
      return current;
    };
    // Si el GPS se detuvo (p. ej. se canceló "Finalizar" por falta de red), lo reanuda.
    void load().then((current) => (current ? tracker.resume() : null)).catch(() => undefined);
    const sub = AppState.addEventListener('change', (s) => s === 'active' && void load());
    return () => sub.remove();
  }, []);

  // Puntos nuevos en vivo.
  useEffect(() => subscribeToPoints((pts) => setTrail((t) => [...t, ...pts])), []);

  // Cronómetro.
  useEffect(() => {
    const id = setInterval(() => setNow(Date.now()), 1000);
    return () => clearInterval(id);
  }, []);

  useEffect(() => {
    if (aviso === '1') {
      Alert.alert(
        'Modo primer plano',
        'Estás usando Expo Go: la ubicación se registra mientras la app esté abierta en pantalla. Con el APK de la app se registra también con la pantalla apagada.',
      );
    }
  }, [aviso]);

  const goHome = () => router.replace('/programaciones');
  const header = (
    <AppHeader
      title="Recorrido en curso"
      subtitle={active?.route.code}
      left={{ icon: 'arrow-left', onPress: goHome, label: 'Volver' }}
      right={
        active ? (
          <Pressable onPress={() => router.push('/finalizar')} style={styles.stop} accessibilityLabel="Finalizar recorrido" hitSlop={8}>
            <Icon name="stop" color={colors.white} size={22} />
          </Pressable>
        ) : null
      }
    />
  );

  if (active === undefined) return <View style={{ flex: 1 }}>{header}<LoadingView /></View>;
  if (active === null) {
    return (
      <View style={{ flex: 1 }}>
        {header}
        <MessageView icon="map-marker-off" text="No hay un recorrido en curso." actionText="Ir a mis programaciones" onAction={goHome} />
      </View>
    );
  }

  const { route, mode } = active;
  const last = trail[trail.length - 1];
  const secondsSinceLast = last ? (now - new Date(last.recorded_at).getTime()) / 1000 : Infinity;
  const signalOk = secondsSinceLast < (TRACKING_INTERVAL_MS / 1000) * 4;

  return (
    <View style={{ flex: 1 }}>
      {header}

      <View style={styles.info}>
        <View style={styles.infoRow}>
          <Cell icon="map-marker" label="Zona" value={route.zone.name} />
          <Cell icon="truck" label="Vehículo" value={route.vehicle.name} />
        </View>
        <View style={[styles.infoRow, { alignItems: 'center', marginBottom: 0 }]}>
          <View style={styles.cell}>
            <Icon name="account-group" size={22} />
            <View style={styles.cellTexts}>
              <Text style={styles.label}>Ayudantes</Text>
              {route.helpers.length ? (
                route.helpers.map((h) => (
                  <Text key={h.id} style={styles.helper}>
                    {h.name}
                  </Text>
                ))
              ) : (
                <Text style={styles.helper}>—</Text>
              )}
            </View>
          </View>
          <Badge text="En ruta" tone="success" dot />
        </View>
      </View>

      <RouteMap ref={mapRef} points={trail} mode="live" zone={route.zone.coordinates} />

      <View style={[styles.status, !signalOk && { backgroundColor: colors.warningBg }]}>
        <View style={[styles.dot, { backgroundColor: signalOk ? colors.brandGreen : colors.accent }]} />
        <Text style={[styles.statusText, !signalOk && { color: colors.warningText }]}>
          {signalOk ? `Registrando ubicación cada ${TRACKING_INTERVAL_MS / 1000} segundos…` : 'Esperando señal GPS…'}
          {mode === 'foreground' ? '  (mantén la app abierta)' : ''}
        </Text>
      </View>

      <View style={[styles.bottom, { paddingBottom: insets.bottom + spacing.md }]}>
        <View style={styles.metric}>
          <Icon name="crosshairs-gps" size={22} color={colors.primary} />
          <View style={styles.cellTexts}>
            <Text style={styles.metricValue}>{last ? coords(last.latitude, last.longitude) : '—'}</Text>
            <Text style={styles.label}>Coordenadas actuales</Text>
          </View>
        </View>
        <View style={styles.metric}>
          <Icon name="timer-outline" size={22} color={colors.primary} />
          <View style={styles.cellTexts}>
            <Text style={styles.metricValue}>{route.started_at ? elapsed(now - new Date(route.started_at).getTime()) : '—'}</Text>
            <Text style={styles.label}>Tiempo transcurrido</Text>
          </View>
        </View>
      </View>
    </View>
  );
}

function Cell({ icon, label, value }: { icon: 'map-marker' | 'truck'; label: string; value: string }) {
  return (
    <View style={styles.cell}>
      <Icon name={icon} size={22} />
      <View style={styles.cellTexts}>
        <Text style={styles.label}>{label}</Text>
        <Text style={styles.value} numberOfLines={1}>
          {value}
        </Text>
      </View>
    </View>
  );
}

const styles = StyleSheet.create({
  stop: { backgroundColor: colors.dangerStrong, borderRadius: 6, padding: 4 },
  info: { backgroundColor: colors.surface, padding: spacing.md, borderBottomWidth: 1, borderColor: colors.border },
  infoRow: { flexDirection: 'row', justifyContent: 'space-between', marginBottom: spacing.sm },
  cell: { flexDirection: 'row', flex: 1, alignItems: 'flex-start' },
  cellTexts: { marginLeft: spacing.sm, flexShrink: 1 },
  label: { color: colors.muted, fontSize: 12, fontFamily: fonts.medium },
  value: { color: colors.textStrong, fontSize: 15, fontFamily: fonts.bold },
  helper: { color: colors.text, fontSize: 14, fontFamily: fonts.regular },
  status: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: colors.successBg,
    paddingHorizontal: spacing.lg,
    paddingVertical: spacing.sm,
  },
  dot: { width: 10, height: 10, borderRadius: 5, marginRight: spacing.sm },
  statusText: { color: colors.successText, fontFamily: fonts.semibold, flexShrink: 1, fontSize: 13 },
  bottom: {
    flexDirection: 'row',
    backgroundColor: colors.surface,
    paddingHorizontal: spacing.lg,
    paddingTop: spacing.md,
  },
  metric: { flex: 1, flexDirection: 'row', alignItems: 'center' },
  metricValue: { fontSize: 15, fontFamily: fonts.bold, color: colors.textStrong },
});
