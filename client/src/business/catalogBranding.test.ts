import { describe, expect, it } from 'vitest'
import {
  contrastTextForHex,
  getStoreInitials,
  isValidHexColor,
  normalizeInstagram,
  resolveInitialDarkMode,
} from './catalogBranding'

describe('catalogBranding', () => {
  it('calcula texto de contraste WCAG adecuado sobre colores oscuros y claros', () => {
    expect(contrastTextForHex('#18181b')).toBe('#ffffff')
    expect(contrastTextForHex('#1e3a5f')).toBe('#ffffff')
    expect(contrastTextForHex('#f5e6cc')).toBe('#111827')
    expect(contrastTextForHex('#ffffff')).toBe('#111827')
    expect(contrastTextForHex('invalid')).toBe('#ffffff')
  })

  it('normaliza handles y URLs de Instagram de forma segura', () => {
    expect(normalizeInstagram('@mi_tienda')).toEqual({
      handle: '@mi_tienda',
      url: 'https://instagram.com/mi_tienda',
    })
    expect(normalizeInstagram('https://www.instagram.com/BoutiqueNorte/?hl=es')).toEqual({
      handle: '@BoutiqueNorte',
      url: 'https://instagram.com/BoutiqueNorte',
    })
    expect(normalizeInstagram('   ')).toBeNull()
  })

  it('extrae iniciales limpias para monograma sin logo', () => {
    expect(getStoreInitials('Casa Moda')).toBe('CM')
    expect(getStoreInitials('Repuestos')).toBe('RE')
    expect(getStoreInitials('')).toBe('T')
  })

  it('valida colores hex y resuelve modo claro/oscuro inicial', () => {
    expect(isValidHexColor('#9a4d34')).toBe(true)
    expect(isValidHexColor('#fff')).toBe(false)
    expect(resolveInitialDarkMode('light')).toBe(false)
    expect(resolveInitialDarkMode('dark')).toBe(true)
  })
})
