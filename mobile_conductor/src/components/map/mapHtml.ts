/**
 * HTML del mapa (Leaflet embebido, sin CDN) que se carga dentro del WebView.
 *
 * Por qué así:
 * - Leaflet va dentro de la app (leafletAssets.ts): antes se descargaba de unpkg.com y,
 *   si esa descarga fallaba o tardaba, el mapa quedaba en blanco.
 * - map.invalidateSize(): el WebView a veces nace con alto 0 y Leaflet no pide los mosaicos;
 *   se recalcula el tamaño al cambiar y al recibir datos.
 * - Si los mosaicos (calles) no cargan por falta de internet, se prueba un segundo servidor
 *   y se muestra un aviso, pero la ruta y la zona se siguen dibujando sobre fondo liso.
 * - Errores de JS se envían a la app (console) para poder depurar.
 */
import { DEFAULT_MAP_CENTER } from '../../config';
import { LEAFLET_CSS, LEAFLET_JS } from './leafletAssets';

export const MAP_COLORS = {
  route: '#0a416b',
  zoneStroke: '#2E7D32',
  zoneFill: '#66BB6A',
  current: '#f4c20d',
  currentBorder: '#002448',
  start: '#2E7D32',
  end: '#D32F2F',
};

export function buildMapHtml(): string {
  return `<!DOCTYPE html>
<html><head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" />
<style>${LEAFLET_CSS}</style>
<style>
  html, body, #map { height: 100%; width: 100%; margin: 0; padding: 0; background: #e8eef5; }
  .pulse { width: 18px; height: 18px; border-radius: 50%; background: ${MAP_COLORS.current};
    border: 3px solid ${MAP_COLORS.currentBorder}; box-sizing: border-box;
    box-shadow: 0 0 0 0 rgba(0,36,72,.5); animation: p 1.6s infinite; }
  @keyframes p { 0% { box-shadow: 0 0 0 0 rgba(0,36,72,.5);} 100% { box-shadow: 0 0 0 16px rgba(0,36,72,0);} }
  .pin { width: 22px; height: 22px; border-radius: 50% 50% 50% 0; transform: rotate(-45deg);
    border: 3px solid #fff; box-shadow: 0 1px 4px rgba(0,0,0,.4); box-sizing: border-box; }
  #notice { position: absolute; left: 10px; right: 10px; top: 10px; z-index: 1000; display: none;
    background: #fff8e1; color: #7a5a00; border: 1px solid #f4c20d; border-radius: 8px;
    padding: 8px 10px; font: 13px/1.35 -apple-system, Roboto, sans-serif; }
</style>
</head><body>
<div id="map"></div>
<div id="notice"></div>
<script>
  function send(msg) {
    try { window.ReactNativeWebView && window.ReactNativeWebView.postMessage(JSON.stringify(msg)); } catch (e) {}
  }
  window.onerror = function (message, source, line) {
    send({ type: 'error', message: String(message) + ' (línea ' + line + ')' });
  };
</script>
<script>${LEAFLET_JS}</script>
<script>
  var map = L.map('map', { zoomControl: false, attributionControl: true })
    .setView([${DEFAULT_MAP_CENTER.latitude}, ${DEFAULT_MAP_CENTER.longitude}], 15);

  // Sin API key. OpenStreetMap es el mismo mapa que usa el módulo de Zonas del panel web;
  // si falla (bloqueo o red), se prueba Esri. (CARTO se quitó: ahora exige API key.)
  var TILE_SERVERS = [
    { url: 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
      opts: { maxZoom: 19, attribution: '&copy; OpenStreetMap' } },
    { url: 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Street_Map/MapServer/tile/{z}/{y}/{x}',
      opts: { maxZoom: 19, attribution: 'Tiles &copy; Esri' } }
  ];
  var tiles = null, serverIndex = -1, tileLoaded = false, tileErrors = 0, tilesFailed = false;

  function notice(text) {
    var el = document.getElementById('notice');
    el.style.display = text ? 'block' : 'none';
    el.textContent = text || '';
  }

  function useServer(i) {
    if (tiles) { map.removeLayer(tiles); }
    serverIndex = i; tileErrors = 0;
    var s = TILE_SERVERS[i];
    tiles = L.tileLayer(s.url, s.opts);
    tiles.on('tileload', function () {
      if (!tileLoaded) { tileLoaded = true; notice(''); send({ type: 'tiles', ok: true, server: serverIndex }); }
    });
    tiles.on('tileerror', function () {
      tileErrors++;
      if (tileLoaded || tilesFailed || tileErrors < 4) return;
      if (serverIndex + 1 < TILE_SERVERS.length) { useServer(serverIndex + 1); return; }
      tilesFailed = true;
      notice('No se pudo cargar el mapa de calles. Revisa la conexión a internet; la ruta se sigue registrando.');
      send({ type: 'tiles', ok: false });
    });
    tiles.addTo(map);
  }
  useServer(0);

  var route = L.polyline([], { color: '${MAP_COLORS.route}', weight: 5, opacity: .9 }).addTo(map);
  var zone = L.polygon([], { color: '${MAP_COLORS.zoneStroke}', weight: 2, fillColor: '${MAP_COLORS.zoneFill}', fillOpacity: .12, dashArray: '6 6' }).addTo(map);
  var current = null, start = null, end = null, latlngs = [], zoneLatLngs = [], mode = 'live', fitted = false;

  function pin(color) {
    return L.divIcon({ className: '', html: '<div class="pin" style="background:' + color + '"></div>',
      iconSize: [22, 22], iconAnchor: [11, 22] });
  }
  function clearMarkers() {
    [current, start, end].forEach(function (m) { if (m) map.removeLayer(m); });
    current = start = end = null;
  }

  window.setData = function (data) {
    map.invalidateSize();
    mode = data.mode;
    latlngs = (data.points || []).map(function (p) { return [p.latitude, p.longitude]; });
    zoneLatLngs = data.zone || [];
    route.setLatLngs(latlngs);
    zone.setLatLngs(zoneLatLngs);
    clearMarkers();
    if (latlngs.length) {
      var last = latlngs[latlngs.length - 1];
      if (mode === 'live') {
        current = L.marker(last, { icon: L.divIcon({ className: '', html: '<div class="pulse"></div>', iconSize: [18, 18], iconAnchor: [9, 9] }) }).addTo(map);
        if (data.follow && fitted) map.panTo(last);
      } else {
        start = L.marker(latlngs[0], { icon: pin('${MAP_COLORS.start}') }).addTo(map);
        end = L.marker(last, { icon: pin('${MAP_COLORS.end}') }).addTo(map);
      }
    }
    if (!fitted && (latlngs.length || zoneLatLngs.length)) { window.recenter(); fitted = true; }
  };

  window.recenter = function () {
    map.invalidateSize();
    if (mode === 'live' && latlngs.length) { map.setView(latlngs[latlngs.length - 1], 17); return; }
    var bounds = L.latLngBounds([]);
    if (latlngs.length) bounds.extend(route.getBounds());
    if (zoneLatLngs.length) bounds.extend(zone.getBounds());
    if (bounds.isValid()) map.fitBounds(bounds, { padding: [30, 30], maxZoom: 17 });
  };

  window.addEventListener('resize', function () { map.invalidateSize(); });
  setTimeout(function () { map.invalidateSize(); }, 300);
  send({ type: 'ready' });
</script>
</body></html>`;
}
