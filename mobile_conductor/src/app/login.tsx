/** Pantalla 1 — Login (correo y contraseña del módulo de Personal, sin registro). */
import { Redirect } from 'expo-router';
import { StatusBar } from 'expo-status-bar';
import { useState, type ReactNode } from 'react';
import {
  Image,
  KeyboardAvoidingView,
  Platform,
  Pressable,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  View,
} from 'react-native';
import { SafeAreaView, useSafeAreaInsets } from 'react-native-safe-area-context';
import { errorMessage } from '../api/client';
import { useAuth } from '../auth/AuthContext';
import { ConnectionSettings } from '../components/ConnectionSettings';
import { Button, Icon, type IconName } from '../components/ui';
import { getServerConfig } from '../serverConfig';
import { colors, fonts, radius, spacing } from '../theme';

export default function LoginScreen() {
  const { user, signIn } = useAuth();
  const insets = useSafeAreaInsets();
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [showPassword, setShowPassword] = useState(false);
  const [submitting, setSubmitting] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [config, setConfig] = useState(getServerConfig());
  const [settingsOpen, setSettingsOpen] = useState(false);

  if (user) return <Redirect href="/programaciones" />;

  const needsServer = !config.serverUrl;

  const submit = async () => {
    if (needsServer) {
      setSettingsOpen(true);
      return;
    }
    if (!email.trim() || !password) {
      setError('Ingrese su correo y contraseña.');
      return;
    }
    setError(null);
    setSubmitting(true);
    try {
      await signIn(email, password);
    } catch (e) {
      setError(errorMessage(e));
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <SafeAreaView style={styles.screen}>
      <StatusBar style="dark" />
      <Image source={require('../../assets/mascot.png')} style={styles.mascot} resizeMode="contain" />

      <Pressable style={[styles.gear, { top: insets.top + 8 }]} onPress={() => setSettingsOpen(true)} hitSlop={10} accessibilityLabel="Conexión">
        <Icon name="cog-outline" size={24} color={colors.primary} />
      </Pressable>

      <KeyboardAvoidingView style={{ flex: 1 }} behavior={Platform.OS === 'ios' ? 'padding' : undefined}>
        <ScrollView contentContainerStyle={styles.content} keyboardShouldPersistTaps="handled">
          <Image source={require('../../assets/logo.png')} style={styles.logo} resizeMode="contain" />
          <Text style={styles.title}>App del Conductor</Text>
          <View style={styles.titleAccent} />
          <Text style={styles.subtitle}>Sistema de gestión del recojo de residuos sólidos</Text>

          <View style={styles.card}>
            <Field icon="email-outline" label="Correo">
              <TextInput
                style={styles.input}
                placeholder="Ingrese su correo"
                placeholderTextColor={colors.disabled}
                autoCapitalize="none"
                autoCorrect={false}
                keyboardType="email-address"
                textContentType="username"
                autoComplete="email"
                value={email}
                onChangeText={setEmail}
                returnKeyType="next"
              />
            </Field>

            <Field icon="lock-outline" label="Contraseña">
              <View style={styles.passwordWrap}>
                <TextInput
                  style={[styles.input, styles.passwordInput]}
                  placeholder="Ingrese su contraseña"
                  placeholderTextColor={colors.disabled}
                  secureTextEntry={!showPassword}
                  textContentType="password"
                  autoComplete="password"
                  value={password}
                  onChangeText={setPassword}
                  onSubmitEditing={submit}
                  returnKeyType="go"
                />
                <Pressable
                  onPress={() => setShowPassword((v) => !v)}
                  hitSlop={10}
                  accessibilityLabel={showPassword ? 'Ocultar contraseña' : 'Mostrar contraseña'}
                  style={{ paddingHorizontal: spacing.md }}
                >
                  <Icon name={showPassword ? 'eye-off-outline' : 'eye-outline'} size={20} color={colors.muted} />
                </Pressable>
              </View>
            </Field>

            {error && (
              <View style={styles.error}>
                <Icon name="alert-circle" size={18} color={colors.dangerText} />
                <Text style={styles.errorText}>{error}</Text>
              </View>
            )}

            <Button title="Ingresar" onPress={submit} loading={submitting} style={{ marginTop: spacing.sm }} />
            <Text style={styles.loginHelp}>
              Usa el correo y contraseña de Gestión de personal (función Conductor) o tu usuario del panel web si tiene el mismo DNI.
            </Text>
          </View>

          <Pressable onPress={() => setSettingsOpen(true)} style={styles.connection}>
            <View style={[styles.connectionDot, { backgroundColor: needsServer ? colors.dangerStrong : colors.brandGreen }]} />
            <Text style={styles.connectionText} numberOfLines={1}>
              {needsServer ? 'Configura el servidor para ingresar  ›' : `Servidor: ${config.serverUrl}  ›`}
            </Text>
          </Pressable>
        </ScrollView>
      </KeyboardAvoidingView>

      <ConnectionSettings
        visible={settingsOpen}
        config={config}
        onClose={() => setSettingsOpen(false)}
        onSaved={(next) => {
          setConfig(next);
          setSettingsOpen(false);
          setError(null);
        }}
      />
    </SafeAreaView>
  );
}

function Field(props: { icon: IconName; label: string; children: ReactNode }) {
  return (
    <View style={styles.field}>
      <View style={styles.labelRow}>
        <Icon name={props.icon} size={18} color={colors.primary} />
        <Text style={styles.label}>{props.label}</Text>
      </View>
      {props.children}
    </View>
  );
}

const styles = StyleSheet.create({
  screen: { flex: 1, backgroundColor: colors.background },
  mascot: { position: 'absolute', right: -40, bottom: -10, width: 300, height: 300, opacity: 0.09 },
  gear: { position: 'absolute', right: 18, zIndex: 2, padding: 6 },
  content: { flexGrow: 1, justifyContent: 'center', padding: spacing.xl },
  logo: { width: 230, height: 110, alignSelf: 'center' },
  title: { fontFamily: fonts.extrabold, fontSize: 24, color: colors.textStrong, textAlign: 'center', marginTop: spacing.md, letterSpacing: -0.3 },
  titleAccent: { height: 3, width: 52, borderRadius: 2, backgroundColor: colors.accent, alignSelf: 'center', marginTop: 6 },
  subtitle: { fontFamily: fonts.regular, color: colors.muted, textAlign: 'center', marginTop: spacing.sm, marginBottom: spacing.xl },
  card: {
    backgroundColor: colors.surface,
    borderRadius: radius.lg,
    borderWidth: 1,
    borderColor: colors.border,
    padding: spacing.lg + 2,
    shadowColor: '#10233f',
    shadowOpacity: 0.08,
    shadowRadius: 18,
    shadowOffset: { width: 0, height: 8 },
    elevation: 3,
  },
  field: { marginBottom: spacing.md },
  labelRow: { flexDirection: 'row', alignItems: 'center', gap: 6, marginBottom: 6 },
  label: { fontFamily: fonts.semibold, color: colors.textStrong, fontSize: 13.5 },
  input: {
    borderWidth: 1,
    borderColor: colors.border,
    borderRadius: radius.sm,
    paddingHorizontal: spacing.md,
    paddingVertical: Platform.OS === 'ios' ? 12 : 9,
    fontSize: 15,
    fontFamily: fonts.regular,
    color: colors.text,
    backgroundColor: colors.surface,
  },
  passwordWrap: { flexDirection: 'row', alignItems: 'center', borderWidth: 1, borderColor: colors.border, borderRadius: radius.sm },
  passwordInput: { flex: 1, borderWidth: 0 },
  error: {
    flexDirection: 'row',
    gap: 8,
    backgroundColor: colors.dangerBg,
    borderRadius: radius.sm,
    padding: spacing.md,
    marginBottom: spacing.sm,
  },
  loginHelp: { fontFamily: fonts.regular, fontSize: 12, color: colors.muted, textAlign: 'center', marginTop: spacing.md, lineHeight: 17 },
  errorText: { flex: 1, fontFamily: fonts.medium, color: colors.dangerText, fontSize: 13 },
  connection: { flexDirection: 'row', alignItems: 'center', alignSelf: 'center', marginTop: spacing.lg, paddingVertical: 6, paddingHorizontal: 12, borderRadius: radius.pill, backgroundColor: colors.surface, borderWidth: 1, borderColor: colors.border, maxWidth: '100%' },
  connectionDot: { width: 8, height: 8, borderRadius: 4, marginRight: 8 },
  connectionText: { fontFamily: fonts.medium, fontSize: 12.5, color: colors.text, flexShrink: 1 },
});
