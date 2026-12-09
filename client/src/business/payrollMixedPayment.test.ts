import { describe, it, expect } from 'vitest'
import {
  PAYROLL_PAYMENT_METHODS,
  PAYROLL_SINGLE_METHODS,
  accumulatePayrollCurrencyTotals,
  buildPayrollMixedBreakdown,
  defaultPayrollMixedSplits,
  formatPayrollBreakdownSummary,
  validatePayrollMixedSplits,
} from './payrollMixedPayment'

describe('payrollMixedPayment', () => {
  it('includes binance and mixed in payroll methods, and excludes mixed from individual split methods', () => {
    expect(PAYROLL_PAYMENT_METHODS.some(m => m.value === 'binance')).toBe(true)
    expect(PAYROLL_PAYMENT_METHODS.some(m => m.value === 'mixed')).toBe(true)
    expect(PAYROLL_SINGLE_METHODS.some(m => m.value === 'binance')).toBe(true)
    expect(PAYROLL_SINGLE_METHODS.some(m => m.value === 'mixed')).toBe(false)
  })

  it('builds mixed breakdown across USD and VES splits accurately', () => {
    const res = buildPayrollMixedBreakdown(
      [
        { method: 'binance', currency: 'USD', amount: 40 },
        { method: 'pago_movil', currency: 'VES', amount: 2500 },
      ],
      100,
    )

    expect(res.totalUsd).toBe(65)
    expect(res.usdPart).toBe(40)
    expect(res.vesPart).toBe(2500)
    expect(res.items).toEqual([
      { method: 'binance', currency: 'USD', input_amount: 40, amount: 40, exchange_rate_used: 1 },
      { method: 'pago_movil', currency: 'VES', input_amount: 2500, amount: 25, exchange_rate_used: 100 },
    ])
  })

  it('validates mixed splits require at least two positive parts and valid rate for VES', () => {
    expect(validatePayrollMixedSplits(defaultPayrollMixedSplits(), 100)).toContain('al menos 2 partes')
    expect(validatePayrollMixedSplits([{ method: 'binance', currency: 'USD', amount: 50 }], 100)).toContain('al menos 2 partes')
    expect(
      validatePayrollMixedSplits(
        [
          { method: 'binance', currency: 'USD', amount: 50 },
          { method: 'pago_movil', currency: 'VES', amount: 500 },
        ],
        0,
      ),
    ).toContain('tasa de cambio')
    expect(
      validatePayrollMixedSplits(
        [
          { method: 'binance', currency: 'USD', amount: 50 },
          { method: 'pago_movil', currency: 'VES', amount: 500 },
        ],
        100,
      ),
    ).toBeNull()
  })

  it('formats mixed breakdown summary readably', () => {
    const summary = formatPayrollBreakdownSummary([
      { method: 'cash', currency: 'USD', input_amount: 30, amount: 30, exchange_rate_used: 1 },
      { method: 'binance', currency: 'USD', input_amount: 20, amount: 20, exchange_rate_used: 1 },
    ])
    expect(summary).toBe('Efectivo ($) $30.00 + Binance $20.00')
  })

  it('splits mixed payroll payments into USD and VES totals for expense breakdown', () => {
    const totals = accumulatePayrollCurrencyTotals([
      {
        currency: 'USD',
        amount: 65,
        originalAmount: 65,
        paymentsBreakdown: [
          { method: 'binance', currency: 'USD', input_amount: 40, amount: 40, exchange_rate_used: 1 },
          { method: 'pago_movil', currency: 'VES', input_amount: 2500, amount: 25, exchange_rate_used: 100 },
        ],
      },
      { currency: 'USD', amount: 30, originalAmount: 30, paymentsBreakdown: null },
      { currency: 'VES', amount: 10, originalAmount: 1000, paymentsBreakdown: null },
    ])

    expect(totals.usd).toBe(70)
    expect(totals.ves).toBe(3500)
  })
})
