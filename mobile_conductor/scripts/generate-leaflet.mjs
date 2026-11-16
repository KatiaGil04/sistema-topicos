// Genera src/components/map/leafletAssets.ts con Leaflet embebido (JS + CSS) para que
// el mapa no dependa de descargar la librería de un CDN. Ejecutar tras actualizar leaflet:
//   node scripts/generate-leaflet.mjs
import { readFileSync, writeFileSync } from 'node:fs';

const js = readFileSync('node_modules/leaflet/dist/leaflet.js', 'utf8').replace(/<\/script/gi, '<\\/script');
const css = readFileSync('node_modules/leaflet/dist/leaflet.css', 'utf8');
const { version } = JSON.parse(readFileSync('node_modules/leaflet/package.json', 'utf8'));

writeFileSync(
  'src/components/map/leafletAssets.ts',
  `/* Archivo generado por scripts/generate-leaflet.mjs — no editar a mano. Leaflet ${version} (BSD-2-Clause). */\n` +
    `export const LEAFLET_JS = ${JSON.stringify(js)};\n` +
    `export const LEAFLET_CSS = ${JSON.stringify(css)};\n`,
);
console.log(`leafletAssets.ts generado (Leaflet ${version}, ${Math.round((js.length + css.length) / 1024)} KB)`);
