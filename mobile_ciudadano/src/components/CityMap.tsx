/**
 * Mapa de la app del ciudadano: Leaflet + OpenStreetMap dentro de un WebView
 * (ver map/mapHtml.ts). No necesita API key y funciona igual en Expo Go y en el APK.
 */
import { forwardRef, useCallback, useEffect, useImperativeHandle, useRef, type ComponentType, type Ref } from 'react';
import { Pressable, StyleSheet, View, type StyleProp, type ViewStyle } from 'react-native';
import { WebView, type WebViewMessageEvent, type WebViewProps } from 'react-native-webview';
import type { Zone } from '../api/types';
import { colors } from '../theme';
import { buildMapHtml } from './map/mapHtml';
import { Icon } from './ui';

// Los tipos de react-native-webview 14 resuelven sus props a `never` con React 19; solo se corrige el tipado.
type WebViewRef = { injectJavaScript(script: string): void };
const Web = WebView as unknown as ComponentType<WebViewProps & { ref?: Ref<WebViewRef> }>;

const MAP_HTML = buildMapHtml();

export interface CityMapHandle {
  recenter(): void;
}

export interface LatLng {
  latitude: number;
  longitude: number;
}

interface Props {
  mode: 'zone' | 'live' | 'replay';
  /** Zona resaltada. */
  zone?: Zone | null;
  /** Mostrar el nombre de la zona sobre el polígono. */
  showZoneLabel?: boolean;
  /** Otras zonas (modo 'zone'), en gris y seleccionables. */
  zones?: Zone[];
  points?: LatLng[];
  /** "Tu ubicación". */
  user?: LatLng | null;
  /** Cambiar este valor vuelve a encuadrar el mapa. */
  fitKey?: string | number;
  onZoneTap?: (id: number) => void;
  showRecenterButton?: boolean;
  style?: StyleProp<ViewStyle>;
}

export const CityMap = forwardRef<CityMapHandle, Props>(function CityMap(props, ref) {
  const webRef = useRef<WebViewRef>(null);
  const ready = useRef(false);
  const latest = useRef(props);
  latest.current = props;

  const push = useCallback(() => {
    if (!ready.current) return;
    const p = latest.current;
    const payload = JSON.stringify({
      mode: p.mode,
      zone: p.zone?.coordinates ?? [],
      zoneLabel: p.showZoneLabel ? p.zone?.name : null,
      selectedZoneId: p.zone?.id ?? null,
      zones: (p.zones ?? []).map((z) => ({ id: z.id, coordinates: z.coordinates })),
      points: p.points ?? [],
      user: p.user ?? null,
      fitKey: String(p.fitKey ?? p.zone?.id ?? ''),
    });
    webRef.current?.injectJavaScript(`window.setData(${payload}); true;`);
  }, []);

  const recenter = useCallback(() => webRef.current?.injectJavaScript('window.recenter(); true;'), []);
  useImperativeHandle(ref, () => ({ recenter }), [recenter]);

  useEffect(push, [props.mode, props.zone, props.zones, props.points, props.user, props.fitKey, props.showZoneLabel, push]);

  const onMessage = (e: WebViewMessageEvent) => {
    let msg: { type?: string; id?: number; message?: string } = {};
    try {
      msg = JSON.parse(e.nativeEvent.data);
    } catch {
      return;
    }
    if (msg.type === 'ready') {
      ready.current = true;
      push();
    } else if (msg.type === 'zoneTap' && msg.id) {
      latest.current.onZoneTap?.(msg.id);
    } else if (msg.type === 'error') {
      console.warn('[Mapa] error de JavaScript:', msg.message);
    }
  };

  return (
    <View style={[styles.container, props.style]}>
      <Web
        ref={webRef}
        source={{ html: MAP_HTML, baseUrl: 'https://rsu-ciudadano.local/' }}
        originWhitelist={['*']}
        javaScriptEnabled
        domStorageEnabled
        mixedContentMode="always"
        setSupportMultipleWindows={false}
        onMessage={onMessage}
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
  container: { flex: 1, minHeight: 180, overflow: 'hidden', backgroundColor: '#e8eef5' },
  web: { flex: 1, backgroundColor: 'transparent' },
  recenter: {
    position: 'absolute',
    right: 12,
    bottom: 12,
    width: 44,
    height: 44,
    borderRadius: 22,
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
