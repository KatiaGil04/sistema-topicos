/** Pantalla 6 — Calificar el servicio: 1 a 5 estrellas y comentario opcional. */
import { router, useLocalSearchParams } from 'expo-router';
import { useEffect, useState } from 'react';
import { Alert, KeyboardAvoidingView, Platform, ScrollView, StyleSheet, Text, TextInput, View } from 'react-native';
import { api } from '../../api';
import { errorMessage } from '../../api/client';
import { DetailRow } from '../../components/DetailRow';
import { AppHeader, Button, DialogModal, Icon, LoadingView, MessageView, Stars } from '../../components/ui';
import { COMMENT_MAX_LENGTH } from '../../config';
import { colors, fonts, radius, spacing } from '../../theme';
import { dmy, shiftLabel } from '../../utils/format';
import { useFocusData } from '../../utils/useAsync';

const LABELS = ['', 'Muy malo', 'Malo', 'Regular', 'Bueno', '¡Excelente!'];

export default function CalificarScreen() {
  const { id } = useLocalSearchParams<{ id: string }>();
  const { data: s, error, loading, reload } = useFocusData(() => api.schedule(Number(id)), [id]);
  const [rating, setRating] = useState(0);
  const [comment, setComment] = useState('');
  const [sending, setSending] = useState(false);
  const [done, setDone] = useState(false);

  useEffect(() => {
    if (s?.rating.mine) {
      setRating(s.rating.mine.rating);
      setComment(s.rating.mine.comment ?? '');
    }
  }, [s?.id]); // eslint-disable-line react-hooks/exhaustive-deps

  const back = () => (router.canGoBack() ? router.back() : router.replace('/historial'));
  const header = <AppHeader title="Calificar Servicio" left={{ icon: 'chevron-left', onPress: back, label: 'Volver' }} />;

  if (loading && !s) return <View style={{ flex: 1 }}>{header}<LoadingView /></View>;
  if (!s) return <View style={{ flex: 1 }}>{header}<MessageView icon="wifi-off" text={error ?? 'Sin datos.'} onAction={reload} /></View>;
  if (!s.can_rate) {
    return (
      <View style={{ flex: 1 }}>
        {header}
        <MessageView
          icon="star-off-outline"
          text={s.status !== 'completed' ? 'Podrás calificar cuando el recorrido haya finalizado.' : 'Solo puedes calificar los recorridos de tu zona.'}
          actionText="Volver"
          onAction={back}
        />
      </View>
    );
  }

  const send = async () => {
    if (!rating) return Alert.alert('Calificación', 'Toca las estrellas para calificar de 1 a 5.');
    setSending(true);
    try {
      await api.rate(s.id, rating, comment);
      setDone(true);
    } catch (e) {
      Alert.alert('No se pudo enviar', errorMessage(e));
    } finally {
      setSending(false);
    }
  };

  const vehicle = `${s.vehicle.name}${s.vehicle.plate ? ` (${s.vehicle.plate})` : ''}`;

  return (
    <View style={{ flex: 1 }}>
      {header}
      <KeyboardAvoidingView style={{ flex: 1 }} behavior={Platform.OS === 'ios' ? 'padding' : undefined}>
        <ScrollView contentContainerStyle={styles.content} keyboardShouldPersistTaps="handled">
          <View style={styles.check}>
            <Icon name="check" size={46} color={colors.white} />
          </View>
          <Text style={styles.title}>¡Recorrido finalizado!</Text>
          <Text style={styles.subtitle}>Gracias por tu colaboración</Text>

          <View style={styles.summary}>
            <DetailRow icon="calendar-month" label="Fecha" value={dmy(s.date)} />
            <DetailRow icon="clock-outline" label="Turno" value={shiftLabel(s.shift)} />
            <DetailRow icon="truck" label="Vehículo" value={vehicle} />
          </View>

          <Text style={styles.question}>¿Cómo calificas el servicio de hoy?</Text>
          <View style={{ alignItems: 'center', marginTop: spacing.md }}>
            <Stars value={rating} size={46} onChange={setRating} />
            <Text style={styles.ratingLabel}>{LABELS[rating] || ' '}</Text>
          </View>

          <TextInput
            style={styles.comment}
            placeholder="Escribe tu comentario (opcional)..."
            placeholderTextColor={colors.disabled}
            multiline
            maxLength={COMMENT_MAX_LENGTH}
            value={comment}
            onChangeText={setComment}
          />
          <Text style={styles.counter}>
            {comment.length}/{COMMENT_MAX_LENGTH}
          </Text>

          <Button title={s.rating.mine ? 'Actualizar Valoración' : 'Enviar Valoración'} onPress={send} loading={sending} disabled={!rating} />
        </ScrollView>
      </KeyboardAvoidingView>

      <DialogModal
        visible={done}
        icon="heart"
        title="¡Gracias por tu valoración!"
        message="Tu opinión nos ayuda a mejorar el servicio de recojo en tu zona."
        onConfirm={() => {
          setDone(false);
          router.replace({ pathname: '/recorrido/[id]', params: { id: s.id } });
        }}
      />
    </View>
  );
}

const styles = StyleSheet.create({
  content: { padding: spacing.lg, paddingBottom: spacing.xl * 2 },
  check: {
    width: 76,
    height: 76,
    borderRadius: 38,
    backgroundColor: colors.brandGreen,
    alignSelf: 'center',
    alignItems: 'center',
    justifyContent: 'center',
    marginTop: spacing.sm,
  },
  title: { fontFamily: fonts.extrabold, fontSize: 22, color: colors.textStrong, textAlign: 'center', marginTop: spacing.md },
  subtitle: { fontFamily: fonts.semibold, fontSize: 15, color: colors.primaryHover, textAlign: 'center', marginTop: 4 },
  summary: { backgroundColor: colors.primarySoft, borderRadius: radius.md, padding: spacing.md, marginTop: spacing.lg },
  question: { fontFamily: fonts.bold, fontSize: 15.5, color: colors.textStrong, textAlign: 'center', marginTop: spacing.xl },
  ratingLabel: { fontFamily: fonts.semibold, color: colors.muted, fontSize: 13.5, marginTop: 6 },
  comment: {
    borderWidth: 1,
    borderColor: colors.border,
    borderRadius: radius.md,
    backgroundColor: colors.surface,
    minHeight: 84,
    padding: spacing.md,
    textAlignVertical: 'top',
    fontFamily: fonts.regular,
    fontSize: 14.5,
    color: colors.text,
    marginTop: spacing.lg,
  },
  counter: { alignSelf: 'flex-end', fontFamily: fonts.regular, fontSize: 11.5, color: colors.muted, marginTop: 4, marginBottom: spacing.md },
});
