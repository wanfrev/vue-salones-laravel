import { describe, it, expect } from 'vitest'
import { computeSummaryExpenses } from './finanzasExpenses'

describe('computeSummaryExpenses', () => {
  it('en psicología suma las comisiones cobradas en Gastos aunque no haya pagos manuales en Nómina', () => {
    // Caso real Psicochiquis dic 2026: Ingresos $1,059.44, Gastos op $75, Comisiones cobradas $355.76
    const result = computeSummaryExpenses({
      nicheType: 'psicologia',
      operationalExpenses: 75,
      supplierPayments: 0,
      employeePaymentsMade: [],
      employeeCommissions: 355.76,
    })

    expect(result.commissionsTotal).toBe(355.76)
    expect(result.payrollTotal).toBe(0)
    expect(result.totalExpenses).toBeCloseTo(430.76, 2)
  })

  it('en psicología reemplaza pagos manuales de empleadas de % para no duplicar, pero sí suma pagos de sueldo fijo', () => {
    const result = computeSummaryExpenses({
      nicheType: 'psicologia',
      operationalExpenses: 75,
      supplierPayments: 20,
      employeePaymentsMade: [
        { amount: 120, currency: 'USD', originalAmount: 120, employeePayType: 'percentage' },
        { amount: 50, currency: 'USD', originalAmount: 50, employeePayType: null },
        { amount: 250, currency: 'USD', originalAmount: 250, employeePayType: 'salary' },
      ],
      employeeCommissions: 355.76,
    })

    expect(result.payrollPayments).toHaveLength(1)
    expect(result.payrollTotal).toBe(250)
    expect(result.commissionsTotal).toBe(355.76)
    expect(result.totalExpenses).toBeCloseTo(75 + 20 + 250 + 355.76, 2)
  })

  it('en otros nichos (salón, spa, barbería) mantiene el comportamiento actual sin sumar comisiones causadas', () => {
    const result = computeSummaryExpenses({
      nicheType: 'salon',
      operationalExpenses: 75,
      supplierPayments: 10,
      employeePaymentsMade: [
        { amount: 200, currency: 'USD', originalAmount: 200, employeePayType: 'percentage' },
      ],
      employeeCommissions: 355.76,
    })

    expect(result.commissionsTotal).toBe(0)
    expect(result.payrollTotal).toBe(200)
    expect(result.totalExpenses).toBe(285)
  })
})
