import { formatMethod } from '../lib/formatters'

export interface PayrollMethodOption {
  value: string
  label: string
}

export const PAYROLL_SINGLE_METHODS: readonly PayrollMethodOption[] = [
  { value: 'cash', label: 'Efectivo' },
  { value: 'card', label: 'Tarjeta' },
  { value: 'transfer', label: 'Transferencia' },
  { value: 'zelle', label: 'Zelle' },
  { value: 'binance', label: 'Binance' },
  { value: 'pago_movil', label: 'Pago Móvil' },
] as const

export const PAYROLL_PAYMENT_METHODS: readonly PayrollMethodOption[] = [
  ...PAYROLL_SINGLE_METHODS,
  { value: 'mixed', label: 'Mixto' },
] as const

export interface PayrollPaymentSplitInput {
  method: string
  currency: 'USD' | 'VES'
  amount: number
}

export interface PayrollPaymentBreakdownItem {
  method: string
  currency: 'USD' | 'VES'
  input_amount: number
  amount: number
  exchange_rate_used: number
}

export function defaultPayrollMixedSplits(): PayrollPaymentSplitInput[] {
  return [
    { method: 'cash', currency: 'USD', amount: 0 },
    { method: 'pago_movil', currency: 'VES', amount: 0 },
  ]
}

const round2 = (n: number) => Math.round(n * 100) / 100

export function buildPayrollMixedBreakdown(
  splits: PayrollPaymentSplitInput[],
  exchangeRate: number,
): {
  items: PayrollPaymentBreakdownItem[]
  totalUsd: number
  totalVes: number
  usdPart: number
  vesPart: number
} {
  const safeRate = exchangeRate > 0 ? exchangeRate : 1
  const items: PayrollPaymentBreakdownItem[] = []
  let totalUsd = 0
  let totalVes = 0
  let usdPart = 0
  let vesPart = 0

  for (const s of splits) {
    const input = Number(s.amount ?? 0)
    if (!Number.isFinite(input) || input <= 0) continue

    if (s.currency === 'VES') {
      const usdEq = round2(input / safeRate)
      items.push({
        method: s.method || 'pago_movil',
        currency: 'VES',
        input_amount: round2(input),
        amount: usdEq,
        exchange_rate_used: safeRate,
      })
      totalUsd += usdEq
      totalVes += input
      vesPart += input
    } else {
      const usdAmt = round2(input)
      items.push({
        method: s.method || 'cash',
        currency: 'USD',
        input_amount: usdAmt,
        amount: usdAmt,
        exchange_rate_used: 1,
      })
      totalUsd += usdAmt
      usdPart += usdAmt
    }
  }

  return {
    items,
    totalUsd: round2(totalUsd),
    totalVes: round2(totalVes),
    usdPart: round2(usdPart),
    vesPart: round2(vesPart),
  }
}

export function validatePayrollMixedSplits(
  splits: PayrollPaymentSplitInput[],
  exchangeRate: number,
): string | null {
  const valid = splits.filter(s => Number(s.amount ?? 0) > 0)
  if (valid.length < 2) {
    return 'Un pago mixto requiere al menos 2 partes con monto mayor a 0.'
  }
  const hasInvalidMethod = valid.some(s => !s.method || s.method === 'mixed')
  if (hasInvalidMethod) {
    return 'Selecciona un método válido en cada parte del pago mixto.'
  }
  const hasVes = valid.some(s => s.currency === 'VES')
  if (hasVes && (!Number.isFinite(exchangeRate) || exchangeRate <= 0)) {
    return 'Se requiere una tasa de cambio válida para pagos en Bs.'
  }
  return null
}

function formatVesCompact(value: number): string {
  return `Bs ${value.toLocaleString('es-VE', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`
}

export function formatPayrollBreakdownSummary(items?: PayrollPaymentBreakdownItem[] | null): string {
  if (!items || items.length === 0) return ''
  return items
    .map(item => {
      const label = formatMethod(item.method)
      const val = item.currency === 'VES'
        ? formatVesCompact(Number(item.input_amount ?? 0))
        : `$${Number(item.input_amount ?? item.amount ?? 0).toFixed(2)}`
      return `${label} ${val}`
    })
    .join(' + ')
}

export function accumulatePayrollCurrencyTotals(
  payments: Array<{
    currency?: string
    amount: number
    originalAmount: number
    paymentsBreakdown?: PayrollPaymentBreakdownItem[] | null
  }>,
): { usd: number; ves: number } {
  let usd = 0
  let ves = 0

  for (const p of payments) {
    if (p.paymentsBreakdown && p.paymentsBreakdown.length > 0) {
      for (const item of p.paymentsBreakdown) {
        if (item.currency === 'VES') {
          ves += Number(item.input_amount ?? 0)
        } else {
          const amt = Number(item.amount ?? 0) > 0 ? Number(item.amount) : Number(item.input_amount ?? 0)
          usd += amt
        }
      }
    } else if (p.currency === 'VES') {
      ves += Number(p.originalAmount ?? 0)
    } else {
      usd += Number(p.amount ?? 0)
    }
  }

  return { usd, ves }
}
