import { describe, expect, it } from 'vitest'
import { prefillQuickClientFromQuery, validateQuickClientInput } from './posQuickClient'

describe('prefillQuickClientFromQuery', () => {
  it('returns empty name and document with fallback phone for empty query', () => {
    expect(prefillQuickClientFromQuery('', '04121234567')).toEqual({
      fullName: '',
      documentId: '',
      phone: '04121234567',
    })
  })

  it('detects regular client name', () => {
    expect(prefillQuickClientFromQuery('María Pérez', '04121234567')).toEqual({
      fullName: 'María Pérez',
      documentId: '',
      phone: '04121234567',
    })
  })

  it('detects prefixed document IDs', () => {
    expect(prefillQuickClientFromQuery('V-25123456', '04121234567')).toEqual({
      fullName: '',
      documentId: 'V-25123456',
      phone: '04121234567',
    })
    expect(prefillQuickClientFromQuery('E-1234567')).toEqual({
      fullName: '',
      documentId: 'E-1234567',
      phone: '',
    })
  })

  it('detects numeric document IDs (6-9 digits not starting like a phone)', () => {
    expect(prefillQuickClientFromQuery('25123456', '04129999999')).toEqual({
      fullName: '',
      documentId: '25123456',
      phone: '04129999999',
    })
  })

  it('detects Venezuelan and international phone numbers', () => {
    expect(prefillQuickClientFromQuery('04121234567')).toEqual({
      fullName: '',
      documentId: '',
      phone: '04121234567',
    })
    expect(prefillQuickClientFromQuery('+584121234567')).toEqual({
      fullName: '',
      documentId: '',
      phone: '+584121234567',
    })
    expect(prefillQuickClientFromQuery('0414-555-1234')).toEqual({
      fullName: '',
      documentId: '',
      phone: '0414-555-1234',
    })
    expect(prefillQuickClientFromQuery('+13055551234')).toEqual({
      fullName: '',
      documentId: '',
      phone: '+13055551234',
    })
  })
})

describe('validateQuickClientInput', () => {
  it('requires full name', () => {
    expect(validateQuickClientInput({ fullName: '  ', phone: '04121234567' }))
      .toBe('Ingresa el nombre del cliente')
  })

  it('requires phone', () => {
    expect(validateQuickClientInput({ fullName: 'María Pérez', phone: '' }))
      .toBe('Ingresa el número de teléfono')
  })

  it('rejects document IDs longer than 50 characters', () => {
    expect(validateQuickClientInput({
      fullName: 'María Pérez',
      phone: '04121234567',
      documentId: 'V'.repeat(51),
    })).toBe('La cédula o documento no puede exceder 50 caracteres')
  })

  it('accepts valid input with and without document ID', () => {
    expect(validateQuickClientInput({ fullName: 'María Pérez', phone: '04121234567' })).toBeNull()
    expect(validateQuickClientInput({ fullName: 'María Pérez', phone: '04121234567', documentId: 'V-25123456' })).toBeNull()
  })
})
