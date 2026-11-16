/** Pantalla 7 — Historial de recorridos finalizados, con su calificación promedio. */
import { router } from 'expo-router';
import { FlatList, RefreshControl, StyleSheet, Text, View } from 'react-native';
import { api } from '../../api';
import type { ScheduleSummary } from '../../api/types';
import { AppHeader, Card, Icon, LoadingView, MessageView, RouteStatusBadge } from '../../components/ui';
import { colors, fonts, spacing } from '../../theme';
import { dmy } from '../../utils/format';
import { useFocusData } from '../../utils/useAsync';

export default function HistorialScreen() {
  const { data, error, loading, refreshing, reload, refresh } = useFocusData(() => api.history());

  return (
    <View style={{ flex: 1 }}>
      <AppHeader title="Historial de Recorridos" />
      {loading && !data ? (
        <LoadingView />
      ) : error && !data ? (
        <MessageView icon="wifi-off" text={error} onAction={reload} />
      ) : (
        <FlatList
          data={data ?? []}
          keyExtractor={(s) => String(s.id)}
          contentContainerStyle={styles.list}
          refreshControl={<RefreshControl refreshing={refreshing} onRefresh={refresh} colors={[colors.primary]} />}
          ListEmptyComponent={<MessageView icon="history" text="Aún no hay recorridos finalizados en tu zona." />}
          renderItem={({ item }) => <HistoryRow item={item} />}
        />
      )}
    </View>
  );
}

function HistoryRow({ item }: { item: ScheduleSummary }) {
  return (
    <Card style={styles.card} onPress={() => router.push({ pathname: '/recorrido/[id]', params: { id: item.id } })}>
      <Icon name="calendar-month" size={24} color={colors.primary} />
      <View style={{ flex: 1, marginLeft: spacing.md }}>
        <View style={styles.titleRow}>
          <Text style={styles.date}>{dmy(item.date)}</Text>
          <RouteStatusBadge status={item.status} />
        </View>
        <Text style={styles.line}>Zona: {item.zone.name}</Text>
        <Text style={styles.line}>Turno: {item.shift.name}</Text>
        <View style={styles.ratingRow}>
          <Icon name="star" size={18} color="#f5b301" />
          <Text style={styles.rating}>
            {item.rating.average !== null ? item.rating.average.toFixed(1) : '—'}
            <Text style={styles.count}> ({item.rating.count})</Text>
          </Text>
          {item.rating.mine ? (
            <Text style={styles.mine}>· Tú: {item.rating.mine.rating}★</Text>
          ) : (
            <Text style={styles.pending}>· Sin tu calificación</Text>
          )}
        </View>
      </View>
      <Icon name="chevron-right" size={26} color={colors.primary} />
    </Card>
  );
}

const styles = StyleSheet.create({
  list: { padding: spacing.lg, gap: spacing.md, flexGrow: 1 },
  card: { flexDirection: 'row', alignItems: 'center' },
  titleRow: { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', gap: 6 },
  date: { fontFamily: fonts.bold, fontSize: 16, color: colors.textStrong },
  line: { fontFamily: fonts.regular, fontSize: 13.5, color: colors.text, marginTop: 2 },
  ratingRow: { flexDirection: 'row', alignItems: 'center', gap: 4, marginTop: 6, flexWrap: 'wrap' },
  rating: { fontFamily: fonts.bold, fontSize: 14, color: colors.textStrong },
  count: { fontFamily: fonts.regular, color: colors.muted },
  mine: { fontFamily: fonts.semibold, fontSize: 12.5, color: colors.brandGreen },
  pending: { fontFamily: fonts.medium, fontSize: 12.5, color: colors.muted },
});
