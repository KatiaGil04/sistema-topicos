/** Pantalla 4 — Detalle de la programación (tripulación, turno y mapa de la zona). */
import { router, useLocalSearchParams } from 'expo-router';
import { ScrollView, StyleSheet, Text, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { api } from '../../api';
import { CityMap } from '../../components/CityMap';
import { DetailRow } from '../../components/DetailRow';
import { AppHeader, Button, Card, DateBadge, Icon, LoadingView, MessageView, RouteStatusBadge, Stars } from '../../components/ui';
import { colors, fonts, radius, spacing } from '../../theme';
import { dateBadge, shiftLabel, weekdayDate } from '../../utils/format';
import { useFocusData } from '../../utils/useAsync';

export default function ProgramacionScreen() {
  const { id } = useLocalSearchParams<{ id: string }>();
  const insets = useSafeAreaInsets();
  const { data: s, error, loading, reload } = useFocusData(() => api.schedule(Number(id)), [id]);

  const back = () => (router.canGoBack() ? router.back() : router.replace('/inicio'));
  const header = <AppHeader title="Detalle de Programación" left={{ icon: 'chevron-left', onPress: back, label: 'Volver' }} />;

  if (loading && !s) return <View style={{ flex: 1 }}>{header}<LoadingView /></View>;
  if (!s) return <View style={{ flex: 1 }}>{header}<MessageView icon="wifi-off" text={error ?? 'Sin datos.'} onAction={reload} /></View>;

  const vehicle = `${s.vehicle.name}${s.vehicle.plate ? ` (${s.vehicle.plate})` : ''}`;
  const started = s.status === 'in_progress' || s.status === 'completed';

  return (
    <View style={{ flex: 1 }}>
      {header}
      <ScrollView contentContainerStyle={[styles.content, { paddingBottom: insets.bottom + spacing.xl }]}>
        <Card style={{ padding: 0, overflow: 'hidden' }}>
          <View style={styles.top}>
            <DateBadge {...dateBadge(s.date)} />
            <Text style={styles.date}>{weekdayDate(s.date)}</Text>
            <RouteStatusBadge status={s.status} />
          </View>

          <View style={styles.rows}>
            <DetailRow icon="map-marker" label="Zona" value={s.zone.name} />
            <DetailRow icon="truck" label="Vehículo" value={vehicle} />
            <DetailRow icon="account" label="Conductor" value={s.driver ?? 'Por asignar'} />
            <DetailRow icon="account-group" label="Ayudantes" value={s.helpers.length ? s.helpers.map((h) => h.name).join(', ') : 'Por asignar'} />
            <DetailRow icon="clock-outline" label="Turno" value={shiftLabel(s.shift)} />
          </View>

          <Text style={styles.mapTitle}>Mapa de la Zona</Text>
          <CityMap mode="zone" zone={s.zone_detail} style={styles.map} />
        </Card>

        {s.status === 'completed' && (
          <Card style={styles.ratingCard}>
            <View style={styles.ratingRow}>
              <Icon name="star" size={26} color="#f5b301" />
              <Text style={styles.ratingText}>
                {s.rating.average !== null ? `${s.rating.average.toFixed(1)} / 5` : 'Sin calificaciones'}
                <Text style={styles.ratingCount}>{s.rating.count ? `  (${s.rating.count})` : ''}</Text>
              </Text>
            </View>
            {s.rating.mine && (
              <View style={{ marginTop: spacing.sm }}>
                <Text style={styles.mineLabel}>Tu calificación</Text>
                <Stars value={s.rating.mine.rating} />
                {s.rating.mine.comment ? <Text style={styles.comment}>“{s.rating.mine.comment}”</Text> : null}
              </View>
            )}
          </Card>
        )}

        <Button
          title={started ? 'Ver recorrido en mapa' : 'El recorrido aún no inicia'}
          icon="map-marker-path"
          disabled={!started}
          onPress={() => router.push({ pathname: '/seguimiento/[id]', params: { id: s.id } })}
          style={{ marginTop: spacing.lg }}
        />
        {s.can_rate && (
          <Button
            title={s.rating.mine ? 'Editar mi calificación' : 'Calificar el servicio'}
            icon="star-outline"
            variant="outline"
            onPress={() => router.push({ pathname: '/calificar/[id]', params: { id: s.id } })}
            style={{ marginTop: spacing.sm }}
          />
        )}
      </ScrollView>
    </View>
  );
}

const styles = StyleSheet.create({
  content: { padding: spacing.lg },
  top: { flexDirection: 'row', alignItems: 'center', gap: spacing.md, padding: spacing.md, borderBottomWidth: 1, borderBottomColor: '#eef1f4' },
  date: { flex: 1, fontFamily: fonts.bold, fontSize: 15, color: colors.textStrong },
  rows: { paddingHorizontal: spacing.md, paddingVertical: spacing.sm, borderBottomWidth: 1, borderBottomColor: '#eef1f4' },
  mapTitle: { fontFamily: fonts.bold, color: colors.textStrong, fontSize: 13.5, paddingHorizontal: spacing.md, paddingTop: spacing.md, paddingBottom: spacing.sm },
  map: { height: 210, flex: 0 },
  ratingCard: { marginTop: spacing.md, backgroundColor: colors.primarySoft, borderColor: colors.primarySoft, borderRadius: radius.md },
  ratingRow: { flexDirection: 'row', alignItems: 'center', gap: 8 },
  ratingText: { fontFamily: fonts.bold, color: colors.textStrong, fontSize: 16 },
  ratingCount: { fontFamily: fonts.regular, color: colors.muted, fontSize: 13 },
  mineLabel: { fontFamily: fonts.semibold, color: colors.muted, fontSize: 12.5, marginBottom: 2 },
  comment: { fontFamily: fonts.regular, color: colors.text, fontSize: 14, marginTop: 4, fontStyle: 'italic' },
});
