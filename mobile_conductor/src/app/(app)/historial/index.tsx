/** Pantalla 8 — Historial de recorridos. */
import { router } from 'expo-router';
import { FlatList, RefreshControl, StyleSheet, Text, View } from 'react-native';
import { api } from '../../../api';
import { AppHeader, Card, Icon, LoadingView, MessageView, RouteStatusBadge } from '../../../components/ui';
import { colors, fonts, spacing } from '../../../theme';
import { shortDate, timeOf } from '../../../utils/format';
import { useFocusData } from '../../../utils/useAsync';

export default function HistorialScreen() {
  const { data, error, loading, refreshing, reload, refresh } = useFocusData(() => api.getRoutes());
  const back = () => (router.canGoBack() ? router.back() : router.replace('/programaciones'));

  return (
    <View style={{ flex: 1 }}>
      <AppHeader title="Historial de recorridos" left={{ icon: 'arrow-left', onPress: back, label: 'Volver' }} />
      {loading && !data ? (
        <LoadingView text="Cargando historial…" />
      ) : error && !data ? (
        <MessageView icon="wifi-off" text={error} onAction={reload} />
      ) : (
        <FlatList
          data={data ?? []}
          keyExtractor={(r) => String(r.id)}
          contentContainerStyle={styles.list}
          refreshControl={<RefreshControl refreshing={refreshing} onRefresh={refresh} colors={[colors.primary]} />}
          ItemSeparatorComponent={() => <View style={{ height: spacing.md }} />}
          ListEmptyComponent={<MessageView icon="history" text="Aún no tienes recorridos registrados." />}
          renderItem={({ item }) => (
            <Card style={styles.item} onPress={() => router.push({ pathname: '/historial/[id]', params: { id: String(item.id) } })}>
              <View style={{ flex: 1 }}>
                <View style={styles.line}>
                  <Text style={styles.date}>{item.started_at ? shortDate(item.started_at) : '—'}</Text>
                  <Text style={styles.time}>
                    {item.started_at ? timeOf(item.started_at) : '--:--'} - {item.ended_at ? timeOf(item.ended_at) : '…'}
                  </Text>
                </View>
                <View style={[styles.line, { marginTop: 6 }]}>
                  <Icon name="map-marker" size={17} />
                  <Text style={styles.detail} numberOfLines={1}>
                    {item.zone.name}
                    <Text style={styles.sep}>{'  |  '}</Text>
                    {item.vehicle.name}
                  </Text>
                </View>
                <View style={{ marginTop: spacing.sm }}>
                  <RouteStatusBadge status={item.status} />
                </View>
              </View>
              <Icon name="chevron-right" color={colors.muted} />
            </Card>
          )}
        />
      )}
    </View>
  );
}

const styles = StyleSheet.create({
  list: { padding: spacing.lg, paddingBottom: spacing.xl * 2 },
  item: { flexDirection: 'row', alignItems: 'center' },
  line: { flexDirection: 'row', alignItems: 'center', gap: 8 },
  date: { fontSize: 16, fontFamily: fonts.extrabold, color: colors.textStrong },
  time: { fontSize: 14, fontFamily: fonts.medium, color: colors.primaryHover },
  detail: { color: colors.text, fontFamily: fonts.regular, flexShrink: 1 },
  sep: { color: colors.disabled },
});
