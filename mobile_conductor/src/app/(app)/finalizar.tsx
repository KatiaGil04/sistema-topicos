/** Pantallas 6 y 7 — Finalizar recorrido (observación obligatoria) + confirmación. */
import { router } from 'expo-router';
import { useEffect, useState } from 'react';
import { KeyboardAvoidingView, Platform, ScrollView, StyleSheet, Text, TextInput, View } from 'react-native';
import { api } from '../../api';
import { errorMessage } from '../../api/client';
import { AppHeader, Button, Card, DialogModal, InfoRow, LoadingView, MessageView } from '../../components/ui';
import { OBSERVATION_MAX_LENGTH } from '../../config';
import type { ActiveRoute } from '../../tracking/routeStore';
import { flushPoints, tracker } from '../../tracking/tracker';
import { colors, fonts, radius, spacing } from '../../theme';
import { dateTime, shiftLabel } from '../../utils/format';

type Step = 'form' | 'confirm' | 'done';

export default function FinalizarScreen() {
  const [active, setActive] = useState<ActiveRoute | null | undefined>(undefined);
  const [observation, setObservation] = useState('');
  const [fieldError, setFieldError] = useState<string | null>(null);
  const [submitError, setSubmitError] = useState<string | null>(null);
  const [step, setStep] = useState<Step>('form');
  const [saving, setSaving] = useState(false);
  const [finishedId, setFinishedId] = useState<number | null>(null);

  useEffect(() => {
    tracker.getActive().then(setActive);
  }, []);

  const back = () => (router.canGoBack() ? router.back() : router.replace('/recorrido'));
  const header = <AppHeader title="Finalizar recorrido" left={{ icon: 'arrow-left', onPress: back, label: 'Volver' }} />;

  if (active === undefined) return <View style={{ flex: 1 }}>{header}<LoadingView /></View>;
  if (active === null && step !== 'done') {
    return (
      <View style={{ flex: 1 }}>
        {header}
        <MessageView icon="map-marker-off" text="No hay un recorrido en curso." actionText="Ir a mis programaciones" onAction={() => router.replace('/programaciones')} />
      </View>
    );
  }

  const askConfirm = () => {
    if (!observation.trim()) {
      setFieldError('Ingrese una observación del recorrido.');
      return;
    }
    setFieldError(null);
    setSubmitError(null);
    setStep('confirm');
  };

  const finish = async () => {
    if (!active) return;
    setSaving(true);
    setSubmitError(null);
    try {
      // 1) Detener el GPS y enviar los puntos que falten.
      let allSent = await tracker.stop();
      if (!allSent) allSent = await flushPoints();
      if (!allSent) {
        throw new Error(
          'No se pudieron enviar las últimas ubicaciones por falta de conexión. Conéctate a internet y vuelve a intentarlo.',
        );
      }
      // 2) Cerrar el recorrido en el servidor (registra la hora de fin).
      const route = await api.finishRoute(active.route.id, observation.trim(), new Date().toISOString());
      await tracker.clear();
      setFinishedId(route.id);
      setStep('done');
    } catch (e) {
      setStep('form');
      setSubmitError(errorMessage(e));
    } finally {
      setSaving(false);
    }
  };

  const route = active?.route;

  return (
    <View style={{ flex: 1 }}>
      {header}
      <KeyboardAvoidingView style={{ flex: 1 }} behavior={Platform.OS === 'ios' ? 'padding' : undefined}>
        <ScrollView contentContainerStyle={styles.content} keyboardShouldPersistTaps="handled">
          {route && (
            <Card style={{ paddingVertical: spacing.xs }}>
              <InfoRow icon="map-marker" label="Zona" value={route.zone.name} bold />
              <InfoRow icon="truck" label="Vehículo" value={`${route.vehicle.name}${route.vehicle.plate ? ` (${route.vehicle.plate})` : ''}`} />
              <InfoRow
                icon="account-group"
                label="Ayudantes"
                value={
                  <View>
                    {route.helpers.map((h) => (
                      <Text key={h.id} style={styles.value}>{h.name}</Text>
                    ))}
                  </View>
                }
              />
              <InfoRow icon="clock-outline" label="Turno" value={shiftLabel(route.shift)} />
              <InfoRow icon="calendar-clock" label="Fecha y hora de inicio" value={route.started_at ? dateTime(route.started_at) : '—'} last />
            </Card>
          )}

          <Text style={styles.label}>
            Observación del recorrido <Text style={{ color: colors.danger }}>*</Text>
          </Text>
          <TextInput
            style={[styles.textarea, !!fieldError && { borderColor: colors.danger }]}
            placeholder="Ingrese una observación..."
            placeholderTextColor={colors.muted}
            multiline
            maxLength={OBSERVATION_MAX_LENGTH}
            value={observation}
            onChangeText={(t) => {
              setObservation(t);
              if (fieldError) setFieldError(null);
            }}
            textAlignVertical="top"
          />
          <View style={styles.counterRow}>
            <Text style={styles.fieldError}>{fieldError ?? ''}</Text>
            <Text style={styles.counter}>
              {observation.length}/{OBSERVATION_MAX_LENGTH}
            </Text>
          </View>

          {submitError && <Text style={styles.submitError}>{submitError}</Text>}

          <Button title="Finalizar recorrido" icon="flag-checkered" uppercase onPress={askConfirm} style={{ marginTop: spacing.md }} />
        </ScrollView>
      </KeyboardAvoidingView>

      <DialogModal
        visible={step === 'confirm'}
        title="¿Finalizar recorrido?"
        message="Una vez confirmado, se registrará la hora de finalización y se detendrá el registro de coordenadas."
        confirmText="Aceptar"
        loading={saving}
        onConfirm={finish}
        onCancel={saving ? undefined : () => setStep('form')}
      />

      <DialogModal
        visible={step === 'done'}
        title="Recorrido finalizado"
        message="El recorrido se cerró correctamente."
        confirmText="Ver detalle"
        onConfirm={() =>
          finishedId !== null
            ? router.replace({ pathname: '/historial/[id]', params: { id: String(finishedId) } })
            : router.replace('/historial')
        }
      />
    </View>
  );
}

const styles = StyleSheet.create({
  content: { padding: spacing.lg, paddingBottom: spacing.xl * 2 },
  value: { color: colors.text, fontSize: 15, fontFamily: fonts.regular },
  label: { fontFamily: fonts.bold, color: colors.textStrong, marginTop: spacing.xl, marginBottom: spacing.sm, fontSize: 15 },
  textarea: {
    minHeight: 110,
    backgroundColor: colors.surface,
    borderWidth: 1,
    borderColor: colors.border,
    borderRadius: radius.sm,
    padding: spacing.md,
    fontSize: 15,
    fontFamily: fonts.regular,
    color: colors.text,
  },
  counterRow: { flexDirection: 'row', justifyContent: 'space-between', marginTop: 4 },
  counter: { color: colors.muted, fontSize: 12, fontFamily: fonts.medium },
  fieldError: { color: colors.dangerText, fontSize: 12, flex: 1, fontFamily: fonts.medium },
  submitError: { color: colors.dangerText, backgroundColor: colors.dangerBg, borderRadius: radius.sm, padding: spacing.md, fontFamily: fonts.medium, marginTop: spacing.md },
});
