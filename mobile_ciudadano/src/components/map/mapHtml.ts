/**
 * HTML del mapa (Leaflet embebido, sin CDN ni API key) que se carga en un WebView.
 * Misma base que la app del conductor, con tres modos para el ciudadano:
 *
 * - 'zone'   → todas las zonas (gris) y la seleccionada resaltada, con su nombre.
 *              Tocar una zona la selecciona (mensaje 'zoneTap').
 * - 'live'   → recorrido en curso: trazo, camión en la última posición y punto de inicio.
 * - 'replay' → recorrido finalizado: trazo con marcador verde (inicio) y rojo (fin).
 *
 * En todos se puede mostrar "Tu ubicación" (punto azul).
 */
import { DEFAULT_MAP_CENTER } from '../../config';
import { LEAFLET_CSS, LEAFLET_JS } from './leafletAssets';

export const MAP_COLORS = {
  route: '#0a416b',
  zoneStroke: '#0a416b',
  zoneFill: '#4f8fd0',
  otherZone: '#8a99a8',
  user: '#1e88e5',
  truck: '#002448',
  start: '#2E7D32',
  end: '#D32F2F',
};

// Ícono de camión (Material Design Icons "truck", licencia Apache 2.0).
const TRUCK_SVG =
  '<svg viewBox="0 0 24 24" width="20" height="20"><path fill="#fff" d="M18,18.5A1.5,1.5 0 0,1 16.5,17A1.5,1.5 0 0,1 18,15.5A1.5,1.5 0 0,1 19.5,17A1.5,1.5 0 0,1 18,18.5M19.5,9.5L21.46,12H17V9.5M6,18.5A1.5,1.5 0 0,1 4.5,17A1.5,1.5 0 0,1 6,15.5A1.5,1.5 0 0,1 7.5,17A1.5,1.5 0 0,1 6,18.5M20,8H17V4H3C1.89,4 1,4.89 1,6V17H3A3,3 0 0,0 6,20A3,3 0 0,0 9,17H15A3,3 0 0,0 18,20A3,3 0 0,0 21,17H23V12L20,8Z"/></svg>';

export function buildMapHtml(): string {
  return `<!DOCTYPE html>
<html><head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" />
<style>${LEAFLET_CSS}</style>
<style>
  html, body, #map { height: 100%; width: 100%; margin: 0; padding: 0; background: #e8eef5; }
  .user { width: 18px; height: 18px; border-radius: 50%; background: ${MAP_COLORS.user}; border: 3px solid #fff;
    box-sizing: border-box; box-shadow: 0 0 0 0 rgba(30,136,229,.55); animation: p 1.8s infinite; }
  @keyframes p { 0% { box-shadow: 0 0 0 0 rgba(30,136,229,.55);} 100% { box-shadow: 0 0 0 18px rgba(30,136,229,0);} }
  .truck { width: 34px; height: 34px; border-radius: 9px; background: ${MAP_COLORS.truck}; border: 2px solid #f4c20d;
    display: flex; align-items: center; justify-content: center; box-shadow: 0 2px 6px rgba(0,0,0,.35); box-sizing: border-box; }
  .pin { width: 22px; height: 22px; border-radius: 50% 50% 50% 0; transform: rotate(-45deg);
    border: 3px solid #fff; box-shadow: 0 1px 4px rgba(0,0,0,.4); box-sizing: border-box; }
  .zone-label { background: ${MAP_COLORS.zoneStroke}; color: #fff; border: 0; border-radius: 6px; padding: 3px 8px;
    font: 600 12px -apple-system, Roboto, sans-serif; box-shadow: 0 1px 4px rgba(0,0,0,.25); }
  .zone-label:before { display: none; }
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
  window.onerror = function (message, source, line) { send({ type: 'error', message: String(message) + ' (línea ' + line + ')' }); };
</script>
<script>${LEAFLET_JS}</script>
<script>
  var map = L.map('map', { zoomControl: false, attributionControl: true })
    .setView([${DEFAULT_MAP_CENTER.latitude}, ${DEFAULT_MAP_CENTER.longitude}], 14);

  // OpenStreetMap (mismo mapa que el módulo de Zonas del panel); Esri como respaldo.
  var TILE_SERVERS = [
    { url: 'https://tile.openstreetmap.org/{z}/{x}/{y}.png', opts: { maxZoom: 19, attribution: '&copy; OpenStreetMap' } },
    { url: 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Street_Map/MapServer/tile/{z}/{y}/{x}', opts: { maxZoom: 19, attribution: 'Tiles &copy; Esri' } }
  ];
  var tiles = null, serverIndex = -1, tileLoaded = false, tileErrors = 0, tilesFailed = false;
  function notice(text) { var el = document.getElementById('notice'); el.style.display = text ? 'block' : 'none'; el.textContent = text || ''; }
  function useServer(i) {
    if (tiles) map.removeLayer(tiles);
    serverIndex = i; tileErrors = 0;
    tiles = L.tileLayer(TILE_SERVERS[i].url, TILE_SERVERS[i].opts);
    tiles.on('tileload', function () { if (!tileLoaded) { tileLoaded = true; notice(''); } });
    tiles.on('tileerror', function () {
      tileErrors++;
      if (tileLoaded || tilesFailed || tileErrors < 4) return;
      if (serverIndex + 1 < TILE_SERVERS.length) { useServer(serverIndex + 1); return; }
      tilesFailed = true; notice('No se pudo cargar el mapa de calles. Revisa tu conexión a internet.');
    });
    tiles.addTo(map);
  }
  useServer(0);

  var others = L.layerGroup().addTo(map);
  var zone = L.polygon([], { color: '${MAP_COLORS.zoneStroke}', weight: 2.5, fillColor: '${MAP_COLORS.zoneFill}', fillOpacity: .22 }).addTo(map);
  var route = L.polyline([], { color: '${MAP_COLORS.route}', weight: 5, opacity: .9 }).addTo(map);
  var markers = L.layerGroup().addTo(map);
  var state = { mode: 'zone', points: [], zone: [], user: null }, fitKey = null;

  function pin(color) {
    return L.divIcon({ className: '', html: '<div class="pin" style="background:' + color + '"></div>', iconSize: [22, 22], iconAnchor: [11, 22] });
  }

  window.setData = function (data) {
    map.invalidateSize();
    state = data;
    var latlngs = (data.points || []).map(function (p) { return [p.latitude, p.longitude]; });

    others.clearLayers();
    (data.zones || []).forEach(function (z) {
      if (z.id === data.selectedZoneId || !z.coordinates || z.coordinates.length < 3) return;
      L.polygon(z.coordinates, { color: '${MAP_COLORS.otherZone}', weight: 1.5, fillColor: '${MAP_COLORS.otherZone}', fillOpacity: .08 })
        .on('click', function () { send({ type: 'zoneTap', id: z.id }); })
        .addTo(others);
    });

    zone.setLatLngs(data.zone || []);
    zone.unbindTooltip();
    if (data.zoneLabel && (data.zone || []).length) {
      zone.bindTooltip(data.zoneLabel, { permanent: true, direction: 'center', className: 'zone-label' }).openTooltip();
    }

    route.setLatLngs(data.mode === 'zone' ? [] : latlngs);
    markers.clearLayers();
    if (latlngs.length && data.mode !== 'zone') {
      L.marker(latlngs[0], { icon: pin('${MAP_COLORS.start}') }).addTo(markers);
      var last = latlngs[latlngs.length - 1];
      if (data.mode === 'live') {
        L.marker(last, { zIndexOffset: 1000, icon: L.divIcon({ className: '', html: '<div class="truck">${TRUCK_SVG}</div>', iconSize: [34, 34], iconAnchor: [17, 17] }) }).addTo(markers);
      } else if (latlngs.length > 1) {
        L.marker(last, { icon: pin('${MAP_COLORS.end}') }).addTo(markers);
      }
    }
    if (data.user) {
      L.marker([data.user.latitude, data.user.longitude], { zIndexOffset: 900, icon: L.divIcon({ className: '', html: '<div class="user"></div>', iconSize: [18, 18], iconAnchor: [9, 9] }) }).addTo(markers);
    }

    // Se encuadra la primera vez y cada vez que cambia lo principal (otra zona u otro recorrido).
    var key = data.mode + ':' + (data.fitKey || '');
    if (key !== fitKey) { fitKey = key; window.recenter(); }
  };

  window.recenter = function () {
    map.invalidateSize();
    var b = L.latLngBounds([]);
    if (state.mode !== 'zone' && route.getLatLngs().length) b.extend(route.getBounds());
    if ((state.zone || []).length) b.extend(zone.getBounds());
    if (state.user) b.extend([state.user.latitude, state.user.longitude]);
    if (!b.isValid() && state.mode === 'zone') { others.eachLayer(function (l) { b.extend(l.getBounds()); }); }
    if (b.isValid()) map.fitBounds(b, { padding: [36, 36], maxZoom: 17 });
  };

  window.addEventListener('resize', function () { map.invalidateSize(); });
  setTimeout(function () { map.invalidateSize(); }, 300);
  send({ type: 'ready' });
</script>
</body></html>`;
}
