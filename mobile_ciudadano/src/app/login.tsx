/** Pantalla 1 — Acceso al sistema: correo y contraseña (con enlace a Registro). */
import { Link, Redirect } from 'expo-router';
import { useState } from 'react';
import { Pressable, StyleSheet, Text, View } from 'react-native';
import { errorMessage } from '../api/client';
import { useAuth } from '../auth/AuthContext';
import { AuthShell } from '../components/AuthShell';
import { ConnectionSettings } from '../components/ConnectionSettings';
import { FormField, FormInput, PasswordInput } from '../components/form';
import { AppHeader, Button, Card, Icon } from '../components/ui';
import { getServerConfig } from '../serverConfig';
import { colors, fonts, radius, spacing } from '../theme';

export default function LoginScreen() {
  const { user, signIn } = useAuth();
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [submitting, setSubmitting] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [config, setConfig] = useState(getServerConfig());
  const [settingsOpen, setSettingsOpen] = useState(false);

  if (user) return <Redirect href="/" />;
  const needsServer = !config.serverUrl;

  const submit = async () => {
    if (needsServer) return setSettingsOpen(true);
    if (!email.trim() || !password) return setError('Ingrese su correo y contraseña.');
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

  const gear = (
    <Pressable onPress={() => setSettingsOpen(true)} hitSlop={10} accessibilityLabel="Conexión">
      <Icon name="cog-outline" size={24} color={colors.white} />
    </Pressable>
  );

  return (
    <AuthShell header={<AppHeader title="Acceso al sistema" right={gear} />}>
      <Card style={styles.card}>
        <FormField icon="email" label="Correo Electrónico">
          <FormInput
            placeholder="Ingrese su correo"
            autoCapitalize="none"
            autoCorrect={false}
            keyboardType="email-address"
            autoComplete="email"
            value={email}
            onChangeText={setEmail}
          />
        </FormField>
        <FormField icon="lock" label="Contraseña" last>
          <PasswordInput placeholder="Ingrese su contraseña" autoComplete="password" value={password} onChangeText={setPassword} onSubmitEditing={submit} returnKeyType="go" />
        </FormField>
      </Card>

      {error && (
        <View style={styles.error}>
          <Icon name="alert-circle" size={18} color={colors.dangerText} />
          <Text style={styles.errorText}>{error}</Text>
        </View>
      )}

      <Button title="Ingresar" onPress={submit} loading={submitting} style={{ marginTop: spacing.lg }} />

      <View style={styles.registerRow}>
        <Text style={styles.registerText}>¿No tienes cuenta?</Text>
        <Link href="/registro" style={styles.registerLink}>
          Regístrate
        </Link>
      </View>

      <Pressable onPress={() => setSettingsOpen(true)} style={styles.connection}>
        <View style={[styles.dot, { backgroundColor: needsServer ? colors.dangerStrong : colors.brandGreen }]} />
        <Text style={styles.connectionText} numberOfLines={1}>
          {needsServer ? 'Configura el servidor para ingresar  ›' : `Servidor: ${config.serverUrl}  ›`}
        </Text>
      </Pressable>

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
    </AuthShell>
  );
}

const styles = StyleSheet.create({
  card: { padding: 0 },
  error: { flexDirection: 'row', gap: 8, backgroundColor: colors.dangerBg, borderRadius: radius.sm, padding: spacing.md, marginTop: spacing.md },
  errorText: { flex: 1, fontFamily: fonts.medium, color: colors.dangerText, fontSize: 13 },
  registerRow: { flexDirection: 'row', justifyContent: 'center', gap: 6, marginTop: spacing.lg },
  registerText: { fontFamily: fonts.regular, color: colors.text, fontSize: 14 },
  registerLink: { fontFamily: fonts.bold, color: colors.primary, fontSize: 14, textDecorationLine: 'underline' },
  connection: { flexDirection: 'row', alignItems: 'center', alignSelf: 'center', marginTop: spacing.lg, paddingVertical: 6, paddingHorizontal: 12, borderRadius: radius.pill, backgroundColor: colors.surface, borderWidth: 1, borderColor: colors.border, maxWidth: '100%' },
  dot: { width: 8, height: 8, borderRadius: 4, marginRight: 8 },
  connectionText: { fontFamily: fonts.medium, fontSize: 12.5, color: colors.text, flexShrink: 1 },
});
