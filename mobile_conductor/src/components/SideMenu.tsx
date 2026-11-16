/** Menú lateral (☰), con la mascota de fondo como el sidebar del panel web. */
import { router } from 'expo-router';
import { Image, Modal, Pressable, StyleSheet, Text, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import type { Driver } from '../api/types';
import { getServerConfig } from '../serverConfig';
import { colors, fonts, spacing } from '../theme';
import { Avatar } from './Avatar';
import { Icon, type IconName } from './ui';

type Href = '/programaciones' | '/hoy' | '/historial' | '/perfil';

interface Props {
  visible: boolean;
  driver: Driver;
  current?: Href;
  onClose: () => void;
  onSignOut: () => void;
}

export function SideMenu({ visible, driver, current, onClose, onSignOut }: Props) {
  const insets = useSafeAreaInsets();
  const config = getServerConfig();
  const go = (href: Href) => {
    onClose();
    if (href !== current) router.push(href);
  };

  return (
    <Modal transparent visible={visible} animationType="fade" onRequestClose={onClose}>
      <View style={styles.root}>
        <View style={styles.panel}>
          <View style={[styles.profile, { paddingTop: insets.top + spacing.lg }]}>
            <Avatar name={driver.name} photoUrl={driver.photo_url} size={58} />
            <Text style={styles.name}>{driver.name}</Text>
            <Text style={styles.dni}>DNI: {driver.dni}</Text>
          </View>
          <View style={styles.items}>
            <Image source={require('../../assets/mascot.png')} style={styles.mascot} resizeMode="contain" />
            <Item icon="calendar-month-outline" text="Mis programaciones" active={current === '/programaciones'} onPress={() => go('/programaciones')} />
            <Item icon="calendar-today" text="Programación de hoy" active={current === '/hoy'} onPress={() => go('/hoy')} />
            <Item icon="history" text="Historial de recorridos" active={current === '/historial'} onPress={() => go('/historial')} />
            <Item icon="account-circle-outline" text="Mi perfil" active={current === '/perfil'} onPress={() => go('/perfil')} />
            <View style={{ flex: 1 }} />
            <Text style={styles.server} numberOfLines={1}>
              {config.serverUrl}
            </Text>
            <Item
              icon="logout"
              text="Cerrar sesión"
              danger
              onPress={() => {
                onClose();
                onSignOut();
              }}
            />
            <View style={{ height: insets.bottom + spacing.md }} />
          </View>
        </View>
        <Pressable style={styles.backdrop} onPress={onClose} accessibilityLabel="Cerrar menú" />
      </View>
    </Modal>
  );
}

function Item(props: { icon: IconName; text: string; onPress: () => void; danger?: boolean; active?: boolean }) {
  return (
    <Pressable
      onPress={props.onPress}
      style={({ pressed }) => [styles.item, (pressed || props.active) && { backgroundColor: colors.primarySoft }]}
    >
      {props.active && <View style={styles.activeBar} />}
      <Icon name={props.icon} color={props.danger ? colors.dangerStrong : colors.primary} />
      <Text style={[styles.itemText, props.active && { fontFamily: fonts.bold }, props.danger && { color: colors.dangerStrong }]}>
        {props.text}
      </Text>
    </Pressable>
  );
}

const styles = StyleSheet.create({
  root: { flex: 1, flexDirection: 'row' },
  panel: { width: '80%', maxWidth: 320, backgroundColor: colors.surface },
  backdrop: { flex: 1, backgroundColor: 'rgba(16,35,63,0.5)' },
  profile: {
    backgroundColor: colors.primary,
    padding: spacing.lg,
    borderBottomWidth: 3,
    borderBottomColor: colors.accent,
  },
  name: { color: colors.white, fontSize: 17, fontFamily: fonts.bold, marginTop: spacing.md },
  dni: { color: '#c9d6e3', fontFamily: fonts.regular, marginTop: 2 },
  items: { flex: 1, paddingTop: spacing.sm, overflow: 'hidden' },
  mascot: { position: 'absolute', bottom: 40, left: 0, right: 0, height: 260, width: '100%', opacity: 0.08 },
  item: { flexDirection: 'row', alignItems: 'center', paddingVertical: 14, paddingHorizontal: spacing.lg },
  activeBar: { position: 'absolute', left: 0, top: 8, bottom: 8, width: 3, backgroundColor: colors.accent, borderRadius: 2 },
  itemText: { marginLeft: spacing.md, fontSize: 15, fontFamily: fonts.medium, color: colors.textStrong },
  server: { fontFamily: fonts.regular, fontSize: 11, color: colors.muted, paddingHorizontal: spacing.lg, marginBottom: 4 },
});
