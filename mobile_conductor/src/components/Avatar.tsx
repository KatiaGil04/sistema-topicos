/** Foto del conductor (del módulo de Personal) o sus iniciales si no tiene foto. */
import { useState } from 'react';
import { Image, StyleSheet, Text, View } from 'react-native';
import { colors, fonts } from '../theme';

export function Avatar({ name, photoUrl, size = 48 }: { name: string; photoUrl?: string | null; size?: number }) {
  const [failed, setFailed] = useState(false);
  const initials = name
    .split(/\s+/)
    .filter(Boolean)
    .slice(0, 2)
    .map((w) => w[0]?.toUpperCase())
    .join('');
  const box = { width: size, height: size, borderRadius: size / 2 };

  return (
    <View style={[styles.ring, { width: size + 6, height: size + 6, borderRadius: (size + 6) / 2 }]}>
      {photoUrl && !failed ? (
        <Image source={{ uri: photoUrl }} style={box} onError={() => setFailed(true)} />
      ) : (
        <View style={[styles.initials, box]}>
          <Text style={[styles.initialsText, { fontSize: size * 0.38 }]}>{initials || '?'}</Text>
        </View>
      )}
    </View>
  );
}

const styles = StyleSheet.create({
  ring: { backgroundColor: colors.accent, alignItems: 'center', justifyContent: 'center' },
  initials: { backgroundColor: colors.primaryHover, alignItems: 'center', justifyContent: 'center' },
  initialsText: { color: colors.white, fontFamily: fonts.bold },
});
