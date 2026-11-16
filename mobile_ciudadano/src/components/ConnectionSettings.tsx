/**
 * ⚙ Conexión: dirección del servidor Laravel (IP de la PC en la red Wi-Fi o dominio).
 */
import { useEffect, useState } from 'react';
import { KeyboardAvoidingView, Modal, Platform, Pressable, ScrollView, StyleSheet, Text, TextInput, View } from 'react-native';
import { normalizeServerUrl, saveServerConfig, testServer, type ServerConfig } from '../serverConfig';
import { colors, fonts, radius, spacing } from '../theme';
import { Button, Icon } from './ui';

interface Props {
  visible: boolean;
  config: ServerConfig;
  onClose: () => void;
  onSaved: (config: ServerConfig) => void;
}

export function ConnectionSettings({ visible, config, onClose, onSaved }: Props) {
  const [url, setUrl] = useState(config.serverUrl);
  const [testing, setTesting] = useState(false);
  const [result, setResult] = useState<{ ok: boolean; message: string } | null>(null);

  useEffect(() => {
    if (visible) {
      setUrl(config.serverUrl);
      setResult(null);
    }
  }, [visible, config]);

  const test = async () => {
    setTesting(true);
    setResult(await testServer(url));
    setTesting(false);
  };

  const save = async () => {
    const next = { serverUrl: normalizeServerUrl(url) };
    await saveServerConfig(next);
    onSaved(next);
  };

  return (
    <Modal visible={visible} animationType="slide" transparent onRequestClose={onClose}>
      <KeyboardAvoidingView style={styles.backdrop} behavior={Platform.OS === 'ios' ? 'padding' : undefined}>
        <View style={styles.sheet}>
          <ScrollView keyboardShouldPersistTaps="handled">
            <View style={styles.titleRow}>
              <Text style={styles.title}>Conexión al servidor</Text>
              <Pressable onPress={onClose} hitSlop={12} accessibilityLabel="Cerrar">
                <Icon name="close" color={colors.muted} />
              </Pressable>
            </View>
            <View style={styles.accent} />

            <Text style={styles.label}>Dirección del servidor</Text>
            <TextInput
              style={styles.input}
              value={url}
              onChangeText={(t) => {
                setUrl(t);
                setResult(null);
              }}
              placeholder="192.168.1.50:8000"
              placeholderTextColor={colors.disabled}
              autoCapitalize="none"
              autoCorrect={false}
              keyboardType="url"
            />
            <Text style={styles.help}>
              En tu PC: <Text style={styles.code}>php artisan serve --host=0.0.0.0 --port=8000</Text>
              {'\n'}Usa la IPv4 de tu PC (comando <Text style={styles.code}>ipconfig</Text>) y conecta el celular a la misma red
              Wi-Fi. En el emulador de Android usa <Text style={styles.code}>10.0.2.2:8000</Text>. Con el sistema desplegado,
              escribe su dominio.
            </Text>

            <Button title="Probar conexión" icon="lan-connect" variant="outline" onPress={test} loading={testing} style={{ marginTop: spacing.md }} />
            {result && (
              <View style={[styles.result, { backgroundColor: result.ok ? colors.successBg : colors.dangerBg }]}>
                <Icon name={result.ok ? 'check-circle' : 'alert-circle'} size={18} color={result.ok ? colors.successText : colors.dangerText} />
                <Text style={[styles.resultText, { color: result.ok ? colors.successText : colors.dangerText }]}>{result.message}</Text>
              </View>
            )}

            <Button title="Guardar" onPress={save} disabled={!url.trim()} style={{ marginTop: spacing.xl }} />
          </ScrollView>
        </View>
      </KeyboardAvoidingView>
    </Modal>
  );
}

const styles = StyleSheet.create({
  backdrop: { flex: 1, justifyContent: 'flex-end', backgroundColor: 'rgba(16,35,63,0.55)' },
  sheet: {
    backgroundColor: colors.surface,
    borderTopLeftRadius: 18,
    borderTopRightRadius: 18,
    padding: spacing.xl,
    maxHeight: '90%',
  },
  titleRow: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center' },
  title: { fontFamily: fonts.extrabold, fontSize: 19, color: colors.textStrong },
  accent: { height: 3, width: 46, borderRadius: 2, backgroundColor: colors.accent, marginTop: 5, marginBottom: spacing.md },
  label: { fontFamily: fonts.semibold, color: colors.textStrong, marginTop: spacing.md, marginBottom: spacing.sm },
  input: {
    borderWidth: 1,
    borderColor: colors.border,
    borderRadius: radius.sm,
    paddingHorizontal: spacing.md,
    paddingVertical: Platform.OS === 'ios' ? 12 : 9,
    fontSize: 15,
    fontFamily: fonts.regular,
    color: colors.text,
  },
  help: { fontFamily: fonts.regular, fontSize: 12.5, color: colors.muted, marginTop: spacing.sm, lineHeight: 19 },
  code: { fontFamily: fonts.semibold, color: colors.primary },
  result: { flexDirection: 'row', gap: 8, padding: spacing.md, borderRadius: radius.sm, marginTop: spacing.md },
  resultText: { flex: 1, fontFamily: fonts.medium, fontSize: 13 },
});
