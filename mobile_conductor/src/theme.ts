/**
 * Identidad visual de la plataforma web "Chiclayo Limpia / Gestión RSU"
 * (public/css/admin/crud-base.css del proyecto Laravel), llevada a la app móvil.
 */
export const colors = {
  // Tokens del panel web (--crud-*)
  primary: '#002448', // --crud-primary (azul marino)
  primaryHover: '#0a416b', // --crud-primary-hover
  primarySoft: '#e8f1f8', // --crud-thead-bg
  accent: '#f4c20d', // --crud-accent (amarillo del subrayado de títulos)
  accentSoft: '#fff6d6',
  focus: '#6fa6d1', // --crud-focus

  // Verde del logo Chiclayo Limpia
  brandGreen: '#2E7D32',
  brandGreenLight: '#66BB6A',

  background: '#f5f8fc', // --crud-surface-muted
  surface: '#ffffff', // --crud-surface
  border: '#e1e5e9', // --crud-border
  text: '#37424f', // --crud-text
  textStrong: '#14233f', // --crud-text-strong
  muted: '#687482', // --crud-text-muted
  disabled: '#a3b1c0',
  white: '#ffffff',

  // Estados (mismas píldoras que "Activo / Inactivo" en el panel)
  successBg: '#dff1e5',
  successText: '#14532d',
  dangerBg: '#f8dede',
  dangerText: '#7f1d1d',
  danger: '#d06565', // --crud-action-delete
  dangerStrong: '#c0392b',
  warningBg: '#fff4d6',
  warningText: '#8a5a00',
  infoBg: '#e8f1f8',
  infoText: '#0a416b',
};

export const radius = { sm: 6, md: 8, lg: 12, pill: 999 };
export const spacing = { xs: 4, sm: 8, md: 12, lg: 16, xl: 24 };

/** Inter, la misma tipografía del panel web. Cargada en src/app/_layout.tsx. */
export const fonts = {
  regular: 'Inter_400Regular',
  medium: 'Inter_500Medium',
  semibold: 'Inter_600SemiBold',
  bold: 'Inter_700Bold',
  extrabold: 'Inter_800ExtraBold',
} as const;
