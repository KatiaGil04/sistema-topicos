import { StyleSheet, Text, View } from 'react-native';
import { colors, fonts } from '../theme';
import { Icon, type IconName } from './ui';

/** "📍 Zona: Zona Norte" — fila compacta de los detalles (Avance 09, pantallas 4 y 8). */
export function DetailRow({ icon, label, value }: { icon: IconName; label: string; value: string }) {
  return (
    <View style={styles.row}>
      <View style={styles.icon}>
        <Icon name={icon} size={20} color={colors.primary} />
      </View>
      <Text style={styles.text}>
        <Text style={styles.label}>{label}: </Text>
        {value}
      </Text>
    </View>
  );
}

const styles = StyleSheet.create({
  row: { flexDirection: 'row', alignItems: 'flex-start', paddingVertical: 6 },
  icon: { width: 28, alignItems: 'center', marginRight: 8, paddingTop: 1 },
  text: { flex: 1, fontFamily: fonts.regular, fontSize: 14.5, color: colors.text, lineHeight: 21 },
  label: { fontFamily: fonts.bold, color: colors.textStrong },
});
