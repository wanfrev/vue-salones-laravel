import { describe, it, expect } from 'vitest'
import { calculateRetailTotals } from './retailCheckout'

describe('calculateRetailTotals', () => {
  it('computes percent discount and IVA on discounted subtotal', () => {
    const res = calculateRetailTotals({
      items: [{ subtotal: 100 }],
      discountType: 'percent',
      discountValue: 10,
      taxEnabled: true,
      taxRate: 16,
    })

    expect(res).toMatchObject({
      subtotal: 100,
      discountType: 'percent',
      discountValue: 10,
      discountAmount: 10,
      taxRate: 16,
      taxAmount: 14.4,
      total: 104.4,
      isManualOverride: false,
    })
  })

  it('caps fixed discount to subtotal and never goes negative', () => {
    const res = calculateRetailTotals({
      items: [{ subtotal: 50 }],
      discountType: 'fixed',
      discountValue: 80,
      taxEnabled: true,
      taxRate: 16,
    })

    expect(res.discountAmount).toBe(50)
    expect(res.taxAmount).toBe(0)
    expect(res.total).toBe(0)
  })

  it('excludes tax-exempt products from IVA calculation after proportional discount', () => {
    const res = calculateRetailTotals({
      items: [
        { subtotal: 60, taxExempt: false },
        { subtotal: 40, taxExempt: true },
      ],
      discountType: 'fixed',
      discountValue: 10,
      taxEnabled: true,
      taxRate: 16,
    })

    // 60 taxable - (10 * 0.6) = 54 taxable net; 54 * 16% = 8.64
    expect(res.subtotal).toBe(100)
    expect(res.discountAmount).toBe(10)
    expect(res.taxAmount).toBe(8.64)
    expect(res.total).toBe(98.64)
    expect(res.hasExemptItems).toBe(true)
  })

  it('preserves manual customTotalUsd override without applying discount or tax', () => {
    const res = calculateRetailTotals({
      items: [{ subtotal: 100 }],
      discountType: 'percent',
      discountValue: 20,
      taxEnabled: true,
      taxRate: 16,
      customTotalUsd: 75,
    })

    expect(res).toMatchObject({
      subtotal: 100,
      discountType: null,
      discountValue: 0,
      discountAmount: 0,
      taxRate: 0,
      taxAmount: 0,
      total: 75,
      isManualOverride: true,
    })
  })
})
