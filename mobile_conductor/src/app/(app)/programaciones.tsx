/** Pantalla 2 — Mis programaciones (lista por conductor, agrupada por fecha). */
import { router, useFocusEffect } from 'expo-router';
import { useCallback, useState } from 'react';
import { FlatList, Pressable, RefreshControl, StyleSheet, Text, View } from 'react-native';
import { api } from '../../api';
import type { Schedule } from '../../api/types';
import { useAuth } from '../../auth/AuthContext';
import { Avatar } from '../../components/Avatar';
import { SideMenu } from '../../components/SideMenu';
import { AppHeader, Badge, Card, Icon, LoadingView, MessageView, SectionTitle } from '../../components/ui';
import { tracker } from '../../tracking/tracker';
import { colors, fonts, radius, spacing } from '../../theme';
import { dateBadge, isToday, shiftLabel } from '../../utils/format';
import { useFocusData } from '../../utils/useAsync';

export default function ProgramacionesScreen() {
  const { user, signOut } = useAuth();
  const [menuOpen, setMenuOpen] = useState(false);
  const [hasActiveRoute, setHasActiveRoute] = useState(false);
  const { data, error, loading, refreshing, reload, refresh } = useFocusData(() => api.getSchedules());

  useFocusEffect(
    useCallback(() => {
      tracker.reconcile().then((a) => setHasActiveRoute(!!a)).catch(() => undefined);
    }, []),
  );

  if (!user) return null;

  const open = (s: Schedule) => router.push({ pathname: '/hoy', params: { scheduleId: String(s.id) } });

  return (
    <View style={{ flex: 1 }}>
      <AppHeader
        title="Mis Programaciones"
        left={{ icon: 'menu', onPress: () => setMenuOpen(true), label: 'Abrir menú' }}
        right={
          <Pressable onPress={() => router.push('/perfil')} hitSlop={12} accessibilityLabel="Mi perfil">
            <Icon name="account-circle" color={colors.white} size={28} />
          </Pressable>
        }
      />

      {loading && !data ? (
        <LoadingView text="Cargando programaciones…" />
      ) : error && !data ? (
        <MessageView icon="wifi-off" text={error} onAction={reload} />
      ) : (
        <FlatList
          data={data ?? []}
          keyExtractor={(s) => String(s.id)}
          contentContainerStyle={styles.list}
          refreshControl={<RefreshControl refreshing={refreshing} onRefresh={refresh} colors={[colors.primary]} />}
          ListHeaderComponent={
            <>
              <Card style={styles.driver} onPress={() => router.push('/perfil')}>
                <Avatar name={user.name} photoUrl={user.photo_url} size={46} />
                <View style={{ marginLeft: spacing.md, flex: 1 }}>
                  <Text style={styles.driverName}>Conductor: {user.name}</Text>
                  <Text style={styles.driverDni}>DNI: {user.dni}</Text>
                </View>
                <Icon name="chevron-right" color={colors.muted} />
              </Card>

              {hasActiveRoute && (
                <Card style={styles.activeBanner} onPress={() => router.push('/recorrido')}>
                  <View style={styles.activeIcon}>
                    <Icon name="truck-fast" color={colors.white} size={22} />
                  </View>
                  <View style={{ flex: 1, marginLeft: spacing.md }}>
                    <Text style={styles.activeTitle}>Recorrido en curso</Text>
                    <Text style={styles.activeText}>Toca para volver al mapa</Text>
                  </View>
                  <Badge text="Continuar" tone="success" />
                </Card>
              )}

              <SectionTitle>Programaciones</SectionTitle>
            </>
          }
          ListEmptyComponent={<MessageView icon="calendar-blank-outline" text="No tienes programaciones pendientes." />}
          renderItem={({ item }) => <ScheduleCard schedule={item} onPress={() => open(item)} />}
          ItemSeparatorComponent={() => <View style={{ height: spacing.md }} />}
        />
      )}

      <SideMenu visible={menuOpen} driver={user} current="/programaciones" onClose={() => setMenuOpen(false)} onSignOut={signOut} />
    </View>
  );
}

function ScheduleCard({ schedule, onPress }: { schedule: Schedule; onPress: () => void }) {
  const badge = dateBadge(schedule.date);
  const today = isToday(schedule.date);
  const inProgress = schedule.status === 'EN_RECORRIDO';
  return (
    <Card style={styles.item} onPress={onPress}>
      <View style={[styles.dateBox, today && { backgroundColor: colors.brandGreen }]}>
        <Text style={styles.dateDay}>{badge.day}</Text>
        <Text style={styles.dateMonth}>{badge.month}</Text>
        <Text style={styles.dateYear}>{badge.year}</Text>
      </View>
      <View style={{ flex: 1, marginLeft: spacing.md }}>
        <View style={styles.line}>
          <Icon name="map-marker" size={17} color={colors.primary} />
          <Text style={styles.zone} numberOfLines={1}>
            {schedule.zone.name}
          </Text>
          {inProgress ? <Badge text="En ruta" tone="info" dot /> : today ? <Badge text="Hoy" tone="success" /> : null}
        </View>
        <Text style={styles.detail} numberOfLines={1}>
          Vehículo: {schedule.vehicle.name}
          {schedule.vehicle.plate ? ` (${schedule.vehicle.plate})` : ''}
        </Text>
        <View style={styles.line}>
          <Icon name="clock-outline" size={15} color={colors.muted} />
          <Text style={styles.detail}>Turno: {shiftLabel(schedule.shift)}</Text>
        </View>
        <View style={styles.line}>
          <Icon name="calendar-sync" size={15} color={colors.muted} />
          <Text style={styles.detail}>{schedule.days.join(', ')}</Text>
        </View>
      </View>
      <Icon name="chevron-right" color={colors.muted} />
    </Card>
  );
}

const styles = StyleSheet.create({
  list: { padding: spacing.lg, paddingBottom: spacing.xl * 2 },
  driver: { flexDirection: 'row', alignItems: 'center' },
  driverName: { fontSize: 15, fontFamily: fonts.bold, color: colors.textStrong },
  driverDni: { color: colors.muted, fontFamily: fonts.regular, marginTop: 2 },
  activeBanner: {
    flexDirection: 'row',
    alignItems: 'center',
    marginTop: spacing.md,
    backgroundColor: colors.successBg,
    borderColor: '#bfe3cb',
  },
  activeIcon: { width: 40, height: 40, borderRadius: 20, backgroundColor: colors.brandGreen, alignItems: 'center', justifyContent: 'center' },
  activeTitle: { color: colors.successText, fontFamily: fonts.bold },
  activeText: { color: colors.successText, fontFamily: fonts.regular, fontSize: 12 },
  item: { flexDirection: 'row', alignItems: 'center' },
  dateBox: {
    width: 62,
    paddingVertical: spacing.sm,
    borderRadius: radius.sm,
    backgroundColor: colors.primary,
    alignItems: 'center',
  },
  dateDay: { color: colors.white, fontSize: 22, fontFamily: fonts.extrabold },
  dateMonth: { color: colors.accent, fontSize: 12, fontFamily: fonts.bold, letterSpacing: 0.5 },
  dateYear: { color: '#c9d6e3', fontSize: 11, fontFamily: fonts.medium },
  line: { flexDirection: 'row', alignItems: 'center', gap: 5, marginTop: 3 },
  zone: { fontSize: 15, fontFamily: fonts.bold, color: colors.textStrong, flexShrink: 1, marginRight: 4 },
  detail: { color: colors.text, fontFamily: fonts.regular, fontSize: 13, marginTop: 2 },
});
