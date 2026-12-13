export type RetailDiscountType = 'percent' | 'fixed'

export interface RetailCartLine {
  subtotal: number
  taxExempt?: boolean
}

export interface RetailCheckoutInput {
  items: RetailCartLine[]
  discountType: RetailDiscountType
  discountValue: number
  taxEnabled: boolean
  taxRate: number
  customTotalUsd?: number | null
}

export interface RetailCheckoutResult {
  subtotal: number
  discountType: RetailDiscountType | null
  discountValue: number
  discountAmount: number
  taxRate: number
  taxAmount: number
  total: number
  isManualOverride: boolean
  hasExemptItems: boolean
}

const round2 = (n: number) => Math.round((n + Number.EPSILON) * 100) / 100

/**
 * Pure checkout math for the tienda niche (`retail_only`).
 *
 * - If a manual total override (`customTotalUsd > 0`) is entered, discounts and tax are skipped so the
 *   manual override continues behaving identically to before.
 * - Otherwise, discount (percent or fixed) is capped to `subtotal`, and IVA applies only to non-exempt
 *   items after proportional discount.
 */
export function calculateRetailTotals(input: RetailCheckoutInput): RetailCheckoutResult {
  const subtotal = round2(input.items.reduce((sum, item) => sum + Math.max(0, Number(item.subtotal ?? 0)), 0))
  const hasExemptItems = input.items.some(item => Boolean(item.taxExempt))

  if (input.customTotalUsd != null && input.customTotalUsd > 0) {
    return {
      subtotal,
      discountType: null,
      discountValue: 0,
      discountAmount: 0,
      taxRate: 0,
      taxAmount: 0,
      total: round2(input.customTotalUsd),
      isManualOverride: true,
      hasExemptItems,
    }
  }

  const rawValue = Math.max(0, Number(input.discountValue ?? 0) || 0)
  let discountAmount = 0
  if (rawValue > 0 && subtotal > 0) {
    discountAmount = input.discountType === 'percent'
      ? round2(subtotal * (Math.min(100, rawValue) / 100))
      : round2(Math.min(subtotal, rawValue))
  }
  discountAmount = Math.max(0, Math.min(subtotal, discountAmount))

  const effectiveRate = input.taxEnabled && Number(input.taxRate) > 0 ? Math.min(100, Number(input.taxRate)) : 0
  let taxAmount = 0
  if (effectiveRate > 0 && subtotal > 0) {
    const taxableSubtotal = round2(
      input.items.reduce((sum, item) => sum + (item.taxExempt ? 0 : Math.max(0, Number(item.subtotal ?? 0))), 0),
    )
    const taxableRatio = taxableSubtotal / subtotal
    const taxableNet = Math.max(0, taxableSubtotal - discountAmount * taxableRatio)
    taxAmount = round2(taxableNet * (effectiveRate / 100))
  }

  const total = round2(Math.max(0, subtotal - discountAmount + taxAmount))

  return {
    subtotal,
    discountType: discountAmount > 0 ? input.discountType : null,
    discountValue: discountAmount > 0 ? (input.discountType === 'percent' ? Math.min(100, rawValue) : discountAmount) : 0,
    discountAmount,
    taxRate: effectiveRate,
    taxAmount,
    total,
    isManualOverride: false,
    hasExemptItems,
  }
}
