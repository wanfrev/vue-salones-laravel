export interface RefundLineSelection {
  productId: string
  variantId: string | null
  quantity: number
  unitPrice: number
  maxQuantity: number
  restock: boolean
}

export interface RefundSummaryInput {
  lines: RefundLineSelection[]
  originalSubtotal: number
  originalDiscountAmount: number
  originalTaxAmount: number
  originalTotalAmount: number
  alreadyRefundedAmount: number
}

export interface RefundSummaryResult {
  subtotalRefunded: number
  discountReversed: number
  taxReversed: number
  totalRefunded: number
  hasSelectedItems: boolean
}

const round2 = (n: number) => Math.round((n + Number.EPSILON) * 100) / 100

/**
 * Mirrors backend `RefundService::create` proportional refund calculation so the
 * modal preview matches the persisted refund to the cent.
 */
export function calculateRefundTotals(input: RefundSummaryInput): RefundSummaryResult {
  let subtotalRefunded = 0
  let hasSelectedItems = false

  for (const line of input.lines) {
    const qty = Math.max(0, Math.min(Number(line.maxQuantity ?? 0), Number(line.quantity ?? 0)))
    if (qty > 0) {
      hasSelectedItems = true
      subtotalRefunded += qty * Number(line.unitPrice ?? 0)
    }
  }

  subtotalRefunded = round2(subtotalRefunded)
  if (!hasSelectedItems || subtotalRefunded <= 0) {
    return {
      subtotalRefunded: 0,
      discountReversed: 0,
      taxReversed: 0,
      totalRefunded: 0,
      hasSelectedItems,
    }
  }

  const origSubtotal = Number(input.originalSubtotal ?? 0)
  const ratio = origSubtotal > 0.0001 ? Math.min(1, subtotalRefunded / origSubtotal) : 0
  const discountReversed = round2(Math.max(0, Number(input.originalDiscountAmount ?? 0)) * ratio)
  const taxReversed = round2(Math.max(0, Number(input.originalTaxAmount ?? 0)) * ratio)
  let totalRefunded = round2(Math.max(0, subtotalRefunded - discountReversed + taxReversed))

  const remainingCap = round2(Math.max(0, Number(input.originalTotalAmount ?? 0) - Number(input.alreadyRefundedAmount ?? 0)))
  if (totalRefunded > remainingCap) {
    totalRefunded = remainingCap
  }

  return {
    subtotalRefunded,
    discountReversed,
    taxReversed,
    totalRefunded,
    hasSelectedItems,
  }
}
