import { calculateRefundTotals, type RefundLineSelection } from './refundCalc'

export type ExchangeDirection = 'even' | 'customer_pays' | 'store_refunds'

export interface ExchangeNewLine {
  productId: string
  variantId: string | null
  productName: string
  variantName: string | null
  quantity: number
  unitPrice: number
  maxQuantity: number
  taxExempt: boolean
}

export interface ExchangeSummaryInput {
  returnedLines: RefundLineSelection[]
  newLines: ExchangeNewLine[]
  originalSubtotal: number
  originalDiscountAmount: number
  originalTaxAmount: number
  originalTotalAmount: number
  alreadyRefundedAmount: number
  taxEnabled: boolean
  taxRate: number
}

export interface ExchangeSummaryResult {
  returnedSubtotal: number
  returnedDiscountReversed: number
  returnedTaxReversed: number
  returnedTotal: number
  newSubtotal: number
  newTaxRate: number
  newTaxAmount: number
  newTotal: number
  rawDifference: number
  direction: ExchangeDirection
  differenceAmount: number
  hasReturnedItems: boolean
  hasNewItems: boolean
  canProceed: boolean
}

const round2 = (n: number) => Math.round((n + Number.EPSILON) * 100) / 100

/**
 * Mirrors backend `ExchangeService::create` calculations so the modal preview
 * matches the persisted exchange, difference transaction, or difference refund to the cent.
 */
export function calculateExchangeSummary(input: ExchangeSummaryInput): ExchangeSummaryResult {
  const returned = calculateRefundTotals({
    lines: input.returnedLines,
    originalSubtotal: input.originalSubtotal,
    originalDiscountAmount: input.originalDiscountAmount,
    originalTaxAmount: input.originalTaxAmount,
    originalTotalAmount: input.originalTotalAmount,
    alreadyRefundedAmount: input.alreadyRefundedAmount,
  })

  let newSubtotal = 0
  let newTaxableSubtotal = 0
  let hasNewItems = false

  for (const line of input.newLines) {
    const qty = Math.max(0, Number(line.quantity ?? 0))
    if (qty <= 0) continue
    hasNewItems = true
    const lineTotal = round2(qty * Number(line.unitPrice ?? 0))
    newSubtotal += lineTotal
    if (!line.taxExempt) {
      newTaxableSubtotal += lineTotal
    }
  }

  newSubtotal = round2(newSubtotal)
  const effectiveTaxRate = input.taxEnabled && Number(input.taxRate) > 0 ? round2(Number(input.taxRate)) : 0
  const newTaxAmount = effectiveTaxRate > 0 ? round2(newTaxableSubtotal * (effectiveTaxRate / 100)) : 0
  const newTotal = round2(newSubtotal + newTaxAmount)

  const rawDifference = round2(newTotal - returned.totalRefunded)
  let direction: ExchangeDirection = 'even'
  let differenceAmount = 0

  if (Math.abs(rawDifference) >= 0.01) {
    if (rawDifference > 0) {
      direction = 'customer_pays'
      differenceAmount = rawDifference
    } else {
      direction = 'store_refunds'
      differenceAmount = round2(Math.abs(rawDifference))
    }
  }

  return {
    returnedSubtotal: returned.subtotalRefunded,
    returnedDiscountReversed: returned.discountReversed,
    returnedTaxReversed: returned.taxReversed,
    returnedTotal: returned.totalRefunded,
    newSubtotal,
    newTaxRate: effectiveTaxRate,
    newTaxAmount,
    newTotal,
    rawDifference,
    direction,
    differenceAmount,
    hasReturnedItems: returned.hasSelectedItems,
    hasNewItems,
    canProceed: returned.hasSelectedItems && hasNewItems,
  }
}
