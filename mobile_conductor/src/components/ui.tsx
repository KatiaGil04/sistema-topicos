/**
 * Componentes visuales reutilizables con la identidad del panel web
 * (azul marino #002448, acento amarillo #f4c20d, Inter, tarjetas con borde suave).
 */
import { MaterialCommunityIcons } from '@expo/vector-icons';
import type { ComponentProps, ReactNode } from 'react';
import {
  ActivityIndicator,
  Modal,
  Pressable,
  StyleSheet,
  Text,
  View,
  type StyleProp,
  type ViewStyle,
} from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { colors, fonts, radius, spacing } from '../theme';

export type IconName = ComponentProps<typeof MaterialCommunityIcons>['name'];

export function Icon(props: { name: IconName; size?: number; color?: string }) {
  return <MaterialCommunityIcons name={props.name} size={props.size ?? 22} color={props.color ?? colors.primary} />;
}

/** Barra superior azul marino con el subrayado amarillo del panel web. */
export function AppHeader(props: {
  title: string;
  subtitle?: string;
  left?: { icon: IconName; onPress: () => void; label: string };
  right?: ReactNode;
}) {
  const insets = useSafeAreaInsets();
  return (
    <View style={[styles.header, { paddingTop: insets.top + spacing.sm }]}>
      <View style={styles.headerRow}>
        <View style={styles.headerSide}>
          {props.left && (
            <Pressable onPress={props.left.onPress} hitSlop={12} accessibilityLabel={props.left.label}>
              <Icon name={props.left.icon} color={colors.white} size={26} />
            </Pressable>
          )}
        </View>
        <View style={styles.headerCenter}>
          <Text style={styles.headerTitle} numberOfLines={1}>
            {props.title}
          </Text>
          {props.subtitle ? (
            <Text style={styles.headerSubtitle} numberOfLines={1}>
              {props.subtitle}
            </Text>
          ) : null}
        </View>
        <View style={[styles.headerSide, { alignItems: 'flex-end' }]}>{props.right}</View>
      </View>
    </View>
  );
}

export function Card(props: { children: ReactNode; style?: StyleProp<ViewStyle>; onPress?: () => void }) {
  if (props.onPress) {
    return (
      <Pressable
        onPress={props.onPress}
        style={({ pressed }) => [styles.card, props.style, pressed && { backgroundColor: colors.primarySoft }]}
      >
        {props.children}
      </Pressable>
    );
  }
  return <View style={[styles.card, props.style]}>{props.children}</View>;
}

/** Fila con ícono + etiqueta pequeña + valor (Zona, Vehículo, Ayudantes, Turno…). */
export function InfoRow(props: { icon: IconName; label: string; value: ReactNode; bold?: boolean; last?: boolean }) {
  return (
    <View style={[styles.infoRow, !props.last && styles.infoRowDivider]}>
      <View style={styles.infoIcon}>
        <Icon name={props.icon} size={20} color={colors.primary} />
      </View>
      <View style={{ flex: 1 }}>
        <Text style={styles.infoLabel}>{props.label}</Text>
        {typeof props.value === 'string' ? (
          <Text style={[styles.infoValue, props.bold && { fontFamily: fonts.bold, color: colors.textStrong }]}>{props.value}</Text>
        ) : (
          props.value
        )}
      </View>
    </View>
  );
}

export function Button(props: {
  title: string;
  onPress: () => void;
  icon?: IconName;
  disabled?: boolean;
  loading?: boolean;
  variant?: 'primary' | 'outline' | 'danger' | 'success';
  uppercase?: boolean;
  style?: StyleProp<ViewStyle>;
}) {
  const variant = props.variant ?? 'primary';
  const disabled = props.disabled || props.loading;
  const bg = {
    primary: colors.primary,
    outline: colors.surface,
    danger: colors.dangerStrong,
    success: colors.brandGreen,
  }[variant];
  const fg = variant === 'outline' ? colors.primary : colors.white;
  return (
    <Pressable
      onPress={props.onPress}
      disabled={disabled}
      style={({ pressed }) => [
        styles.button,
        { backgroundColor: disabled && variant !== 'outline' ? colors.disabled : bg },
        variant === 'outline' && { borderWidth: 1.5, borderColor: disabled ? colors.disabled : colors.primary },
        pressed && !disabled && { backgroundColor: variant === 'outline' ? colors.primarySoft : colors.primaryHover },
        props.style,
      ]}
      accessibilityRole="button"
      accessibilityState={{ disabled: !!disabled }}
    >
      {props.loading ? (
        <ActivityIndicator color={fg} />
      ) : (
        <View style={styles.buttonInner}>
          {props.icon && <Icon name={props.icon} size={20} color={disabled && variant === 'outline' ? colors.disabled : fg} />}
          <Text
            style={[
              styles.buttonText,
              { color: disabled && variant === 'outline' ? colors.disabled : fg },
              props.uppercase && { textTransform: 'uppercase', letterSpacing: 0.4 },
            ]}
          >
            {props.title}
          </Text>
        </View>
      )}
    </Pressable>
  );
}

export type Tone = 'success' | 'warning' | 'danger' | 'info' | 'neutral';

const TONES: Record<Tone, [string, string]> = {
  success: [colors.successBg, colors.successText],
  warning: [colors.warningBg, colors.warningText],
  danger: [colors.dangerBg, colors.dangerText],
  info: [colors.infoBg, colors.infoText],
  neutral: ['#eef1f4', colors.muted],
};

/** Píldora de estado, igual que "Activo / Inactivo" en las tablas del panel web. */
export function Badge(props: { text: string; tone?: Tone; dot?: boolean; icon?: IconName }) {
  const [bg, fg] = TONES[props.tone ?? 'success'];
  return (
    <View style={[styles.badge, { backgroundColor: bg }]}>
      {props.dot && <View style={[styles.dot, { backgroundColor: fg }]} />}
      {props.icon && (
        <View style={{ marginRight: 4 }}>
          <Icon name={props.icon} size={14} color={fg} />
        </View>
      )}
      <Text style={[styles.badgeText, { color: fg }]}>{props.text}</Text>
    </View>
  );
}

export function RouteStatusBadge({ status }: { status: 'scheduled' | 'in_progress' | 'completed' | 'cancelled' }) {
  if (status === 'completed') return <Badge text="Completado" tone="success" icon="check-circle" />;
  if (status === 'in_progress') return <Badge text="En ruta" tone="info" dot />;
  if (status === 'scheduled') return <Badge text="Programado" tone="neutral" />;
  return <Badge text="Cancelado" tone="danger" icon="close-circle" />;
}

/** Título de sección con el subrayado amarillo de los encabezados del panel (crud-header__title). */
export function SectionTitle({ children, style }: { children: ReactNode; style?: StyleProp<ViewStyle> }) {
  return (
    <View style={[styles.sectionTitleWrap, style]}>
      <Text style={styles.sectionTitle}>{children}</Text>
      <View style={styles.sectionAccent} />
    </View>
  );
}

/** Ventana de confirmación/aviso (pantallas 4 y 7 del Avance 08). */
export function DialogModal(props: {
  visible: boolean;
  icon?: IconName;
  iconColor?: string;
  title: string;
  message?: string;
  confirmText?: string;
  cancelText?: string;
  loading?: boolean;
  onConfirm: () => void;
  onCancel?: () => void;
}) {
  const color = props.iconColor ?? colors.brandGreen;
  return (
    <Modal transparent visible={props.visible} animationType="fade" onRequestClose={props.onCancel ?? props.onConfirm}>
      <View style={styles.backdrop}>
        <View style={styles.dialog}>
          <View style={[styles.dialogIcon, { backgroundColor: color + '1f' }]}>
            <Icon name={props.icon ?? 'check-circle'} size={48} color={color} />
          </View>
          <Text style={styles.dialogTitle}>{props.title}</Text>
          {props.message ? <Text style={styles.dialogMessage}>{props.message}</Text> : null}
          <Button
            title={props.confirmText ?? 'Aceptar'}
            onPress={props.onConfirm}
            loading={props.loading}
            style={{ alignSelf: 'stretch', marginTop: spacing.lg }}
          />
          {props.onCancel && (
            <Button
              title={props.cancelText ?? 'Cancelar'}
              onPress={props.onCancel}
              variant="outline"
              disabled={props.loading}
              style={{ alignSelf: 'stretch', marginTop: spacing.sm }}
            />
          )}
        </View>
      </View>
    </Modal>
  );
}

export function LoadingView({ text }: { text?: string }) {
  return (
    <View style={styles.center}>
      <ActivityIndicator size="large" color={colors.primary} />
      {text ? <Text style={styles.centerText}>{text}</Text> : null}
    </View>
  );
}

export function MessageView(props: { icon: IconName; text: string; actionText?: string; onAction?: () => void }) {
  return (
    <View style={styles.center}>
      <View style={styles.messageIcon}>
        <Icon name={props.icon} size={36} color={colors.muted} />
      </View>
      <Text style={styles.centerText}>{props.text}</Text>
      {props.onAction && (
        <Button
          title={props.actionText ?? 'Reintentar'}
          onPress={props.onAction}
          variant="outline"
          style={{ marginTop: spacing.md, minWidth: 180 }}
        />
      )}
    </View>
  );
}

export const textStyles = StyleSheet.create({
  body: { fontFamily: fonts.regular, fontSize: 14, color: colors.text },
  small: { fontFamily: fonts.regular, fontSize: 12, color: colors.muted },
  strong: { fontFamily: fonts.bold, fontSize: 15, color: colors.textStrong },
});

const styles = StyleSheet.create({
  header: {
    backgroundColor: colors.primary,
    paddingHorizontal: spacing.lg,
    paddingBottom: spacing.md,
    borderBottomWidth: 3,
    borderBottomColor: colors.accent,
  },
  headerRow: { flexDirection: 'row', alignItems: 'center' },
  headerSide: { width: 40 },
  headerCenter: { flex: 1, alignItems: 'center' },
  headerTitle: { color: colors.white, fontSize: 17, fontFamily: fonts.bold, letterSpacing: -0.1 },
  headerSubtitle: { color: '#c9d6e3', fontSize: 12, fontFamily: fonts.medium, marginTop: 1 },
  card: {
    backgroundColor: colors.surface,
    borderRadius: radius.md,
    borderWidth: 1,
    borderColor: colors.border,
    padding: spacing.md + 2,
  },
  infoRow: { flexDirection: 'row', alignItems: 'flex-start', paddingVertical: 10 },
  infoRowDivider: { borderBottomWidth: 1, borderBottomColor: '#eef1f4' },
  infoIcon: {
    width: 34,
    height: 34,
    borderRadius: 17,
    backgroundColor: colors.primarySoft,
    alignItems: 'center',
    justifyContent: 'center',
    marginRight: spacing.md,
  },
  infoLabel: { color: colors.muted, fontSize: 12, fontFamily: fonts.medium },
  infoValue: { color: colors.text, fontSize: 15, fontFamily: fonts.regular, marginTop: 1 },
  button: {
    minHeight: 48,
    borderRadius: radius.sm,
    alignItems: 'center',
    justifyContent: 'center',
    paddingHorizontal: spacing.lg,
  },
  buttonInner: { flexDirection: 'row', alignItems: 'center', gap: 8 },
  buttonText: { fontSize: 15, fontFamily: fonts.semibold },
  badge: {
    flexDirection: 'row',
    alignItems: 'center',
    alignSelf: 'flex-start',
    borderRadius: radius.pill,
    paddingHorizontal: 10,
    paddingVertical: 4,
  },
  dot: { width: 8, height: 8, borderRadius: 4, marginRight: 6 },
  badgeText: { fontSize: 12, fontFamily: fonts.semibold },
  sectionTitleWrap: { marginTop: spacing.xl, marginBottom: spacing.md, alignSelf: 'flex-start' },
  sectionTitle: { fontSize: 17, fontFamily: fonts.extrabold, color: colors.textStrong, letterSpacing: -0.2 },
  sectionAccent: { height: 3, width: 46, borderRadius: 2, backgroundColor: colors.accent, marginTop: 5 },
  backdrop: {
    flex: 1,
    backgroundColor: 'rgba(16,35,63,0.55)',
    alignItems: 'center',
    justifyContent: 'center',
    padding: spacing.xl,
  },
  dialog: {
    backgroundColor: colors.surface,
    borderRadius: radius.lg,
    padding: spacing.xl,
    alignItems: 'center',
    alignSelf: 'stretch',
  },
  dialogIcon: { width: 76, height: 76, borderRadius: 38, alignItems: 'center', justifyContent: 'center' },
  dialogTitle: { fontSize: 19, fontFamily: fonts.extrabold, color: colors.textStrong, marginTop: spacing.md, textAlign: 'center' },
  dialogMessage: { color: colors.text, fontSize: 14, fontFamily: fonts.regular, textAlign: 'center', marginTop: spacing.sm, lineHeight: 20 },
  center: { flex: 1, alignItems: 'center', justifyContent: 'center', padding: spacing.xl },
  centerText: { color: colors.muted, fontSize: 14, fontFamily: fonts.regular, textAlign: 'center', marginTop: spacing.md, lineHeight: 20 },
  messageIcon: {
    width: 72,
    height: 72,
    borderRadius: 36,
    backgroundColor: '#eef1f4',
    alignItems: 'center',
    justifyContent: 'center',
  },
});
