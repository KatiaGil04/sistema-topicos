/** Pantalla 8 — Detalle del recorrido: datos, trazo GPS (inicio/fin) y calificación. */
import { router, useLocalSearchParams } from 'expo-router';
import { ScrollView, StyleSheet, Text, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { api } from '../../api';
import { CityMap } from '../../components/CityMap';
import { DetailRow } from '../../components/DetailRow';
import { AppHeader, Button, Icon, LoadingView, MessageView, RouteStatusBadge, Stars } from '../../components/ui';
import { colors, fonts, radius, spacing } from '../../theme';
import { dmy, shiftLabel, timeOf } from '../../utils/format';
import { useFocusData } from '../../utils/useAsync';

export default function RecorridoScreen() {
  const { id } = useLocalSearchParams<{ id: string }>();
  const insets = useSafeAreaInsets();
  const { data, error, loading, reload } = useFocusData(
    () => Promise.all([api.schedule(Number(id)), api.tracking(Number(id))]).then(([detail, tracking]) => ({ detail, tracking })),
    [id],
  );

  const back = () => (router.canGoBack() ? router.back() : router.replace('/historial'));
  const header = <AppHeader title="Detalle del Recorrido" left={{ icon: 'chevron-left', onPress: back, label: 'Volver' }} />;

  if (loading && !data) return <View style={{ flex: 1 }}>{header}<LoadingView /></View>;
  if (!data) return <View style={{ flex: 1 }}>{header}<MessageView icon="wifi-off" text={error ?? 'Sin datos.'} onAction={reload} /></View>;

  const { detail: s, tracking } = data;
  const vehicle = `${s.vehicle.name}${s.vehicle.plate ? ` (${s.vehicle.plate})` : ''}`;

  return (
    <View style={{ flex: 1 }}>
      {header}
      <ScrollView contentContainerStyle={{ paddingBottom: insets.bottom + spacing.xl }}>
        <View style={styles.info}>
          <View style={styles.top}>
            <View style={{ flex: 1 }}>
              <DetailRow icon="calendar-month" label="Fecha" value={dmy(s.date)} />
              <DetailRow icon="clock-outline" label="Turno" value={shiftLabel(s.shift)} />
            </View>
            <RouteStatusBadge status={s.status} />
          </View>
          <View style={styles.divider} />
          <DetailRow icon="map-marker" label="Zona" value={s.zone.name} />
          <DetailRow icon="truck" label="Vehículo" value={vehicle} />
          <DetailRow icon="account" label="Conductor" value={s.driver ?? '—'} />
          <DetailRow icon="account-group" label="Ayudantes" value={s.helpers.length ? s.helpers.map((h) => h.name).join(', ') : '—'} />
          {s.started_at && (
            <DetailRow
              icon="timer-outline"
              label="Horario real"
              value={`${timeOf(s.started_at)}${s.ended_at ? ` - ${timeOf(s.ended_at)}` : ''}`}
            />
          )}
        </View>

        <CityMap mode="replay" zone={tracking.zone} points={tracking.points} fitKey={tracking.id} style={styles.map} />

        <View style={styles.ratingBox}>
          <View style={styles.ratingRow}>
            <Icon name="star" size={30} color="#f5b301" />
            <View style={{ flex: 1 }}>
              <Text style={styles.ratingTitle}>
                Calificación: {s.rating.average !== null ? `${s.rating.average.toFixed(1)} / 5` : 'sin calificaciones'}
                {s.rating.count ? <Text style={styles.count}>{`  (${s.rating.count} ${s.rating.count === 1 ? 'vecino' : 'vecinos'})`}</Text> : null}
              </Text>
              {s.rating.mine ? (
                <>
                  <View style={{ flexDirection: 'row', alignItems: 'center', gap: 6, marginTop: 6 }}>
                    <Text style={styles.label}>Tu calificación:</Text>
                    <Stars value={s.rating.mine.rating} size={16} />
                  </View>
                  {s.rating.mine.comment ? (
                    <Text style={styles.comment}>
                      <Text style={styles.label}>Comentario: </Text>
                      {s.rating.mine.comment}
                    </Text>
                  ) : null}
                </>
              ) : null}
            </View>
          </View>
        </View>

        {s.can_rate && (
          <Button
            title={s.rating.mine ? 'Editar mi calificación' : 'Calificar el servicio'}
            icon="star-outline"
            variant={s.rating.mine ? 'outline' : 'primary'}
            onPress={() => router.push({ pathname: '/calificar/[id]', params: { id: s.id } })}
            style={{ marginHorizontal: spacing.lg, marginTop: spacing.md }}
          />
        )}
      </ScrollView>
    </View>
  );
}

const styles = StyleSheet.create({
  info: { backgroundColor: colors.surface, padding: spacing.lg, paddingVertical: spacing.md, borderBottomWidth: 1, borderBottomColor: colors.border },
  top: { flexDirection: 'row', alignItems: 'flex-start', gap: spacing.sm },
  divider: { height: 1, backgroundColor: '#eef1f4', marginVertical: 6 },
  map: { height: 260, flex: 0 },
  ratingBox: { margin: spacing.lg, marginBottom: 0, backgroundColor: colors.primarySoft, borderRadius: radius.md, padding: spacing.md },
  ratingRow: { flexDirection: 'row', alignItems: 'flex-start', gap: spacing.md },
  ratingTitle: { fontFamily: fonts.bold, color: colors.textStrong, fontSize: 15.5 },
  count: { fontFamily: fonts.regular, color: colors.muted, fontSize: 13 },
  label: { fontFamily: fonts.bold, color: colors.textStrong, fontSize: 14 },
  comment: { fontFamily: fonts.regular, color: colors.text, fontSize: 14, marginTop: 6, lineHeight: 20 },
});
