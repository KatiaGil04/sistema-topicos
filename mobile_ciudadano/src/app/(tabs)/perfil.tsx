/** Perfil del ciudadano: datos, zona (con opción de cambiarla) y cerrar sesión. */
import { router } from 'expo-router';
import { useState } from 'react';
import { RefreshControl, ScrollView, StyleSheet, Text, View } from 'react-native';
import { api } from '../../api';
import { useAuth } from '../../auth/AuthContext';
import { Avatar } from '../../components/Avatar';
import { AppHeader, Button, Card, DialogModal, InfoRow, SectionTitle } from '../../components/ui';
import { getServerConfig } from '../../serverConfig';
import { colors, fonts, spacing } from '../../theme';
import { dmy } from '../../utils/format';
import { useFocusData } from '../../utils/useAsync';

export default function PerfilScreen() {
  const { user, setUser, signOut } = useAuth();
  const [confirmOut, setConfirmOut] = useState(false);
  // Se refrescan los datos del servidor (zona, calificaciones) al entrar.
  const { refreshing, refresh } = useFocusData(async () => {
    const me = await api.me();
    await setUser(me);
    return me;
  });

  if (!user) return null;

  return (
    <View style={{ flex: 1 }}>
      <AppHeader title="Mi Perfil" />
      <ScrollView
        contentContainerStyle={styles.content}
        refreshControl={<RefreshControl refreshing={refreshing} onRefresh={refresh} colors={[colors.primary]} />}
      >
        <View style={styles.hero}>
          <Avatar name={user.full_name} size={76} />
          <Text style={styles.name}>{user.full_name}</Text>
          <Text style={styles.role}>Ciudadano</Text>
        </View>

        <SectionTitle>Mis datos</SectionTitle>
        <Card style={{ paddingVertical: spacing.xs }}>
          <InfoRow icon="card-account-details" label="DNI" value={user.dni} />
          <InfoRow icon="email-outline" label="Correo" value={user.email} />
          <InfoRow icon="star-outline" label="Recorridos calificados" value={String(user.ratings_count)} />
          <InfoRow icon="calendar-check" label="Registrado desde" value={user.member_since ? dmy(user.member_since) : '—'} last />
        </Card>

        <SectionTitle>Mi zona</SectionTitle>
        <Card style={{ paddingVertical: spacing.xs }}>
          <InfoRow icon="map-marker" label="Zona" value={user.zone?.name ?? 'Sin zona'} bold />
          <InfoRow icon="home-city" label="Sector" value={user.zone?.sector ?? '—'} last />
        </Card>
        <Button title="Cambiar mi zona" icon="map-search" variant="outline" onPress={() => router.push('/zona')} style={{ marginTop: spacing.md }} />

        <Button title="Cerrar sesión" icon="logout" variant="danger" onPress={() => setConfirmOut(true)} style={{ marginTop: spacing.xl }} />
        <Text style={styles.server}>Servidor: {getServerConfig().serverUrl}</Text>
      </ScrollView>

      <DialogModal
        visible={confirmOut}
        icon="logout"
        iconColor={colors.dangerStrong}
        title="¿Cerrar sesión?"
        confirmText="Cerrar sesión"
        onConfirm={() => {
          setConfirmOut(false);
          void signOut().then(() => router.replace('/login'));
        }}
        onCancel={() => setConfirmOut(false)}
      />
    </View>
  );
}

const styles = StyleSheet.create({
  content: { padding: spacing.lg, paddingBottom: spacing.xl * 2 },
  hero: { alignItems: 'center', paddingTop: spacing.sm },
  name: { fontFamily: fonts.extrabold, fontSize: 20, color: colors.textStrong, marginTop: spacing.md, textAlign: 'center' },
  role: { fontFamily: fonts.semibold, fontSize: 13, color: colors.primaryHover, marginTop: 2 },
  server: { fontFamily: fonts.regular, fontSize: 11.5, color: colors.muted, textAlign: 'center', marginTop: spacing.lg },
});
