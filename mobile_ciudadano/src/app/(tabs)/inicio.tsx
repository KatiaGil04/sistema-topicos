/** Pantalla 3 — Mis programaciones: recojos programados en mi zona, por mes. */
import { router } from 'expo-router';
import { useState } from 'react';
import { FlatList, Pressable, RefreshControl, StyleSheet, Text, View } from 'react-native';
import { api } from '../../api';
import type { ScheduleSummary } from '../../api/types';
import { useAuth } from '../../auth/AuthContext';
import { AppHeader, Card, DateBadge, Icon, LoadingView, MessageView, RouteStatusBadge } from '../../components/ui';
import { colors, fonts, radius, spacing } from '../../theme';
import { addMonths, currentMonth, dateBadge, monthLabel, weekdayDate } from '../../utils/format';
import { useFocusData } from '../../utils/useAsync';

export default function InicioScreen() {
  const { user } = useAuth();
  const [month, setMonth] = useState(currentMonth());
  const { data, error, loading, refreshing, reload, refresh } = useFocusData(() => api.schedules(month), [month]);

  const refreshButton = (
    <Pressable onPress={reload} hitSlop={10} accessibilityLabel="Actualizar">
      <Icon name="refresh" size={24} color={colors.white} />
    </Pressable>
  );

  return (
    <View style={{ flex: 1 }}>
      <AppHeader title="Mis Programaciones" right={refreshButton} />

      <View style={styles.monthBar}>
        <Pressable onPress={() => setMonth(addMonths(month, -1))} hitSlop={10} accessibilityLabel="Mes anterior">
          <Icon name="chevron-left" size={26} />
        </Pressable>
        <View style={styles.monthChip}>
          <Icon name="calendar-month" size={22} />
          <Text style={styles.monthText}>{monthLabel(month)}</Text>
        </View>
        <Pressable onPress={() => setMonth(addMonths(month, 1))} hitSlop={10} accessibilityLabel="Mes siguiente">
          <Icon name="chevron-right" size={26} />
        </Pressable>
      </View>

      <Pressable style={styles.zonePill} onPress={() => router.push('/zona')}>
        <Icon name="map-marker" size={16} color={colors.primaryHover} />
        <Text style={styles.zonePillText} numberOfLines={1}>
          {user?.zone?.name ?? 'Sin zona'}
        </Text>
        <Text style={styles.zonePillLink}>Cambiar</Text>
      </Pressable>

      {loading && !data ? (
        <LoadingView />
      ) : error && !data ? (
        <MessageView icon="wifi-off" text={error} onAction={reload} />
      ) : (
        <FlatList
          data={data?.schedules ?? []}
          keyExtractor={(s) => String(s.id)}
          contentContainerStyle={styles.list}
          refreshControl={<RefreshControl refreshing={refreshing} onRefresh={refresh} colors={[colors.primary]} />}
          ListEmptyComponent={<MessageView icon="calendar-blank-outline" text={`No hay recojos programados en tu zona para ${monthLabel(month).toLowerCase()}.`} />}
          renderItem={({ item }) => <ScheduleCard item={item} />}
        />
      )}
    </View>
  );
}

function ScheduleCard({ item }: { item: ScheduleSummary }) {
  const badge = dateBadge(item.date);
  const live = item.status === 'in_progress';
  return (
    <Card style={[styles.card, live && styles.cardLive]} onPress={() => router.push({ pathname: '/programacion/[id]', params: { id: item.id } })}>
      <DateBadge {...badge} />
      <View style={{ flex: 1, marginLeft: spacing.md }}>
        <View style={styles.titleRow}>
          <Text style={styles.date}>{weekdayDate(item.date)}</Text>
          <RouteStatusBadge status={item.status} />
        </View>
        <View style={styles.shiftRow}>
          <Icon name="clock-outline" size={18} color={colors.primaryHover} />
          <Text style={styles.shift}>
            Turno: {item.shift.name}
            {item.shift.start_time ? `\n(${item.shift.start_time} - ${item.shift.end_time})` : ''}
          </Text>
        </View>
        {live && (
          <View style={styles.liveRow}>
            <View style={styles.liveDot} />
            <Text style={styles.liveText}>El camión está en tu zona · ver en vivo</Text>
          </View>
        )}
      </View>
      <Icon name="chevron-right" size={26} color={colors.primary} />
    </Card>
  );
}

const styles = StyleSheet.create({
  monthBar: { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', paddingHorizontal: spacing.lg, paddingTop: spacing.md },
  monthChip: {
    flex: 1,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 8,
    marginHorizontal: spacing.md,
    backgroundColor: colors.primarySoft,
    borderRadius: radius.md,
    paddingVertical: 10,
  },
  monthText: { fontFamily: fonts.bold, color: colors.textStrong, fontSize: 16 },
  zonePill: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    alignSelf: 'center',
    marginTop: spacing.sm,
    paddingHorizontal: 12,
    paddingVertical: 5,
    borderRadius: radius.pill,
    backgroundColor: colors.surface,
    borderWidth: 1,
    borderColor: colors.border,
    maxWidth: '90%',
  },
  zonePillText: { fontFamily: fonts.semibold, color: colors.textStrong, fontSize: 13, flexShrink: 1 },
  zonePillLink: { fontFamily: fonts.semibold, color: colors.primaryHover, fontSize: 12.5, textDecorationLine: 'underline' },
  list: { padding: spacing.lg, gap: spacing.md, flexGrow: 1 },
  card: { flexDirection: 'row', alignItems: 'center' },
  cardLive: { borderColor: colors.primaryHover, borderWidth: 1.5 },
  titleRow: { flexDirection: 'row', alignItems: 'center', flexWrap: 'wrap', gap: 6, justifyContent: 'space-between' },
  date: { fontFamily: fonts.bold, fontSize: 14.5, color: colors.textStrong },
  shiftRow: { flexDirection: 'row', alignItems: 'flex-start', gap: 6, marginTop: 8 },
  shift: { fontFamily: fonts.regular, fontSize: 13.5, color: colors.text, lineHeight: 19 },
  liveRow: { flexDirection: 'row', alignItems: 'center', gap: 6, marginTop: 6 },
  liveDot: { width: 8, height: 8, borderRadius: 4, backgroundColor: colors.brandGreen },
  liveText: { fontFamily: fonts.semibold, fontSize: 12.5, color: colors.brandGreen },
});
