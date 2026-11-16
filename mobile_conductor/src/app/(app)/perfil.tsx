/**
 * Perfil del conductor: datos del módulo de Personal (persona, licencia, contrato)
 * y un resumen de sus recorridos. Datos de GET /api/mobile/me.
 */
import { router } from 'expo-router';
import { Alert, RefreshControl, ScrollView, StyleSheet, Text, View } from 'react-native';
import { api } from '../../api';
import { useAuth } from '../../auth/AuthContext';
import { Avatar } from '../../components/Avatar';
import { AppHeader, Badge, Button, Card, Icon, InfoRow, LoadingView, MessageView, SectionTitle, type IconName } from '../../components/ui';
import { getServerConfig } from '../../serverConfig';
import { colors, fonts, radius, spacing } from '../../theme';
import { longDate, parseLocalDate } from '../../utils/format';
import { useFocusData } from '../../utils/useAsync';

function dateOrDash(value?: string | null): string {
  if (!value) return '—';
  const d = parseLocalDate(value);
  return `${String(d.getDate()).padStart(2, '0')}/${String(d.getMonth() + 1).padStart(2, '0')}/${d.getFullYear()}`;
}

export default function PerfilScreen() {
  const { signOut } = useAuth();
  const { data: me, error, loading, refreshing, reload, refresh } = useFocusData(() => api.me());
  const back = () => (router.canGoBack() ? router.back() : router.replace('/programaciones'));
  const header = <AppHeader title="Mi perfil" left={{ icon: 'arrow-left', onPress: back, label: 'Volver' }} />;

  if (loading && !me) return <View style={{ flex: 1 }}>{header}<LoadingView /></View>;
  if (error || !me) {
    return (
      <View style={{ flex: 1 }}>
        {header}
        <MessageView icon="account-alert-outline" text={error ?? 'No se pudo cargar el perfil.'} onAction={reload} />
      </View>
    );
  }

  const config = getServerConfig();
  const confirmSignOut = () =>
    Alert.alert('Cerrar sesión', '¿Deseas cerrar tu sesión en este teléfono?', [
      { text: 'Cancelar', style: 'cancel' },
      { text: 'Cerrar sesión', style: 'destructive', onPress: () => void signOut() },
    ]);

  return (
    <View style={{ flex: 1 }}>
      {header}
      <ScrollView
        contentContainerStyle={styles.content}
        refreshControl={<RefreshControl refreshing={refreshing} onRefresh={refresh} colors={[colors.primary]} />}
      >
        <View style={styles.hero}>
          <Avatar name={me.name} photoUrl={me.photo_url} size={84} />
          <Text style={styles.name}>{me.name}</Text>
          <Text style={styles.dni}>DNI {me.dni}</Text>
          <View style={{ marginTop: spacing.sm }}>
            <Badge text={me.personnel_type ?? 'Conductor'} tone="info" icon="steering" />
          </View>
        </View>

        {me.stats && (
          <View style={styles.stats}>
            <Stat icon="check-decagram" value={me.stats.completed_routes} label="Recorridos completados" />
            <Stat icon="calendar-month" value={me.stats.completed_this_month} label="Este mes" />
            <Stat icon="calendar-clock" value={me.stats.upcoming_schedules} label="Programados" />
          </View>
        )}

        <SectionTitle>Datos personales</SectionTitle>
        <Card style={{ paddingVertical: spacing.xs }}>
          <InfoRow icon="email-outline" label="Correo" value={me.email} />
          <InfoRow icon="phone-outline" label="Teléfono" value={me.phone || '—'} />
          <InfoRow icon="home-outline" label="Dirección" value={me.address || '—'} />
          <InfoRow icon="cake-variant-outline" label="Fecha de nacimiento" value={me.birth_date ? longDate(me.birth_date) : '—'} last />
        </Card>

        <SectionTitle>Licencia de conducir</SectionTitle>
        {me.license ? (
          <Card style={{ paddingVertical: spacing.xs }}>
            <View style={styles.licenseHead}>
              <View>
                <Text style={styles.licenseNumber}>{me.license.number}</Text>
                <Text style={styles.licenseCategory}>Categoría {me.license.category}</Text>
              </View>
              <Badge
                text={me.license.expired ? 'Vencida' : 'Vigente'}
                tone={me.license.expired ? 'danger' : 'success'}
                icon={me.license.expired ? 'alert-circle' : 'check-circle'}
              />
            </View>
            <InfoRow icon="calendar-start" label="Fecha de emisión" value={dateOrDash(me.license.issue_date)} />
            <InfoRow icon="calendar-end" label="Fecha de vencimiento" value={dateOrDash(me.license.expiration_date)} last />
          </Card>
        ) : (
          <Card>
            <Text style={styles.empty}>No hay datos de licencia registrados en el módulo de Personal.</Text>
          </Card>
        )}

        <SectionTitle>Contrato</SectionTitle>
        {me.contract ? (
          <Card style={{ paddingVertical: spacing.xs }}>
            <InfoRow icon="file-document-outline" label="Tipo de contrato" value={me.contract.type ?? '—'} bold />
            <InfoRow icon="calendar-start" label="Inicio" value={dateOrDash(me.contract.start_date)} />
            <InfoRow icon="calendar-end" label="Fin" value={me.contract.end_date ? dateOrDash(me.contract.end_date) : 'Sin fecha de fin'} last />
          </Card>
        ) : (
          <Card>
            <Text style={styles.empty}>No tienes un contrato activo registrado.</Text>
          </Card>
        )}

        <View style={styles.server}>
          <Icon name="server-network" size={16} color={colors.muted} />
          <Text style={styles.serverText} numberOfLines={1}>
            Conectado a {config.serverUrl}
          </Text>
        </View>

        <Button title="Cerrar sesión" icon="logout" variant="outline" onPress={confirmSignOut} style={{ marginTop: spacing.md }} />
      </ScrollView>
    </View>
  );
}

function Stat({ icon, value, label }: { icon: IconName; value: number; label: string }) {
  return (
    <View style={styles.stat}>
      <Icon name={icon} size={20} color={colors.accent} />
      <Text style={styles.statValue}>{value}</Text>
      <Text style={styles.statLabel}>{label}</Text>
    </View>
  );
}

const styles = StyleSheet.create({
  content: { padding: spacing.lg, paddingBottom: spacing.xl * 2 },
  hero: { alignItems: 'center', paddingVertical: spacing.md },
  name: { fontFamily: fonts.extrabold, fontSize: 21, color: colors.textStrong, marginTop: spacing.md, textAlign: 'center' },
  dni: { fontFamily: fonts.medium, color: colors.muted, marginTop: 2 },
  stats: {
    flexDirection: 'row',
    backgroundColor: colors.primary,
    borderRadius: radius.lg,
    paddingVertical: spacing.md,
    marginTop: spacing.md,
  },
  stat: { flex: 1, alignItems: 'center', paddingHorizontal: 4 },
  statValue: { fontFamily: fonts.extrabold, fontSize: 22, color: colors.white, marginTop: 4 },
  statLabel: { fontFamily: fonts.medium, fontSize: 11, color: '#c9d6e3', textAlign: 'center', marginTop: 2 },
  licenseHead: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    paddingVertical: spacing.md,
    borderBottomWidth: 1,
    borderBottomColor: '#eef1f4',
  },
  licenseNumber: { fontFamily: fonts.extrabold, fontSize: 18, color: colors.textStrong, letterSpacing: 0.5 },
  licenseCategory: { fontFamily: fonts.medium, color: colors.muted, marginTop: 2 },
  empty: { fontFamily: fonts.regular, color: colors.muted },
  server: { flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 6, marginTop: spacing.xl },
  serverText: { fontFamily: fonts.regular, fontSize: 12, color: colors.muted, flexShrink: 1 },
});
