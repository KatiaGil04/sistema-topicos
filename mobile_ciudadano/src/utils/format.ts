const MONTHS_SHORT = ['ENE', 'FEB', 'MAR', 'ABR', 'MAY', 'JUN', 'JUL', 'AGO', 'SEP', 'OCT', 'NOV', 'DIC'];
const MONTHS = [
  'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio',
  'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre',
];
const WEEKDAYS = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];

const pad = (n: number) => String(n).padStart(2, '0');

/** "2026-11-06" en hora local (no UTC: a las 8 p. m. en Lima, UTC ya es el día siguiente). */
export function toLocalDateString(d: Date = new Date()): string {
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
}

/** "2026-11-06" → Date local a medianoche. */
export function parseLocalDate(s: string): Date {
  const [y, m, d] = s.slice(0, 10).split('-').map(Number);
  return new Date(y, m - 1, d);
}

export function isToday(dateStr: string): boolean {
  return dateStr.slice(0, 10) === toLocalDateString();
}

/** Para la tarjeta de fecha: { day: "30", month: "OCT", year: "2026" } */
export function dateBadge(dateStr: string) {
  const d = parseLocalDate(dateStr);
  return { day: pad(d.getDate()), month: MONTHS_SHORT[d.getMonth()], year: String(d.getFullYear()) };
}

/** "Viernes, 6 de noviembre de 2026" */
export function longDate(dateStr: string): string {
  const d = parseLocalDate(dateStr);
  return `${WEEKDAYS[d.getDay()]}, ${d.getDate()} de ${MONTHS[d.getMonth()]} de ${d.getFullYear()}`;
}

/** ISO → "27/10/2026" */
export function shortDate(iso: string): string {
  const d = new Date(iso);
  return `${pad(d.getDate())}/${pad(d.getMonth() + 1)}/${d.getFullYear()}`;
}

/** ISO → "06:05" */
export function timeOf(iso: string): string {
  const d = new Date(iso);
  return `${pad(d.getHours())}:${pad(d.getMinutes())}`;
}

/** ISO → "30/10/2026 - 06:15" */
export function dateTime(iso: string): string {
  return `${shortDate(iso)} - ${timeOf(iso)}`;
}

/** milisegundos → "00:12:34" */
export function elapsed(ms: number): string {
  const total = Math.max(0, Math.floor(ms / 1000));
  return `${pad(Math.floor(total / 3600))}:${pad(Math.floor((total % 3600) / 60))}:${pad(total % 60)}`;
}

export function coords(lat: number, lng: number): string {
  return `${lat.toFixed(4)}, ${lng.toFixed(4)}`;
}

export function shiftLabel(shift: { name: string; start_time: string; end_time: string }): string {
  return `${shift.name} (${shift.start_time} - ${shift.end_time})`;
}

const MONTH_NAMES = MONTHS.map((m) => m[0].toUpperCase() + m.slice(1));

/** "2026-11" → "Noviembre 2026" */
export function monthLabel(month: string): string {
  const [y, m] = month.split('-').map(Number);
  return `${MONTH_NAMES[m - 1]} ${y}`;
}

/** Suma meses a "2026-11" → "2026-12" */
export function addMonths(month: string, delta: number): string {
  const [y, m] = month.split('-').map(Number);
  const d = new Date(y, m - 1 + delta, 1);
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}`;
}

export function currentMonth(): string {
  return toLocalDateString().slice(0, 7);
}

/** "2026-10-30" → "Sábado, 30/10/2026" */
export function weekdayDate(dateStr: string): string {
  const d = parseLocalDate(dateStr);
  return `${WEEKDAYS[d.getDay()]}, ${pad(d.getDate())}/${pad(d.getMonth() + 1)}/${d.getFullYear()}`;
}

/** "2026-10-30" → "30/10/2026" */
export function dmy(dateStr: string): string {
  const d = parseLocalDate(dateStr);
  return `${pad(d.getDate())}/${pad(d.getMonth() + 1)}/${d.getFullYear()}`;
}
