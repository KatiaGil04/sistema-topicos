/** Pantalla 5 — Seguimiento del recorrido: el camión en el mapa, actualizado cada 5 s. */
import { router, useFocusEffect, useLocalSearchParams } from 'expo-router';
import { useCallback, useEffect, useRef, useState } from 'react';
import { StyleSheet, Text, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { api } from '../../api';
import { errorMessage } from '../../api/client';
import type { Tracking } from '../../api/types';
import { CityMap, type LatLng } from '../../components/CityMap';
import { DetailRow } from '../../components/DetailRow';
import { MAP_COLORS } from '../../components/map/mapHtml';
import { AppHeader, Badge, DialogModal, Icon, LoadingView, MessageView, RouteStatusBadge } from '../../components/ui';
import { TRACKING_POLL_MS } from '../../config';
import { colors, fonts, spacing } from '../../theme';
import { elapsed, timeOf } from '../../utils/format';
import { tryCurrentLocation } from '../../utils/location';

export default function SeguimientoScreen() {
  const { id } = useLocalSearchParams<{ id: string }>();
  const routeId = Number(id);
  const insets = useSafeAreaInsets();
  const [data, setData] = useState<Tracking | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [me, setMe] = useState<LatLng | null>(null);
  const [now, setNow] = useState(Date.now());
  const [updatedAt, setUpdatedAt] = useState<Date | null>(null);
  const [finishedDialog, setFinishedDialog] = useState(false);
  const lastStatus = useRef<string | null>(null);

  const load = useCallback(async () => {
    try {
      const next = await api.tracking(routeId);
      // Si el recorrido termina mientras se mira, se invita a calificar.
      if (lastStatus.current === 'in_progress' && next.status === 'completed') setFinishedDialog(true);
      lastStatus.current = next.status;
      setData(next);
      setUpdatedAt(new Date());
      setError(null);
    } catch (e) {
      setError(errorMessage(e));
    }
  }, [routeId]);

  // Consulta cada 5 s solo mientras la pantalla está visible y el recorrido sigue en curso.
  useFocusEffect(
    useCallback(() => {
      void load();
      const timer = setInterval(() => {
        if (lastStatus.current === null || lastStatus.current === 'in_progress') void load();
      }, TRACKING_POLL_MS);
      return () => clearInterval(timer);
    }, [load]),
  );

  useEffect(() => {
    void tryCurrentLocation().then(setMe);
    const t = setInterval(() => setNow(Date.now()), 1000);
    return () => clearInterval(t);
  }, []);

  const back = () => (router.canGoBack() ? router.back() : router.replace('/inicio'));
  const header = <AppHeader title="Seguimiento del Recorrido" left={{ icon: 'chevron-left', onPress: back, label: 'Volver' }} />;

  if (!data && !error) return <View style={{ flex: 1 }}>{header}<LoadingView /></View>;
  if (!data) return <View style={{ flex: 1 }}>{header}<MessageView icon="wifi-off" text={error ?? ''} onAction={load} /></View>;

  const live = data.status === 'in_progress';
  const start = data.started_at ? new Date(data.started_at).getTime() : null;
  const end = data.ended_at ? new Date(data.ended_at).getTime() : now;
  const vehicle = `${data.vehicle.name}${data.vehicle.plate ? ` (${data.vehicle.plate})` : ''}`;

  return (
    <View style={{ flex: 1 }}>
      {header}
      <View style={styles.info}>
        <View style={styles.statusRow}>
          {live ? <Badge text="En curso" tone="success" dot /> : <RouteStatusBadge status={data.status} />}
          <View style={styles.timer}>
            <Icon name="clock-outline" size={20} color={colors.textStrong} />
            <Text style={styles.timerText}>{start ? elapsed(end - start) : '--:--:--'}</Text>
          </View>
        </View>
        <DetailRow icon="map-marker" label="Zona" value={data.zone?.name ?? '—'} />
        <DetailRow icon="truck" label="Vehículo" value={vehicle} />
      </View>

      <CityMap mode={live ? 'live' : 'replay'} zone={data.zone} points={data.points} user={me} fitKey={data.id} />

      <View style={styles.legend}>
        <Legend color={MAP_COLORS.user} round text="Tu ubicación" />
        <Legend icon text="Camión recolector" />
        <Legend color={MAP_COLORS.route} line text="Recorrido" />
      </View>

      <View style={[styles.footer, { paddingBottom: insets.bottom + 12 }]}>
        <Icon name={live ? 'chart-bar' : 'flag-checkered'} size={20} color={colors.primary} />
        <Text style={styles.footerText}>
          {live
            ? `Recorrido en tiempo real${updatedAt ? ` · ${timeOf(updatedAt.toISOString())}` : ''}`
            : data.points.length
              ? `Recorrido finalizado · ${data.points.length} puntos registrados`
              : 'Este recorrido no tiene puntos GPS registrados'}
        </Text>
      </View>
      {error && <Text style={styles.offline}>Sin conexión, reintentando… ({error})</Text>}

      <DialogModal
        visible={finishedDialog}
        title="¡Recorrido finalizado!"
        message="El camión terminó el recojo en tu zona. ¿Cómo estuvo el servicio?"
        confirmText="Calificar servicio"
        cancelText="Ahora no"
        onConfirm={() => {
          setFinishedDialog(false);
          router.push({ pathname: '/calificar/[id]', params: { id: data.id } });
        }}
        onCancel={() => setFinishedDialog(false)}
      />
    </View>
  );
}

function Legend(props: { text: string; color?: string; round?: boolean; line?: boolean; icon?: boolean }) {
  return (
    <View style={styles.legendItem}>
      {props.icon ? (
        <View style={styles.truck}>
          <Icon name="truck" size={13} color={colors.white} />
        </View>
      ) : props.line ? (
        <View style={[styles.line, { backgroundColor: props.color }]} />
      ) : (
        <View style={[styles.round, { backgroundColor: props.color }]} />
      )}
      <Text style={styles.legendText}>{props.text}</Text>
    </View>
  );
}

const styles = StyleSheet.create({
  info: { backgroundColor: colors.surface, paddingHorizontal: spacing.lg, paddingVertical: spacing.sm, borderBottomWidth: 1, borderBottomColor: colors.border },
  statusRow: { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', marginBottom: 4 },
  timer: { flexDirection: 'row', alignItems: 'center', gap: 6 },
  timerText: { fontFamily: fonts.bold, fontSize: 17, color: colors.textStrong, fontVariant: ['tabular-nums'] },
  legend: { backgroundColor: colors.surface, paddingHorizontal: spacing.lg, paddingVertical: spacing.sm, gap: 6, borderTopWidth: 1, borderTopColor: colors.border },
  legendItem: { flexDirection: 'row', alignItems: 'center', gap: 10 },
  legendText: { fontFamily: fonts.regular, fontSize: 13.5, color: colors.text },
  round: { width: 14, height: 14, borderRadius: 7, borderWidth: 2, borderColor: colors.white, marginHorizontal: 3 },
  line: { width: 20, height: 4, borderRadius: 2 },
  truck: { width: 20, height: 20, borderRadius: 5, backgroundColor: MAP_COLORS.truck, alignItems: 'center', justifyContent: 'center' },
  footer: { flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 8, paddingTop: 12, backgroundColor: colors.primarySoft },
  footerText: { fontFamily: fonts.semibold, color: colors.primary, fontSize: 14 },
  offline: { position: 'absolute', top: 120, alignSelf: 'center', backgroundColor: colors.warningBg, color: colors.warningText, fontFamily: fonts.medium, fontSize: 12, paddingHorizontal: 10, paddingVertical: 4, borderRadius: 8 },
});
