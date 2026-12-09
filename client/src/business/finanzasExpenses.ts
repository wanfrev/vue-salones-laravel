import type { PayrollPaymentBreakdownItem } from './payrollMixedPayment'

export interface SummaryEmployeePayment {
  amount: number
  currency: 'USD' | 'VES'
  originalAmount: number
  employeePayType?: string | null
  paymentsBreakdown?: PayrollPaymentBreakdownItem[] | null
}

export interface SummaryExpenseResult {
  /** Manual payroll payments that count toward Gastos (excludes % employees in psicología). */
  payrollPayments: SummaryEmployeePayment[]
  /** Sum of included manual payroll payments in USD. */
  payrollTotal: number
  /** Accrued employee % commissions included in Gastos (only in psicología). */
  commissionsTotal: number
  /** Total Gastos = operational + supplier + payrollTotal + commissionsTotal. */
  totalExpenses: number
}

/**
 * Pure expense aggregation for Finanzas -> Resumen.
 *
 * In `psicologia`, specialists earn a % per collected session without recording manual
 * payroll payouts in `employee_payments`. To reflect true expenses and net profit without
 * double-counting:
 *   - Accrued `%` commissions from collected transactions are included directly in Gastos.
 *   - Manual payroll payouts (`employee_payments` type='payment') are only summed for
 *     non-percentage staff (e.g., fixed base salary), replacing manual payouts for `%` staff.
 *
 * All other niches keep the existing cash-payout behavior unchanged.
 */
export function computeSummaryExpenses(params: {
  nicheType: string | null | undefined
  operationalExpenses: number
  supplierPayments: number
  employeePaymentsMade: SummaryEmployeePayment[]
  employeeCommissions: number
}): SummaryExpenseResult {
  const isPsychology = params.nicheType === 'psicologia'

  const payrollPayments = isPsychology
    ? params.employeePaymentsMade.filter(p => (p.employeePayType ?? 'percentage') !== 'percentage')
    : params.employeePaymentsMade

  const payrollTotal = payrollPayments.reduce((sum, p) => sum + Number(p.amount ?? 0), 0)
  const commissionsTotal = isPsychology ? Math.max(0, Number(params.employeeCommissions ?? 0)) : 0
  const totalExpenses =
    Number(params.operationalExpenses ?? 0) +
    Number(params.supplierPayments ?? 0) +
    payrollTotal +
    commissionsTotal

  return {
    payrollPayments,
    payrollTotal,
    commissionsTotal,
    totalExpenses,
  }
}
