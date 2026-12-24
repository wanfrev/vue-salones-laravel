export interface QuickClientPrefill {
  fullName: string
  documentId: string
  phone: string
}

export interface QuickClientValidationInput {
  fullName: string
  phone: string
  documentId?: string
}

const DOCUMENT_PREFIX_RE = /^[vejpgVEJPG][-.\s]?\d{4,}$/
const PHONE_CHARS_RE = /^[\d\s+\-()]+$/

export function prefillQuickClientFromQuery(
  query: string,
  fallbackPhone?: string
): QuickClientPrefill {
  const trimmed = query.trim()
  const cleanFallback = fallbackPhone?.trim() ?? ''

  if (!trimmed) {
    return { fullName: '', documentId: '', phone: cleanFallback }
  }

  const digitsOnly = trimmed.replace(/\D/g, '')

  // Explicit Venezuelan/LATAM document prefix (e.g. V-25123456, E-1234567, J-123456789).
  if (DOCUMENT_PREFIX_RE.test(trimmed)) {
    return { fullName: '', documentId: trimmed, phone: cleanFallback }
  }

  if (PHONE_CHARS_RE.test(trimmed) && digitsOnly.length > 0) {
    const startsLikePhone =
      trimmed.startsWith('+') ||
      trimmed.startsWith('04') ||
      trimmed.startsWith('02')

    if (startsLikePhone || digitsOnly.length >= 10) {
      return { fullName: '', documentId: '', phone: trimmed }
    }

    if (digitsOnly.length >= 6 && digitsOnly.length <= 9) {
      return { fullName: '', documentId: trimmed, phone: cleanFallback }
    }
  }

  return { fullName: trimmed, documentId: '', phone: cleanFallback }
}

export function validateQuickClientInput(input: QuickClientValidationInput): string | null {
  if (!input.fullName.trim()) {
    return 'Ingresa el nombre del cliente'
  }
  if (!input.phone.trim()) {
    return 'Ingresa el número de teléfono'
  }
  if (input.documentId && input.documentId.trim().length > 50) {
    return 'La cédula o documento no puede exceder 50 caracteres'
  }
  return null
}
