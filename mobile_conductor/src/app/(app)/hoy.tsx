import { router, useLocalSearchParams } from 'expo-router';
import { useState } from 'react';
import { Alert, FlatList, Linking, RefreshControl, ScrollView, StyleSheet, Text, View } from 'react-native';
import { api } from '../../api';
import { errorMessage } from '../../api/client';
import type { AttendanceEntry } from '../../api/types';
import {
  AppHeader,
  Badge,
  Button,
  Card,
  DialogModal,
  Icon,
  InfoRow,
  LoadingView,
  MessageView,
  SectionTitle,
} from '../../components/ui';
import { PermissionDeniedError, tracker } from '../../tracking/tracker';
import { colors, fonts, radius, spacing } from '../../theme';
import { isToday, longDate, shiftLabel, toLocalDateString } from '../../utils/format';
import { useFocusData } from '../../utils/useAsync';

export default function HoyScreen() {
  const params = useLocalSearchParams<{ scheduleId?: string }>();
  const scheduleId = params.scheduleId ? Number(params.scheduleId) : undefined;
  const [confirmOpen, setConfirmOpen] = useState(false);
  const [starting, setStarting] = useState(false);
  const [marking, setMarking] = useState(false);
  const [markOpen, setMarkOpen] = useState(false);

  const { data, error, loading, reload } = useFocusData(async () => {
    const [today, local] = await Promise.all([api.getToday(scheduleId), tracker.reconcile()]);
    return { today, local };
  });

  const back = () => (router.canGoBack() ? router.back() : router.replace('/programaciones'));
  const header = <AppHeader title="Programación de Hoy" left={{ icon: 'arrow-left', onPress: back, label: 'Volver' }} />;

  if (loading && !data) return <View style={{ flex: 1 }}>{header}<LoadingView /></View>;
  if (error || !data) {
    return (
      <View style={{ flex: 1 }}>
        {header}
        <MessageView icon="wifi-off" text={error ?? 'Sin datos.'} onAction={reload} />
      </View>
    );
  }

  const { today, local } = data;
  const schedule = today.schedule;
  const scheduledToday = !!schedule && isToday(schedule.date);
  const thisRouteActive = !!schedule && (today.active_route_id !== null || local?.route.schedule_id === schedule.id);
  const otherRouteActive = !!local && !!schedule && local.route.schedule_id !== schedule.id;
  const blockers = today.blocking_reasons ?? [];
  const canStart = scheduledToday && today.all_present && blockers.length === 0 && !otherRouteActive;

  const start = async () => {
    if (!schedule) return;
    setStarting(true);
    try {
      const { route } = await api.startRoute(schedule.id, new Date().toISOString());
      const mode = await tracker.start(route);
      setConfirmOpen(false);
      router.replace({ pathname: '/recorrido', params: mode === 'foreground' ? { aviso: '1' } : {} });
    } catch (e) {
      setConfirmOpen(false);
      if (e instanceof PermissionDeniedError) {
        Alert.alert('Permiso de ubicación', e.message, [
          { text: 'Cancelar', style: 'cancel' },
          { text: 'Abrir ajustes', onPress: () => Linking.openSettings() },
        ]);
      } else {
        Alert.alert('No se pudo iniciar el recorrido', errorMessage(e));
        reload();
      }
    } finally {
      setStarting(false);
    }
  };

  const resumeRoute = async () => {
    const remoteId = today.active_route_id;
    if (local || !remoteId) {
      router.replace('/recorrido');
      return;
    }
    setStarting(true);
    try {
      const mode = await tracker.adopt(remoteId);
      router.replace({ pathname: '/recorrido', params: mode === 'foreground' ? { aviso: '1' } : {} });
    } catch (e) {
      if (e instanceof PermissionDeniedError) {
        Alert.alert('Permiso de ubicación', e.message, [
          { text: 'Cancelar', style: 'cancel' },
          { text: 'Abrir ajustes', onPress: () => Linking.openSettings() },
        ]);
      } else {
        Alert.alert('No se pudo retomar el recorrido', errorMessage(e));
        reload();
      }
    } finally {
      setStarting(false);
    }
  };

  const markMyAttendance = async () => {
    if (!schedule) return;
    setMarking(true);
    try {
      await api.markAttendance(schedule.id);
      setMarkOpen(false);
      reload();
    } catch (e) {
      setMarkOpen(false);
      Alert.alert('No se pudo marcar la asistencia', errorMessage(e));
    } finally {
      setMarking(false);
    }
  };

  let hints: string[] = [];
  if (schedule && !thisRouteActive) {
    if (otherRouteActive) hints = ['Ya tienes otro recorrido en curso. Finalízalo primero.'];
    else if (blockers.length) hints = blockers;
    else if (!scheduledToday) hints = ['Solo puedes iniciar el recorrido el día programado.'];
    else if (!today.all_present) hints = ['Falta confirmar la asistencia de parte del personal.'];
  }

  const dateCard = (
    <Card style={styles.dateRow}>
      <Icon name="calendar-month" size={22} />
      <Text style={styles.dateText}>{longDate(schedule?.date ?? toLocalDateString())}</Text>
    </Card>
  );

  if (!schedule) {
    return (
      <View style={{ flex: 1 }}>
        {header}
        <ScrollView contentContainerStyle={styles.content}>
          {dateCard}
          <StatusBanner ok={false} text="No hay programación para hoy" />
          <MessageView icon="calendar-remove-outline" text="Revisa tus próximas programaciones en el menú principal." />
        </ScrollView>
      </View>
    );
  }

  const presentCount = today.attendance.filter((a) => a.status === 'present').length;

  const listHeader = (
    <>
      {dateCard}
      <StatusBanner
        ok={scheduledToday || thisRouteActive}
        text={thisRouteActive ? 'Recorrido en curso' : scheduledToday ? 'Hay programación para hoy' : 'Programación de otro día'}
      />

      <Card style={{ marginTop: spacing.md, paddingVertical: spacing.xs }}>
        <InfoRow icon="map-marker" label="Zona" value={schedule.zone.name} bold />
        <InfoRow
          icon="truck"
          label="Vehículo"
          value={`${schedule.vehicle.name}${schedule.vehicle.plate ? ` (${schedule.vehicle.plate})` : ''}`}
          bold
        />
        <InfoRow icon="clock-outline" label="Turno" value={shiftLabel(schedule.shift)} last />
      </Card>

      <View style={styles.listTitleRow}>
        <SectionTitle style={{ flex: 1 }}>Tripulación y asistencia</SectionTitle>
        <View style={styles.listTitleBadge}>
          <Badge
            text={`${presentCount}/${today.attendance.length} presentes`}
            tone={today.all_present ? 'success' : 'warning'}
          />
        </View>
      </View>
    </>
  );

  const listFooter = (
    <>
      {today.can_mark_attendance && (
        <Button
          title="Marcar mi asistencia"
          icon="account-check"
          variant="success"
          loading={marking}
          onPress={() => setMarkOpen(true)}
          style={{ marginTop: spacing.md }}
        />
      )}

      {hints.length > 0 && (
        <View style={styles.hint}>
          <Icon name="information-outline" size={18} color={colors.warningText} />
          <View style={{ flex: 1 }}>
            {hints.map((h) => (
              <Text key={h} style={styles.hintText}>
                {hints.length > 1 ? '• ' : ''}
                {h}
              </Text>
            ))}
          </View>
        </View>
      )}

      {thisRouteActive ? (
        <Button title="Continuar recorrido" icon="map-marker-path" uppercase loading={starting} onPress={resumeRoute} style={styles.cta} />
      ) : (
        <Button title="Iniciar recorrido" icon="play-circle-outline" uppercase disabled={!canStart} onPress={() => setConfirmOpen(true)} style={styles.cta} />
      )}
    </>
  );

  return (
    <View style={{ flex: 1 }}>
      {header}
      <FlatList
        data={today.attendance}
        keyExtractor={(item, index) => `${item.employee_id}-${index}`}
        renderItem={({ item }) => <CrewMemberItem entry={item} />}
        ItemSeparatorComponent={() => <View style={{ height: spacing.sm }} />}
        ListHeaderComponent={listHeader}
        ListFooterComponent={listFooter}
        ListEmptyComponent={
          <Card>
            <Text style={styles.value}>No hay tripulación registrada.</Text>
          </Card>
        }
        contentContainerStyle={styles.content}
        refreshControl={<RefreshControl refreshing={loading && !!data} onRefresh={reload} />}
      />

      <DialogModal
        visible={markOpen}
        title="Marcar mi asistencia"
        message="¿Confirmas que estás presente para este turno? Solo se registra tu asistencia."
        confirmText="Aceptar"
        loading={marking}
        onConfirm={markMyAttendance}
        onCancel={marking ? undefined : () => setMarkOpen(false)}
      />

      <DialogModal
        visible={confirmOpen}
        title="¡Todo el personal ha asistido!"
        message="Puede iniciar el recorrido."
        confirmText="Aceptar"
        loading={starting}
        onConfirm={start}
        onCancel={starting ? undefined : () => setConfirmOpen(false)}
      />
    </View>
  );
}

function StatusBanner({ ok, text }: { ok: boolean; text: string }) {
  return (
    <View style={[styles.banner, { backgroundColor: ok ? colors.successBg : colors.warningBg }]}>
      <Icon name={ok ? 'check-circle' : 'alert-circle'} color={ok ? colors.successText : colors.warningText} size={24} />
      <Text style={[styles.bannerText, { color: ok ? colors.successText : colors.warningText }]}>{text}</Text>
    </View>
  );
}

function CrewMemberItem({ entry }: { entry: AttendanceEntry }) {
  const status =
    entry.status === 'present'
      ? { text: 'Presente', tone: 'success' as const, icon: 'check-circle' as const }
      : entry.status === 'absent'
        ? { text: 'Ausente', tone: 'danger' as const, icon: 'close-circle' as const }
        : { text: 'Pendiente', tone: 'warning' as const, icon: 'clock-outline' as const };
  const roleLabel = entry.role === 'driver' ? 'Conductor' : 'Ayudante';
  const name = entry.full_name ?? entry.name;
  return (
    <Card style={[styles.crewItem, entry.is_me && styles.crewItemMe]}>
      <View style={[styles.crewAvatar, { backgroundColor: entry.role === 'driver' ? colors.primary : colors.primarySoft }]}>
        <Icon name={entry.role === 'driver' ? 'steering' : 'account-hard-hat'} size={20} color={entry.role === 'driver' ? '#fff' : colors.primary} />
      </View>
      <View style={{ flex: 1, marginLeft: spacing.md }}>
        <Text style={[styles.crewName, entry.is_me && { fontFamily: fonts.bold }]} numberOfLines={1}>
          {name}
          {entry.is_me ? ' (Tú)' : ''}
        </Text>
        <Text style={styles.crewMeta}>
          {roleLabel}
          {entry.dni ? ` · DNI ${entry.dni}` : ''}
        </Text>
      </View>
      <Badge text={status.text} tone={status.tone} icon={status.icon} />
    </Card>
  );
}

const styles = StyleSheet.create({
  content: { padding: spacing.lg, paddingBottom: spacing.xl * 2 },
  dateRow: { flexDirection: 'row', alignItems: 'center', backgroundColor: colors.primarySoft, borderColor: colors.primarySoft },
  dateText: { marginLeft: spacing.md, fontSize: 15, color: colors.textStrong, fontFamily: fonts.semibold },
  banner: { flexDirection: 'row', alignItems: 'center', borderRadius: radius.md, padding: spacing.md, marginTop: spacing.md },
  bannerText: { marginLeft: spacing.sm, fontFamily: fonts.bold, fontSize: 15 },
  value: { color: colors.text, fontSize: 15, fontFamily: fonts.regular },
  listTitleRow: { flexDirection: 'row', alignItems: 'flex-start' },
  listTitleBadge: { marginTop: spacing.xl },
  crewItem: { flexDirection: 'row', alignItems: 'center', paddingVertical: spacing.md },
  crewItemMe: { borderColor: colors.primary, borderWidth: 1.5 },
  crewAvatar: { width: 40, height: 40, borderRadius: 20, alignItems: 'center', justifyContent: 'center' },
  crewName: { color: colors.textStrong, fontSize: 15, fontFamily: fonts.semibold },
  crewMeta: { color: colors.muted, fontSize: 12.5, fontFamily: fonts.regular, marginTop: 2 },
  hint: {
    flexDirection: 'row',
    gap: 8,
    backgroundColor: colors.warningBg,
    borderRadius: radius.md,
    padding: spacing.md,
    marginTop: spacing.lg,
  },
  hintText: { color: colors.warningText, fontFamily: fonts.medium, fontSize: 13, lineHeight: 19 },
  cta: { marginTop: spacing.lg },
});
