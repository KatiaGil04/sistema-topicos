/**
 * Pantallas 3 y 4 — Programación del día + validación de asistencia.
 * El botón INICIAR RECORRIDO solo se habilita si todo el personal asistió y el servidor
 * no reporta otros bloqueos (mismas reglas que "Operación del día" del panel web).
 * Recibe ?scheduleId= desde "Mis programaciones"; sin parámetro muestra la de hoy.
 */
import { router, useLocalSearchParams } from 'expo-router';
import { useState } from 'react';
import { Alert, Linking, ScrollView, StyleSheet, Text, View } from 'react-native';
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

  // Si el servidor tiene el recorrido en curso pero este teléfono no lo registra
  // (se inició desde el panel web, por ejemplo), se retoma aquí antes de abrir el mapa.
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

  let hints: string[] = [];
  if (schedule && !thisRouteActive) {
    if (otherRouteActive) hints = ['Ya tienes otro recorrido en curso. Finalízalo primero.'];
    else if (blockers.length) hints = blockers;
    else if (!scheduledToday) hints = ['Solo puedes iniciar el recorrido el día programado.'];
    else if (!today.all_present) hints = ['Falta confirmar la asistencia de parte del personal.'];
  }

  return (
    <View style={{ flex: 1 }}>
      {header}
      <ScrollView contentContainerStyle={styles.content}>
        <Card style={styles.dateRow}>
          <Icon name="calendar-month" size={22} />
          <Text style={styles.dateText}>{longDate(schedule?.date ?? toLocalDateString())}</Text>
        </Card>

        {!schedule ? (
          <>
            <StatusBanner ok={false} text="No hay programación para hoy" />
            <MessageView icon="calendar-remove-outline" text="Revisa tus próximas programaciones en el menú principal." />
          </>
        ) : (
          <>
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
              <InfoRow
                icon="account-group"
                label="Ayudantes"
                value={
                  <View>
                    {schedule.helpers.length ? (
                      schedule.helpers.map((h) => (
                        <Text key={h.id} style={styles.value}>
                          {h.name}
                        </Text>
                      ))
                    ) : (
                      <Text style={styles.value}>Sin ayudantes asignados</Text>
                    )}
                  </View>
                }
              />
              <InfoRow icon="clock-outline" label="Turno" value={shiftLabel(schedule.shift)} last />
            </Card>

            <SectionTitle>Estado de asistencia del personal</SectionTitle>
            <Card style={{ paddingVertical: spacing.xs }}>
              {today.attendance.length ? (
                today.attendance.map((a, i) => <AttendanceRow key={`${a.employee_id}-${i}`} entry={a} last={i === today.attendance.length - 1} />)
              ) : (
                <Text style={[styles.value, { paddingVertical: spacing.md }]}>No hay tripulación registrada.</Text>
              )}
            </Card>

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
        )}
      </ScrollView>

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

function AttendanceRow({ entry, last }: { entry: AttendanceEntry; last: boolean }) {
  const status =
    entry.status === 'present'
      ? { text: 'Presente', tone: 'success' as const, icon: 'check-circle' as const }
      : entry.status === 'absent'
        ? { text: 'Ausente', tone: 'danger' as const, icon: 'close-circle' as const }
        : { text: 'Pendiente', tone: 'warning' as const, icon: 'clock-outline' as const };
  return (
    <View style={[styles.attRow, !last && styles.attDivider]}>
      <Icon name={entry.is_me ? 'card-account-details' : 'account'} size={20} color={colors.primary} />
      <Text style={[styles.attName, entry.is_me && { fontFamily: fonts.semibold }]}>{entry.name}</Text>
      <Badge text={status.text} tone={status.tone} icon={status.icon} />
    </View>
  );
}

const styles = StyleSheet.create({
  content: { padding: spacing.lg, paddingBottom: spacing.xl * 2 },
  dateRow: { flexDirection: 'row', alignItems: 'center', backgroundColor: colors.primarySoft, borderColor: colors.primarySoft },
  dateText: { marginLeft: spacing.md, fontSize: 15, color: colors.textStrong, fontFamily: fonts.semibold },
  banner: { flexDirection: 'row', alignItems: 'center', borderRadius: radius.md, padding: spacing.md, marginTop: spacing.md },
  bannerText: { marginLeft: spacing.sm, fontFamily: fonts.bold, fontSize: 15 },
  value: { color: colors.text, fontSize: 15, fontFamily: fonts.regular },
  attRow: { flexDirection: 'row', alignItems: 'center', paddingVertical: 12 },
  attDivider: { borderBottomWidth: 1, borderBottomColor: '#eef1f4' },
  attName: { flex: 1, marginLeft: spacing.sm, color: colors.text, fontSize: 15, fontFamily: fonts.regular },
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
