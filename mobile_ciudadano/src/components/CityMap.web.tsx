/**
 * Versión web del mapa (solo para la vista previa en navegador con `npx expo start --web`):
 * react-native-webview no existe en web, así que el mismo HTML se carga en un <iframe>.
 */
import { createElement, forwardRef, useCallback, useEffect, useImperativeHandle, useRef } from 'react';
import { Pressable, StyleSheet, View } from 'react-native';
import { colors } from '../theme';
import type { CityMapHandle, LatLng } from './CityMap';
import { buildMapHtml } from './map/mapHtml';
import { Icon } from './ui';

export type { CityMapHandle, LatLng };

const SHIM = '<script>window.ReactNativeWebView={postMessage:function(m){parent.postMessage({__cityMap:m},"*")}};</script>';
const MAP_HTML = buildMapHtml().replace('<head>', '<head>' + SHIM);

type Props = Parameters<typeof import('./CityMap').CityMap>[0];

export const CityMap = forwardRef<CityMapHandle, Props>(function CityMap(props, ref) {
  const frame = useRef<HTMLIFrameElement | null>(null);
  const ready = useRef(false);
  const latest = useRef(props);
  latest.current = props;

  const win = () => frame.current?.contentWindow as (Window & { setData?: (d: unknown) => void; recenter?: () => void }) | null;

  const push = useCallback(() => {
    if (!ready.current) return;
    const p = latest.current;
    win()?.setData?.({
      mode: p.mode,
      zone: p.zone?.coordinates ?? [],
      zoneLabel: p.showZoneLabel ? p.zone?.name : null,
      selectedZoneId: p.zone?.id ?? null,
      zones: (p.zones ?? []).map((z) => ({ id: z.id, coordinates: z.coordinates })),
      points: p.points ?? [],
      user: p.user ?? null,
      fitKey: String(p.fitKey ?? p.zone?.id ?? ''),
    });
  }, []);

  useImperativeHandle(ref, () => ({ recenter: () => win()?.recenter?.() }), []);
  useEffect(push, [props.mode, props.zone, props.zones, props.points, props.user, props.fitKey, props.showZoneLabel, push]);

  useEffect(() => {
    const onMessage = (e: MessageEvent) => {
      if (e.source !== frame.current?.contentWindow || !e.data?.__cityMap) return;
      const msg = JSON.parse(e.data.__cityMap);
      if (msg.type === 'ready') {
        ready.current = true;
        push();
      } else if (msg.type === 'zoneTap') {
        latest.current.onZoneTap?.(msg.id);
      }
    };
    window.addEventListener('message', onMessage);
    return () => window.removeEventListener('message', onMessage);
  }, [push]);

  return (
    <View style={[styles.container, props.style]}>
      {createElement('iframe', { ref: frame, srcDoc: MAP_HTML, style: { border: 0, width: '100%', height: '100%' } })}
      {props.showRecenterButton !== false && (
        <Pressable style={styles.recenter} onPress={() => win()?.recenter?.()} accessibilityLabel="Centrar mapa">
          <Icon name="crosshairs-gps" size={24} color={colors.primary} />
        </Pressable>
      )}
    </View>
  );
});

const styles = StyleSheet.create({
  container: { flex: 1, minHeight: 180, overflow: 'hidden', backgroundColor: '#e8eef5' },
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
    boxShadow: '0 2px 4px rgba(0,0,0,.2)',
  },
});
