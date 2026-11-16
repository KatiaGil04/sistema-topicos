/**
 * Mapa del recorrido: Leaflet + OpenStreetMap dentro de un WebView (ver map/mapHtml.ts).
 * No necesita API key de Google Maps y funciona igual en Expo Go y en el APK.
 *
 * - mode="live"   → trayecto en vivo, punto pulsante en la posición actual.
 * - mode="replay" → trayecto completo con marcador verde (inicio) y rojo (fin).
 * - zone          → perímetro de la zona (del módulo de Zonas), en línea discontinua.
 */
import { forwardRef, useCallback, useEffect, useImperativeHandle, useRef, type ComponentType, type Ref } from 'react';
import { Pressable, StyleSheet, View } from 'react-native';
import { WebView, type WebViewMessageEvent, type WebViewProps } from 'react-native-webview';
import type { RoutePoint } from '../api/types';
import { colors } from '../theme';
import { buildMapHtml } from './map/mapHtml';
import { Icon } from './ui';

// Los tipos de react-native-webview 14 resuelven sus props a `never` con React 19;
// este alias solo corrige el tipado, el componente es el mismo.
type WebViewRef = { injectJavaScript(script: string): void };
const Web = WebView as unknown as ComponentType<WebViewProps & { ref?: Ref<WebViewRef> }>;

const MAP_HTML = buildMapHtml();

export interface RouteMapHandle {
  recenter(): void;
}

interface Props {
  points: Pick<RoutePoint, 'latitude' | 'longitude'>[];
  mode: 'live' | 'replay';
  /** Perímetro de la zona como [[lat, lng], ...]. */
  zone?: [number, number][];
  showRecenterButton?: boolean;
}

export const RouteMap = forwardRef<RouteMapHandle, Props>(function RouteMap(props, ref) {
  const webRef = useRef<WebViewRef>(null);
  const ready = useRef(false);
  const latest = useRef(props);
  latest.current = props;

  const push = useCallback((follow: boolean) => {
    if (!ready.current) return;
    const { points, mode, zone } = latest.current;
    const payload = JSON.stringify({ points, mode, zone: zone ?? [], follow });
    webRef.current?.injectJavaScript(`window.setData(${payload}); true;`);
  }, []);

  const recenter = useCallback(() => {
    webRef.current?.injectJavaScript('window.recenter(); true;');
  }, []);

  useImperativeHandle(ref, () => ({ recenter }), [recenter]);

  useEffect(() => {
    push(props.mode === 'live');
  }, [props.points, props.mode, props.zone, push]);

  const onMessage = (e: WebViewMessageEvent) => {
    let msg: { type?: string; message?: string; ok?: boolean } = {};
    try {
      msg = JSON.parse(e.nativeEvent.data);
    } catch {
      return;
    }
    if (msg.type === 'ready') {
      ready.current = true;
      push(false);
    } else if (msg.type === 'error') {
      console.warn('[Mapa] error de JavaScript:', msg.message);
    } else if (msg.type === 'tiles' && msg.ok === false) {
      console.warn('[Mapa] no se pudieron descargar los mosaicos (¿sin internet?)');
    }
  };

  return (
    <View style={styles.container}>
      <Web
        ref={webRef}
        source={{ html: MAP_HTML, baseUrl: 'https://rsu-conductor.local/' }}
        originWhitelist={['*']}
        javaScriptEnabled
        domStorageEnabled
        mixedContentMode="always"
        setSupportMultipleWindows={false}
        onMessage={onMessage}
        onError={(e) => console.warn('[Mapa] WebView:', e.nativeEvent.description)}
        style={styles.web}
      />
      {props.showRecenterButton !== false && (
        <Pressable style={styles.recenter} onPress={recenter} accessibilityLabel="Centrar mapa">
          <Icon name="crosshairs-gps" size={24} color={colors.primary} />
        </Pressable>
      )}
    </View>
  );
});

const styles = StyleSheet.create({
  container: { flex: 1, minHeight: 200, overflow: 'hidden', backgroundColor: '#e8eef5' },
  web: { flex: 1, backgroundColor: 'transparent' },
  recenter: {
    position: 'absolute',
    right: 14,
    bottom: 14,
    width: 46,
    height: 46,
    borderRadius: 23,
    backgroundColor: colors.surface,
    alignItems: 'center',
    justifyContent: 'center',
    elevation: 4,
    shadowColor: '#000',
    shadowOpacity: 0.2,
    shadowRadius: 4,
    shadowOffset: { width: 0, height: 2 },
  },
});
