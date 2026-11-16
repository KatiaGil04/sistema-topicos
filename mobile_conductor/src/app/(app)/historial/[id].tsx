/** Pantalla 9 — Detalle del recorrido: trayectoria real en el mapa + datos + observación. */
import { router, useLocalSearchParams } from 'expo-router';
import { useCallback, useState } from 'react';
import { Modal, ScrollView, StyleSheet, Text, View } from 'react-native';
import { api } from '../../../api';
import { RouteMap } from '../../../components/RouteMap';
import { AppHeader, Button, Card, Icon, LoadingView, MessageView, RouteStatusBadge } from '../../../components/ui';
import { colors, fonts, radius, spacing } from '../../../theme';
import { elapsed, shortDate, timeOf } from '../../../utils/format';
import { useFocusData } from '../../../utils/useAsync';

export default function DetalleRecorridoScreen() {
  const { id } = useLocalSearchParams<{ id: string }>();
  const [fullMap, setFullMap] = useState(false);
  const loader = useCallback(() => api.getRoute(Number(id)), [id]);
  const { data: route, error, loading, reload } = useFocusData(loader);

  const back = () => (router.canGoBack() ? router.back() : router.replace('/historial'));
  const header = <AppHeader title="Detalle del recorrido" subtitle={route?.code} left={{ icon: 'arrow-left', onPress: back, label: 'Volver' }} />;

  if (loading && !route) return <View style={{ flex: 1 }}>{header}<LoadingView /></View>;
  if (error || !route) {
    return (
      <View style={{ flex: 1 }}>
        {header}
        <MessageView icon="alert-circle-outline" text={error ?? 'No se encontró el recorrido.'} onAction={reload} />
      </View>
    );
  }

  const duration =
    route.started_at && route.ended_at ? elapsed(new Date(route.ended_at).getTime() - new Date(route.started_at).getTime()) : null;
  const hasMap = route.points.length > 0 || (route.zone.coordinates?.length ?? 0) > 0;

  return (
    <View style={{ flex: 1 }}>
      {header}
      <ScrollView contentContainerStyle={styles.content}>
        <Card>
          <View style={styles.topRow}>
            <View style={{ flex: 1 }}>
              <View style={styles.line}>
                <Icon name="calendar-month" size={18} />
                <Text style={styles.strong}>{route.started_at ? shortDate(route.started_at) : '—'}</Text>
                <Text style={styles.time}>
                  {route.started_at ? timeOf(route.started_at) : '--:--'} - {route.ended_at ? timeOf(route.ended_at) : '…'}
                </Text>
              </View>
              <View style={styles.line}>
                <Icon name="map-marker" size={18} />
                <Text style={styles.strong}>{route.zone.name}</Text>
                <Text style={styles.normal}>|  {route.vehicle.name}</Text>
              </View>
              <View style={styles.line}>
                <Icon name="account-group" size={18} />
                <Text style={[styles.normal, { flexShrink: 1 }]}>{route.helpers.map((h) => h.name).join(', ') || '—'}</Text>
              </View>
            </View>
            <RouteStatusBadge status={route.status} />
          </View>
        </Card>

        <View style={styles.mapBox}>
          {hasMap ? (
            <RouteMap points={route.points} mode="replay" zone={route.zone.coordinates} />
          ) : (
            <MessageView icon="map-marker-off" text="Este recorrido no tiene coordenadas registradas." />
          )}
        </View>

        <Card style={styles.startEnd}>
          <Metric icon="map-marker" color={colors.brandGreen} label="Inicio" value={route.started_at ? timeOf(route.started_at) : '—'} />
          <Metric icon="timer-outline" color={colors.primary} label="Duración" value={duration ?? '—'} center />
          <Metric icon="map-marker" color={colors.dangerStrong} label="Fin" value={route.ended_at ? timeOf(route.ended_at) : '—'} right />
        </Card>
        <Text style={styles.points}>{route.points.length} puntos GPS registrados</Text>

        <Card style={{ marginTop: spacing.md }}>
          <Text style={styles.obsTitle}>Observación</Text>
          <Text style={styles.normal}>{route.observation || 'Sin observación.'}</Text>
        </Card>

        <Button title="Ver recorrido en mapa" icon="map-search-outline" onPress={() => setFullMap(true)} disabled={!hasMap} style={{ marginTop: spacing.lg }} />
      </ScrollView>

      <Modal visible={fullMap} animationType="slide" onRequestClose={() => setFullMap(false)}>
        <AppHeader title="Trayectoria" subtitle={route.zone.name} left={{ icon: 'close', onPress: () => setFullMap(false), label: 'Cerrar mapa' }} />
        <RouteMap points={route.points} mode="replay" zone={route.zone.coordinates} />
      </Modal>
    </View>
  );
}

function Metric(props: { icon: 'map-marker' | 'timer-outline'; color: string; label: string; value: string; center?: boolean; right?: boolean }) {
  return (
    <View style={{ alignItems: props.right ? 'flex-end' : props.center ? 'center' : 'flex-start', flex: 1 }}>
      <View style={styles.line}>
        <Icon name={props.icon} size={17} color={props.color} />
        <Text style={styles.metricLabel}>{props.label}</Text>
      </View>
      <Text style={styles.big}>{props.value}</Text>
    </View>
  );
}

const styles = StyleSheet.create({
  content: { padding: spacing.lg, paddingBottom: spacing.xl * 2 },
  topRow: { flexDirection: 'row', alignItems: 'flex-start', gap: spacing.sm },
  line: { flexDirection: 'row', alignItems: 'center', gap: 6, marginVertical: 2 },
  strong: { fontFamily: fonts.bold, color: colors.textStrong, fontSize: 15 },
  time: { fontFamily: fonts.medium, color: colors.primaryHover },
  normal: { color: colors.text, fontSize: 14, fontFamily: fonts.regular },
  mapBox: {
    height: 280,
    marginTop: spacing.md,
    borderRadius: radius.md,
    overflow: 'hidden',
    borderWidth: 1,
    borderColor: colors.border,
  },
  startEnd: { flexDirection: 'row', justifyContent: 'space-between', marginTop: spacing.md },
  metricLabel: { color: colors.muted, fontFamily: fonts.medium, fontSize: 12 },
  big: { fontSize: 18, fontFamily: fonts.extrabold, color: colors.textStrong, marginTop: 2 },
  points: { color: colors.muted, fontFamily: fonts.regular, fontSize: 12, textAlign: 'center', marginTop: spacing.sm },
  obsTitle: { fontFamily: fonts.bold, color: colors.textStrong, marginBottom: 4 },
});
