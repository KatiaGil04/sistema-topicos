/** Campos de formulario de las pantallas de acceso y registro (estilo del Avance 09). */
import { useState, type ReactNode } from 'react';
import {
  ActivityIndicator,
  FlatList,
  Modal,
  Platform,
  Pressable,
  StyleSheet,
  Text,
  TextInput,
  View,
  type TextInputProps,
} from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import type { Zone } from '../api/types';
import { colors, fonts, radius, spacing } from '../theme';
import { Icon, type IconName } from './ui';

export function FormField(props: { icon: IconName; label: string; children: ReactNode; last?: boolean; error?: string }) {
  return (
    <View style={[styles.field, !props.last && styles.fieldDivider]}>
      <View style={styles.fieldIcon}>
        <Icon name={props.icon} size={22} color={colors.primary} />
      </View>
      <View style={{ flex: 1 }}>
        <Text style={styles.fieldLabel}>{props.label}</Text>
        {props.children}
        {props.error ? <Text style={styles.fieldError}>{props.error}</Text> : null}
      </View>
    </View>
  );
}

export function FormInput(props: TextInputProps) {
  return <TextInput placeholderTextColor={colors.disabled} {...props} style={[styles.input, props.style]} />;
}

export function PasswordInput(props: TextInputProps) {
  const [visible, setVisible] = useState(false);
  return (
    <View style={{ flexDirection: 'row', alignItems: 'center' }}>
      <FormInput {...props} secureTextEntry={!visible} style={{ flex: 1 }} />
      <Pressable onPress={() => setVisible((v) => !v)} hitSlop={10} accessibilityLabel={visible ? 'Ocultar contraseña' : 'Mostrar contraseña'}>
        <Icon name={visible ? 'eye-off-outline' : 'eye-outline'} size={20} color={colors.muted} />
      </Pressable>
    </View>
  );
}

/** Lista desplegable de zonas, con botón para elegirla según la ubicación del teléfono. */
export function ZoneSelect(props: {
  zones: Zone[];
  value: Zone | null;
  onChange: (zone: Zone) => void;
  onLocate?: () => Promise<void>;
  loading?: boolean;
}) {
  const [open, setOpen] = useState(false);
  const [locating, setLocating] = useState(false);
  const insets = useSafeAreaInsets();

  return (
    <>
      <Pressable onPress={() => setOpen(true)} style={styles.select} accessibilityRole="button">
        <Text style={[styles.selectText, !props.value && { color: colors.disabled }]} numberOfLines={1}>
          {props.value ? props.value.name : 'Seleccione su zona'}
        </Text>
        {props.loading ? <ActivityIndicator size="small" color={colors.primary} /> : <Icon name="chevron-down" size={22} color={colors.primary} />}
      </Pressable>

      <Modal visible={open} transparent animationType="slide" onRequestClose={() => setOpen(false)}>
        <Pressable style={styles.backdrop} onPress={() => setOpen(false)} />
        <View style={[styles.sheet, { paddingBottom: insets.bottom + spacing.md }]}>
          <View style={styles.sheetHandle} />
          <Text style={styles.sheetTitle}>Seleccione su zona</Text>
          {props.onLocate && (
            <Pressable
              style={styles.locate}
              disabled={locating}
              onPress={async () => {
                setLocating(true);
                try {
                  await props.onLocate?.();
                  setOpen(false);
                } finally {
                  setLocating(false);
                }
              }}
            >
              {locating ? <ActivityIndicator color={colors.primary} /> : <Icon name="crosshairs-gps" size={20} color={colors.primary} />}
              <Text style={styles.locateText}>Usar mi ubicación actual</Text>
            </Pressable>
          )}
          <FlatList
            data={props.zones}
            keyExtractor={(z) => String(z.id)}
            style={{ maxHeight: 360 }}
            ListEmptyComponent={<Text style={styles.empty}>No hay zonas registradas.</Text>}
            renderItem={({ item }) => {
              const selected = props.value?.id === item.id;
              return (
                <Pressable
                  style={[styles.option, selected && { backgroundColor: colors.primarySoft }]}
                  onPress={() => {
                    props.onChange(item);
                    setOpen(false);
                  }}
                >
                  <Icon name="map-marker-radius" size={20} color={colors.primary} />
                  <View style={{ flex: 1 }}>
                    <Text style={styles.optionText}>{item.name}</Text>
                    {item.sector ? <Text style={styles.optionSub}>{item.sector}</Text> : null}
                  </View>
                  {selected && <Icon name="check" size={20} color={colors.brandGreen} />}
                </Pressable>
              );
            }}
          />
        </View>
      </Modal>
    </>
  );
}

const styles = StyleSheet.create({
  field: { flexDirection: 'row', alignItems: 'center', paddingVertical: 10, paddingHorizontal: spacing.md },
  fieldDivider: { borderBottomWidth: 1, borderBottomColor: '#eef1f4' },
  fieldIcon: { width: 40, alignItems: 'center', marginRight: spacing.sm },
  fieldLabel: { fontFamily: fonts.semibold, fontSize: 14, color: colors.textStrong },
  fieldError: { fontFamily: fonts.medium, fontSize: 12, color: colors.dangerText, marginTop: 2 },
  input: {
    fontSize: 15,
    fontFamily: fonts.regular,
    color: colors.text,
    paddingVertical: Platform.OS === 'ios' ? 6 : 2,
    paddingHorizontal: 0,
  },
  select: { flexDirection: 'row', alignItems: 'center', paddingVertical: 4 },
  selectText: { flex: 1, fontSize: 15, fontFamily: fonts.regular, color: colors.text },
  backdrop: { flex: 1, backgroundColor: 'rgba(16,35,63,0.45)' },
  sheet: {
    backgroundColor: colors.surface,
    borderTopLeftRadius: 18,
    borderTopRightRadius: 18,
    paddingHorizontal: spacing.lg,
    paddingTop: spacing.sm,
  },
  sheetHandle: { width: 44, height: 4, borderRadius: 2, backgroundColor: colors.border, alignSelf: 'center', marginBottom: spacing.md },
  sheetTitle: { fontFamily: fonts.extrabold, fontSize: 17, color: colors.textStrong, marginBottom: spacing.md },
  locate: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 8,
    borderWidth: 1.5,
    borderColor: colors.primary,
    borderRadius: radius.md,
    paddingVertical: 11,
    marginBottom: spacing.md,
  },
  locateText: { fontFamily: fonts.semibold, color: colors.primary, fontSize: 14.5 },
  option: { flexDirection: 'row', alignItems: 'center', gap: 12, paddingVertical: 12, paddingHorizontal: 8, borderRadius: radius.sm },
  optionText: { fontFamily: fonts.semibold, color: colors.textStrong, fontSize: 15 },
  optionSub: { fontFamily: fonts.regular, color: colors.muted, fontSize: 12.5 },
  empty: { fontFamily: fonts.regular, color: colors.muted, textAlign: 'center', padding: spacing.lg },
});
