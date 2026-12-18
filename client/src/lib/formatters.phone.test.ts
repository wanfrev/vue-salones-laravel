import { describe, it, expect } from 'vitest'
import { sanitizePhone } from './formatters'

describe('sanitizePhone', () => {
  it('agrega 58 a números locales venezolanos sin prefijo', () => {
    expect(sanitizePhone('04121234567')).toBe('584121234567')
    expect(sanitizePhone('0414-123-4567')).toBe('584141234567')
    expect(sanitizePhone('4241234567')).toBe('584241234567')
    expect(sanitizePhone('0212 123 4567')).toBe('582121234567')
  })

  it('corrige +580412... (0 extra tras el código de país)', () => {
    expect(sanitizePhone('+5804121234567')).toBe('584121234567')
    expect(sanitizePhone('5804141234567')).toBe('584141234567')
  })

  it('mantiene intactos números que ya tienen código de país', () => {
    expect(sanitizePhone('+58 412 1234567')).toBe('584121234567')
    expect(sanitizePhone('+1 (305) 555-1234')).toBe('13055551234')
    expect(sanitizePhone('+57 300 1234567')).toBe('573001234567')
  })
})
