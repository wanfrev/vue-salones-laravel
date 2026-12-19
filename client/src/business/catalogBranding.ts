export type CatalogThemeMode = 'light' | 'dark' | 'auto'
export type CatalogLayoutMode = 'grid' | 'list'

export const DEFAULT_BRAND_COLOR = '#18181b'

export const BRAND_COLOR_PRESETS: ReadonlyArray<{ label: string; hex: string }> = [
  { label: 'Carbón', hex: '#18181b' },
  { label: 'Terracota', hex: '#9a4d34' },
  { label: 'Azul marino', hex: '#1e3a5f' },
  { label: 'Borgoña', hex: '#6d283b' },
  { label: 'Bosque', hex: '#2d5a43' },
  { label: 'Oliva', hex: '#5c5742' },
  { label: 'Ciruela', hex: '#4c355b' },
  { label: 'Rosa antiguo', hex: '#9d5b68' },
]

export function isValidHexColor(hex?: string | null): hex is string {
  return Boolean(hex && /^#[0-9a-fA-F]{6}$/.test(hex.trim()))
}

/**
 * Returns '#111827' or '#ffffff' depending on WCAG relative luminance so
 * text placed on top of any store-chosen brand color remains readable.
 */
export function contrastTextForHex(hex?: string | null): '#ffffff' | '#111827' {
  const clean = isValidHexColor(hex) ? hex.trim().slice(1) : DEFAULT_BRAND_COLOR.slice(1)
  const r = parseInt(clean.slice(0, 2), 16) / 255
  const g = parseInt(clean.slice(2, 4), 16) / 255
  const b = parseInt(clean.slice(4, 6), 16) / 255

  const toLinear = (c: number) => (c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4)
  const luminance = 0.2126 * toLinear(r) + 0.7152 * toLinear(g) + 0.0722 * toLinear(b)
  return luminance > 0.42 ? '#111827' : '#ffffff'
}

export function normalizeInstagram(raw?: string | null): { url: string; handle: string } | null {
  const trimmed = (raw ?? '').trim()
  if (!trimmed) return null

  const stripped = trimmed
    .replace(/^https?:\/\/(www\.)?instagram\.com\//i, '')
    .replace(/^@+/, '')
    .replace(/\/.*$/, '')
    .replace(/\?.*$/, '')
    .trim()

  if (!stripped) return null
  return {
    handle: `@${stripped}`,
    url: `https://instagram.com/${encodeURIComponent(stripped)}`,
  }
}

export function getStoreInitials(name?: string | null): string {
  const words = (name ?? '').trim().split(/\s+/).filter(Boolean)
  if (words.length === 0) return 'T'
  if (words.length === 1) return words[0]!.slice(0, 2).toUpperCase()
  return `${words[0]![0] ?? ''}${words[1]![0] ?? ''}`.toUpperCase()
}

export function resolveInitialDarkMode(mode?: CatalogThemeMode | null): boolean {
  if (mode === 'dark') return true
  if (mode === 'light') return false
  if (typeof window !== 'undefined' && typeof window.matchMedia === 'function') {
    return window.matchMedia('(prefers-color-scheme: dark)').matches
  }
  return false
}
