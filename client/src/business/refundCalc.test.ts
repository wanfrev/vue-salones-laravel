import { describe, it, expect } from 'vitest'
import { calculateRefundTotals } from './refundCalc'

describe('calculateRefundTotals', () => {
  it('reverses proportional discount and IVA on a partial refund', () => {
    // Original: subtotal 100, discount 10 (10%), tax 14.40 (16% on 90) => total 104.40
    // Refund half (50 subtotal): discount reversed = 5, tax reversed = 7.20 => total refunded = 52.20
    const res = calculateRefundTotals({
      lines: [
        { productId: 'p1', variantId: null, quantity: 1, unitPrice: 50, maxQuantity: 2, restock: true },
      ],
      originalSubtotal: 100,
      originalDiscountAmount: 10,
      originalTaxAmount: 14.4,
      originalTotalAmount: 104.4,
      alreadyRefundedAmount: 0,
    })

    expect(res).toEqual({
      subtotalRefunded: 50,
      discountReversed: 5,
      taxReversed: 7.2,
      totalRefunded: 52.2,
      hasSelectedItems: true,
    })
  })

  it('caps totalRefunded at remaining refundable balance on sequential refunds', () => {
    const res = calculateRefundTotals({
      lines: [
        { productId: 'p1', variantId: null, quantity: 1, unitPrice: 60, maxQuantity: 1, restock: false },
      ],
      originalSubtotal: 100,
      originalDiscountAmount: 0,
      originalTaxAmount: 0,
      originalTotalAmount: 100,
      alreadyRefundedAmount: 55,
    })

    expect(res.totalRefunded).toBe(45)
  })
})
