import type { PaymentBreakdownItem } from '../types/pos'

export interface GiftCardBalance {
  id: string
  amount: number
}

export interface GiftCardAllocation {
  id: string
  available: number
  used: number
  remainingAfter: number
}

export interface GiftCardAllocationResult {
  allocations: GiftCardAllocation[]
  totalAvailable: number
  totalUsed: number
  shortfall: number
}

export interface MixedGiftCardValidationResult {
  valid: boolean
  missingCardIndices: number[]
  exceededCardIds: Record<string, { assigned: number; available: number }>
}

const cents = (n: number): number => Math.round(n * 100) / 100

/**
 * Asigna el saldo de una o varias Gift Cards en el orden en que la cajera las seleccionó.
 * Deduplica IDs repetidos y devuelve cuánto se consume de cada tarjeta, cuánto queda
 * disponible tras el cobro y si falta dinero (`shortfall`) para cubrir `totalToCover`.
 */
export function allocateGiftCards(
  selectedIds: string[],
  activeCards: GiftCardBalance[],
  totalToCover: number,
): GiftCardAllocationResult {
  const cardMap = new Map<string, number>()
  for (const card of activeCards) {
    if (card?.id) cardMap.set(card.id, Math.max(0, cents(Number(card.amount) || 0)))
  }

  const seen = new Set<string>()
  const uniqueIds: string[] = []
  for (const rawId of selectedIds) {
    const id = (rawId ?? '').trim()
    if (!id || seen.has(id)) continue
    seen.add(id)
    uniqueIds.push(id)
  }

  const target = Math.max(0, cents(Number(totalToCover) || 0))
  let remaining = target
  let totalAvailable = 0
  let totalUsed = 0
  const allocations: GiftCardAllocation[] = []

  for (const id of uniqueIds) {
    const available = cardMap.get(id)
    if (available === undefined) continue
    const used = remaining > 0 ? cents(Math.min(available, remaining)) : 0
    const remainingAfter = cents(Math.max(0, available - used))

    allocations.push({ id, available, used, remainingAfter })
    totalAvailable = cents(totalAvailable + available)
    totalUsed = cents(totalUsed + used)
    remaining = cents(Math.max(0, remaining - used))
  }

  return {
    allocations,
    totalAvailable,
    totalUsed,
    shortfall: cents(Math.max(0, target - totalUsed)),
  }
}

/**
 * Construye las líneas `payments_breakdown` para el método único `gift_card` usando
 * una o varias tarjetas. Cuando hay varias tarjetas, cada una genera su propia línea
 * con su `gift_card_id` y el monto exacto que se le descuenta.
 */
export function buildGiftCardBreakdown(
  selectedIds: string[],
  activeCards: GiftCardBalance[],
  payableTotal: number,
): PaymentBreakdownItem[] {
  const target = Math.max(0, cents(Number(payableTotal) || 0))
  const result = allocateGiftCards(selectedIds, activeCards, target)

  const items: PaymentBreakdownItem[] = result.allocations
    .filter(a => a.used > 0)
    .map(a => ({
      method: 'gift_card',
      currency: 'USD',
      inputAmount: a.used,
      amount: a.used,
      gift_card_id: a.id,
      giftCardId: a.id,
    }))

  if (items.length > 0) {
    // Si la cajera cobra en modo solo Gift Card pese al aviso de saldo insuficiente,
    // el último ítem absorbe la diferencia para que el desglose sume `payableTotal`.
    // El backend igual limita el saldo de cada tarjeta a 0 y la marca como `redeemed`.
    if (result.shortfall > 0) {
      const last = items[items.length - 1]
      const adjusted = cents(last.amount + result.shortfall)
      items[items.length - 1] = {
        ...last,
        inputAmount: adjusted,
        amount: adjusted,
      }
    }
    return items
  }

  // Fallback de compatibilidad cuando no se provee `activeCards` o no se encuentra la tarjeta.
  const firstId = selectedIds.map(id => (id ?? '').trim()).find(Boolean) ?? null
  return [{
    method: 'gift_card',
    currency: 'USD',
    inputAmount: target,
    amount: target,
    gift_card_id: firstId,
    giftCardId: firstId,
  }]
}

/**
 * Reparte proporcionalmente cada línea de `breakdown` entre las cuotas de un grupo o
 * venta multi-servicio. Lleva el acumulado por línea y asigna el remanente exacto al
 * último integrante para evitar derivas de $0.01 que dejen Gift Cards sin redimir.
 */
export function distributeBreakdownAcrossShares(
  breakdown: PaymentBreakdownItem[],
  shares: number[],
): PaymentBreakdownItem[][] {
  if (shares.length === 0) return []
  if (shares.length === 1) return [breakdown.map(item => ({ ...item }))]

  const totalShares = shares.reduce((sum, s) => sum + (Number(s) || 0), 0)
  const allocatedInput = breakdown.map(() => 0)
  const allocatedAmount = breakdown.map(() => 0)

  return shares.map((share, memberIdx) => {
    const isLast = memberIdx === shares.length - 1
    const ratio = totalShares > 0 ? (Number(share) || 0) / totalShares : 1 / shares.length

    return breakdown.map((item, lineIdx) => {
      const origInput = Number(item.inputAmount) || 0
      const origAmount = Number(item.amount) || 0

      let lineInput: number
      let lineAmount: number
      if (isLast) {
        lineInput = cents(Math.max(0, origInput - allocatedInput[lineIdx]))
        lineAmount = cents(Math.max(0, origAmount - allocatedAmount[lineIdx]))
      } else {
        lineInput = cents(origInput * ratio)
        lineAmount = cents(origAmount * ratio)
        allocatedInput[lineIdx] = cents(allocatedInput[lineIdx] + lineInput)
        allocatedAmount[lineIdx] = cents(allocatedAmount[lineIdx] + lineAmount)
      }

      return {
        ...item,
        inputAmount: lineInput,
        amount: lineAmount,
      }
    })
  })
}

/**
 * Valida las líneas `gift_card` dentro de un pago mixto:
 * - Cada fila `gift_card` debe tener una tarjeta seleccionada.
 * - El total USD asignado a una misma tarjeta entre todas las filas no puede exceder su saldo.
 */
export function validateMixedGiftCardSplits(
  splits: PaymentBreakdownItem[],
  activeCards: GiftCardBalance[],
  exchangeRate: number,
): MixedGiftCardValidationResult {
  const cardMap = new Map<string, number>()
  for (const card of activeCards) {
    if (card?.id) cardMap.set(card.id, Math.max(0, cents(Number(card.amount) || 0)))
  }

  const missingCardIndices: number[] = []
  const assignedByCard = new Map<string, number>()
  const safeRate = exchangeRate > 0 ? exchangeRate : 1

  splits.forEach((split, idx) => {
    if (split.method !== 'gift_card') return
    const gcId = (split.gift_card_id ?? split.giftCardId ?? '').trim()
    if (!gcId) {
      missingCardIndices.push(idx)
      return
    }
    const raw = Number(split.inputAmount) || 0
    const usd = split.currency === 'VES' ? raw / safeRate : raw
    assignedByCard.set(gcId, cents((assignedByCard.get(gcId) ?? 0) + usd))
  })

  const exceededCardIds: Record<string, { assigned: number; available: number }> = {}
  for (const [gcId, assigned] of assignedByCard.entries()) {
    const available = cardMap.get(gcId)
    if (available !== undefined && assigned > available + 0.01) {
      exceededCardIds[gcId] = { assigned, available }
    }
  }

  return {
    valid: missingCardIndices.length === 0 && Object.keys(exceededCardIds).length === 0,
    missingCardIndices,
    exceededCardIds,
  }
}
