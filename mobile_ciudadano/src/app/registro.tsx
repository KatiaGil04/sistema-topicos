/** Pantalla 1 — Registro de Ciudadano: DNI, nombres, apellidos, correo, contraseña y zona. */
import { Redirect, router } from 'expo-router';
import { useEffect, useState } from 'react';
import { Alert, StyleSheet, Text, View } from 'react-native';
import { api } from '../api';
import { ApiError, errorMessage } from '../api/client';
import type { Zone } from '../api/types';
import { useAuth } from '../auth/AuthContext';
import { AuthShell } from '../components/AuthShell';
import { FormField, FormInput, PasswordInput, ZoneSelect } from '../components/form';
import { AppHeader, Button, Card, Icon } from '../components/ui';
import { colors, fonts, radius, spacing } from '../theme';
import { getCurrentLocation } from '../utils/location';

type Errors = Partial<Record<'dni' | 'first_name' | 'last_name' | 'email' | 'password' | 'zone_id', string>>;

export default function RegistroScreen() {
  const { user, register } = useAuth();
  const [dni, setDni] = useState('');
  const [firstName, setFirstName] = useState('');
  const [lastName, setLastName] = useState('');
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [zone, setZone] = useState<Zone | null>(null);
  const [zones, setZones] = useState<Zone[]>([]);
  const [zonesLoading, setZonesLoading] = useState(true);
  const [errors, setErrors] = useState<Errors>({});
  const [error, setError] = useState<string | null>(null);
  const [submitting, setSubmitting] = useState(false);

  useEffect(() => {
    api
      .zones()
      .then(setZones)
      .catch((e) => setError(errorMessage(e)))
      .finally(() => setZonesLoading(false));
  }, []);

  if (user) return <Redirect href="/" />;

  const back = () => (router.canGoBack() ? router.back() : router.replace('/login'));

  const locate = async () => {
    try {
      const here = await getCurrentLocation();
      const { zone: found } = await api.locateZone(here.latitude, here.longitude);
      if (found) setZone(found);
      else Alert.alert('Sin zona', 'Tu ubicación no está dentro de ninguna zona de recojo. Elige la más cercana de la lista.');
    } catch (e) {
      Alert.alert('Ubicación', errorMessage(e));
    }
  };

  const validate = (): Errors => {
    const e: Errors = {};
    if (!/^\d{8}$/.test(dni)) e.dni = 'El DNI debe tener 8 dígitos.';
    if (!firstName.trim()) e.first_name = 'Ingrese sus nombres.';
    if (!lastName.trim()) e.last_name = 'Ingrese sus apellidos.';
    if (!/^\S+@\S+\.\S+$/.test(email.trim())) e.email = 'Ingrese un correo válido.';
    if (password.length < 8) e.password = 'Mínimo 8 caracteres.';
    if (!zone) e.zone_id = 'Seleccione su zona.';
    return e;
  };

  const submit = async () => {
    const e = validate();
    setErrors(e);
    setError(null);
    if (Object.keys(e).length) return;
    setSubmitting(true);
    try {
      await register({ dni, first_name: firstName, last_name: lastName, email, password, zone_id: zone?.id ?? null });
      // AuthContext guarda la sesión; index.tsx lleva a "Mis programaciones".
    } catch (err) {
      if (err instanceof ApiError && err.errors) {
        setErrors(Object.fromEntries(Object.entries(err.errors).map(([k, v]) => [k, v[0]])) as Errors);
      }
      setError(errorMessage(err));
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <AuthShell header={<AppHeader title="Registro de Ciudadano" left={{ icon: 'chevron-left', onPress: back, label: 'Volver' }} />}>
      <Card style={{ padding: 0 }}>
        <FormField icon="card-account-details" label="DNI" error={errors.dni}>
          <FormInput placeholder="Ingrese su DNI" keyboardType="number-pad" maxLength={8} value={dni} onChangeText={(t) => setDni(t.replace(/\D/g, ''))} />
        </FormField>
        <FormField icon="account" label="Nombres" error={errors.first_name}>
          <FormInput placeholder="Ingrese sus nombres" autoCapitalize="words" value={firstName} onChangeText={setFirstName} />
        </FormField>
        <FormField icon="account" label="Apellidos" error={errors.last_name}>
          <FormInput placeholder="Ingrese sus apellidos" autoCapitalize="words" value={lastName} onChangeText={setLastName} />
        </FormField>
        <FormField icon="email-outline" label="Correo Electrónico" error={errors.email}>
          <FormInput placeholder="Ingrese su correo" autoCapitalize="none" autoCorrect={false} keyboardType="email-address" value={email} onChangeText={setEmail} />
        </FormField>
        <FormField icon="lock" label="Contraseña" error={errors.password}>
          <PasswordInput placeholder="Ingrese su contraseña" value={password} onChangeText={setPassword} />
        </FormField>
        <FormField icon="map-marker" label="Zona" error={errors.zone_id} last>
          <ZoneSelect zones={zones} value={zone} onChange={setZone} onLocate={locate} loading={zonesLoading} />
        </FormField>
      </Card>

      {error && (
        <View style={styles.error}>
          <Icon name="alert-circle" size={18} color={colors.dangerText} />
          <Text style={styles.errorText}>{error}</Text>
        </View>
      )}

      <Button title="Registrarse" onPress={submit} loading={submitting} style={{ marginTop: spacing.lg }} />
    </AuthShell>
  );
}

const styles = StyleSheet.create({
  error: { flexDirection: 'row', gap: 8, backgroundColor: colors.dangerBg, borderRadius: radius.sm, padding: spacing.md, marginTop: spacing.md },
  errorText: { flex: 1, fontFamily: fonts.medium, color: colors.dangerText, fontSize: 13 },
});
