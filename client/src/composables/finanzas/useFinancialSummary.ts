import { computed, ref } from 'vue'
import { useQuery, useQueryClient, useMutation, keepPreviousData } from '@tanstack/vue-query'
import { useNotification } from '../common/useNotification'
import { apiRequest } from '../../lib/api'
import { useBusinessStore } from '../../store/business'
import { hasRetailModule } from '../../config/niches'
import { translateError } from '../../lib/errors'
import { toYmd, resolvePeriod } from '../../lib/periodUtils'
import { formatMethod, formatDate } from '../../lib/formatters'
import { collectedAmount, isUncollectedSplit } from '../../lib/uncollected'
import { distributeGroupPayment } from '../../business/paymentDistribution'
import { useBanks } from './useBanks'
import type { PaymentBreakdownItem } from '../../types/pos'
import type { PaymentMethod } from '../../types/database'

const BANK_METHODS = ['pago_movil', 'transfer', 'punto_venta']

export type UnifiedTransaction = {
  id: string
  date: string
  description: string
  employee?: string
  method: string
  amount: number
  type: 'ingreso' | 'nomina' | 'gasto'
  exchangeRateUsed?: number
  breakdownLabel?: string
  source: string
  sourceLabel: string
  _currency?: 'USD' | 'VES'
  _originalAmount?: number
  notes?: string | null
  tipAmount?: number
  receiptCode?: string
}

export type TransactionRow = {
  id: string
  appointmentId: string | null
  date: string
  client: string
  employee: string
  service: string
  method: string
  rawMethod: PaymentMethod
  amount: number
  exchangeRateUsed: number
  breakdownLabel: string
  breakdown: PaymentBreakdownItem[] | null
  primaryCurrency: 'USD' | 'VES'
  primaryAmount: number
  notes?: string | null
  tipAmount?: number
  transactionIds?: string[]
  groupSubTransactions?: Array<{ id: string; amount: number; tipAmount: number }>
  receiptCode?: string
  employeePercentage?: number
}

export type ProductSaleDetail = {
  id: string
  date: string
  product: string
  clientName?: string
  employeeName?: string
  quantity: number
  unitPrice: number
  total: number
  currency: 'USD' | 'VES'
  exchangeRateUsed: number
  originalAmount: number
  isAppointmentSale: boolean
  paymentMethod: string
  breakdown?: PaymentBreakdownItem[] | null
  referenceId?: string | null
}

export type ProductSaleInvoice = {
  id: string
  date: string
  clientName?: string
  employeeName?: string
  total: number
  currency: 'USD' | 'VES'
  exchangeRateUsed: number
  originalAmount: number
  paymentMethod: string
  breakdown?: PaymentBreakdownItem[] | null
  items: Array<{
    id: string
    product: string
    quantity: number
    unitPrice: number
    total: number
    notes?: string | null
  }>
  totalQuantity: number
  receiptCode?: string
  isAppointmentSale?: boolean
}

export type PaymentRow = {
  id: string
  employee: string
  client: string
  service: string
  amount: number
  percentage: number
  earnings: number
  tipAmount: number
}

export type EmployeeEarningSummary = {
  employeeId: string
  employeeName: string
  payType: string
  payPercentage: number
  baseSalary: number
  commissionTotal: number
  totalEarned: number
}

export type ServiceRevenue = { name: string; amount: number; percentage: number }
export type ChartBar = { label: string; income: number; expense: number }

function formatBreakdownLabel(breakdown: PaymentBreakdownItem[] | null | undefined): string {
  if (!breakdown || !Array.isArray(breakdown) || breakdown.length <= 1) return ''
  return breakdown
    .map((p) => {
      const methodLabel = formatMethod(p.method) + (p.bank_name ? ` (${p.bank_name})` : '')
      const amt = p.currency === 'VES'
        ? `${new Intl.NumberFormat('es-VE', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(p.inputAmount)} Bs`
        : `$${p.inputAmount.toFixed(2)}`
      return `${methodLabel} ${amt}`
    })
    .join(' / ')
}

function sumVESBreakdown(breakdown: PaymentBreakdownItem[] | null | undefined): number {
  if (!breakdown || !Array.isArray(breakdown)) return 0
  return breakdown.filter(b => b.currency === 'VES').reduce((s, b) => s + Number(b.inputAmount ?? 0), 0)
}

function extractClientFromNotes(notes: string | null | undefined): string | null {
  if (!notes) return null
  const match = notes.match(/^Venta directa — (.+)$/)
  if (match && match[1] && match[1] !== 'Mostrador') return match[1]
  return null
}

function useFinancialSummary(
  businessId: import('vue').Ref<string | null>,
  selectedPeriod: import('vue').Ref<'day' | 'custom' | 'week' | 'month' | 'quarter' | 'year'>,
  expenses: import('vue').Ref<{ date: string; amount: number }[]>,
  selectedMonth?: import('vue').Ref<string>,
  customTo?: import('vue').Ref<string>,
) {
  const queryClient = useQueryClient()
  const businessStore = useBusinessStore()
  const branchId = computed(() => businessStore.currentBranchId)
  const { banks } = useBanks()
  const isBankMethod = (method: string) => BANK_METHODS.includes(method)
  const bankName = (bankId: string | null | undefined) => banks.value.find(b => b.id === bankId)?.name ?? null
  const periodConfig = computed(() => resolvePeriod(selectedPeriod.value, selectedMonth?.value, customTo?.value))
  // ── Summary + KPIs ──
  const summaryQueryKey = computed(() => [
    'finanzas-summary', businessId.value, selectedPeriod.value,
    selectedMonth?.value ?? null, customTo?.value ?? null, branchId.value,
  ] as const)

  const { data: summaryData, isLoading: isSummaryLoading } = useQuery({
    queryKey: summaryQueryKey,
    queryFn: async () => {
      const cfg = periodConfig.value
      const params = new URLSearchParams({
        start: toYmd(cfg.start) + 'T00:00:00',
        end: toYmd(cfg.end) + 'T23:59:59',
      })
      if (branchId.value) params.set('branch_id', branchId.value)
      return await apiRequest<{ buckets: any[]; kpis: any }>('GET', `/finanzas/summary?${params.toString()}`)
    },
    enabled: computed(() => !!businessId.value),
    placeholderData: keepPreviousData,
    staleTime: 15000,
  })

  const summaryBuckets = computed(() => summaryData.value?.buckets ?? [])
  const kpis = computed(() => summaryData.value?.kpis ?? {})

  const incomeTotal = computed(() => {
    const fromKpi = Number(kpis.value.total_income ?? 0)
    if (fromKpi > 0) return fromKpi
    return (allTransactionsRaw.value ?? []).reduce((sum, tx) => sum + (Number(tx.amount) || 0), 0)
  })
  const localIncomeTotal = computed(() => kpis.value.local_income ?? 0)
  const employeeCommissionsTotal = computed(() => {
    const fromKpi = Number(kpis.value.employee_commissions)
    if (Number.isFinite(fromKpi)) return fromKpi
    const inc = Number(kpis.value.total_income ?? 0)
    const loc = Number(kpis.value.local_income ?? 0)
    return Number.isFinite(inc - loc) ? Math.max(0, Math.round((inc - loc) * 100) / 100) : 0
  })
  const employeePaymentsTotal = computed(() => kpis.value.total_employee_payments ?? 0)
  const consumptionsTotal = computed(() => kpis.value.total_consumptions ?? 0)
  const cogsTotal = computed(() => kpis.value.total_cogs ?? 0)
  const profitTotal = computed(() => kpis.value.profit ?? (incomeTotal.value - (employeePaymentsTotal.value + consumptionsTotal.value + Number(kpis.value.operational_expenses ?? 0) + Number(kpis.value.total_supplier_payments ?? 0))))
  const netProfitTotal = computed(() => kpis.value.net_profit ?? (profitTotal.value - cogsTotal.value))
  const tipsTotal = computed(() => kpis.value.tips ?? 0)
  const vesIncomeTotal = computed(() => {
    let total = 0
    for (const tx of (transactionsData.value ?? [])) {
      if (tx.method === 'credito' || tx.method === 'cortesia') continue
      const breakdown = tx.payments_breakdown as PaymentBreakdownItem[] | null
      const exchangeRateUsed = Number(tx.exchange_rate_used ?? 1)
      const amount = collectedAmount(tx)
      if (breakdown && breakdown.length > 0) {
        for (const item of breakdown) {
          if (isUncollectedSplit(item)) continue
          if (item.currency === 'VES') {
            total += item.inputAmount
          } else {
            total += item.amount * exchangeRateUsed
          }
        }
      } else {
        total += amount * exchangeRateUsed
      }
    }
    return total
  })

  // ── Transactions (Cobros) ──
  const transactionsQueryKey = computed(() => [
    'finanzas-transactions', businessId.value, selectedPeriod.value,
    selectedMonth?.value ?? null, customTo?.value ?? null, branchId.value,
  ] as const)

  const { data: transactionsData, isLoading: isTxLoading } = useQuery({
    queryKey: transactionsQueryKey,
    queryFn: async () => {
      const cfg = periodConfig.value
      const params = new URLSearchParams({
        start: toYmd(cfg.start) + 'T00:00:00',
        end: toYmd(cfg.end) + 'T23:59:59',
      })
      if (branchId.value) params.set('branch_id', branchId.value)
      return await apiRequest<any[]>('GET', `/finanzas/transactions?${params.toString()}`)
    },
    enabled: computed(() => !!businessId.value),
    placeholderData: keepPreviousData,
    staleTime: 15000,
  })

  const allTransactionsRaw = computed<TransactionRow[]>(() => {
    const raw = (transactionsData.value ?? []).map((tx: any) => {
      const breakdown = tx.payments_breakdown as PaymentBreakdownItem[] | null
      const firstBreakdown = breakdown?.[0]
      const isVES = firstBreakdown?.currency === 'VES'
      const method = breakdown && breakdown.length > 0 ? breakdown[0].method : tx.method
      const bankName = breakdown && breakdown.length === 1 ? breakdown[0].bank_name : null
      const breakdownLabel = formatBreakdownLabel(breakdown)
      const sumVES = sumVESBreakdown(breakdown)
      const tip = Number(tx.tip_amount ?? 0)
      const breakdownUSD = breakdown ? breakdown.reduce((s, b) => s + (isUncollectedSplit(b) ? 0 : Number(b.amount ?? 0)), 0) : 0
      const serviceAmt = collectedAmount(tx) || breakdownUSD

      const clientFromNotes = extractClientFromNotes(tx.notes)
      const client = tx.client_name ?? clientFromNotes ?? 'Venta directa'

      return {
        id: tx.id,
        appointmentId: tx.appointment_id,
        groupId: tx.group_id ?? null,
        date: formatDate(tx.paid_at),
        client,
        employee: tx.employee_name ?? '—',
        service: tx.service_name ?? 'Producto',
        method: breakdownLabel || formatMethod(method) + (bankName ? ` (${bankName})` : ''),
        rawMethod: method as PaymentMethod,
        amount: serviceAmt,
        exchangeRateUsed: Number(tx.exchange_rate_used ?? 1),
        breakdownLabel,
        breakdown,
        primaryCurrency: (isVES ? 'VES' : 'USD') as 'USD' | 'VES',
        primaryAmount: isVES && sumVES > 0 ? sumVES : serviceAmt,
        notes: tx.notes ?? null,
        tipAmount: tip,
        transactionIds: [tx.id],
        receiptCode: tx.receipt_code ?? undefined,
        employeePercentage: Number(tx.employee_percentage ?? 0),
      }
    })

    // Group by group_id (appointments with same group_id are merged into one row) — excepto una
    // transaccion 'credito': es la venta original, distinta del abono que la cobra despues (ambos
    // comparten appointmentId desde que el abono lo hereda -- ver CreditController::pay()).
    // Agruparlas sumaria su monto contra el del abono real, duplicando el "cobro" visualmente.
    const groupKey = (row: TransactionRow) =>
      row.rawMethod === 'credito' ? row.id : ((row as any).groupId ?? row.appointmentId ?? row.id)
    const visitKeyOf = (row: TransactionRow) =>
      (row as any).groupId ?? row.appointmentId ?? row.id
    const txIdsByVisit = new Map<string, string[]>()
    for (const row of raw) {
      const vKey = visitKeyOf(row)
      const list = txIdsByVisit.get(vKey)
      if (list) {
        for (const id of row.transactionIds ?? [row.id]) {
          if (!list.includes(id)) list.push(id)
        }
      } else {
        txIdsByVisit.set(vKey, [...(row.transactionIds ?? [row.id])])
      }
    }

    const groupMap = new Map<string, TransactionRow & { employees: string[]; services: string[]; transactionIds: string[]; rawRows: TransactionRow[] }>()

    for (const row of raw) {
      const key = groupKey(row)
      if (groupMap.has(key)) {
        const existing = groupMap.get(key)!
        existing.amount += row.amount
        existing.tipAmount = (existing.tipAmount ?? 0) + (row.tipAmount ?? 0)
        existing.primaryAmount += row.primaryAmount
        if (!existing.employees.includes(row.employee)) existing.employees.push(row.employee)
        if (!existing.services.includes(row.service)) existing.services.push(row.service)
        if (row.transactionIds) existing.transactionIds.push(...row.transactionIds)
        existing.rawRows.push(row)
      } else {
        groupMap.set(key, {
          ...row,
          employees: [row.employee],
          services: [row.service],
          transactionIds: [...(row.transactionIds ?? [row.id])],
          rawRows: [row],
        })
      }
    }

    return Array.from(groupMap.values()).map(r => {
      const visitIds = r.rawMethod === 'credito' ? r.transactionIds : (txIdsByVisit.get(visitKeyOf(r)) ?? r.transactionIds)
      const groupedRows = r.rawRows
      const isGrouped = groupedRows.length > 1
      const isMixed = r.breakdown && r.breakdown.length > 1
      const allMethods = new Set<string>()
      let anyVES = false
      let anyUSD = false
      // Reconstruye el desglose combinado del grupo sumando por método+moneda en vez de
      // descartarlo -- un appointment de grupo genera una transacción por integrante, cada una
      // con su porción del MISMO pago (ver PosService), así que sumar sus líneas reproduce
      // exactamente el pago original. Esto también cubre el caso real de "cada integrante pagó
      // distinto": el resultado sigue siendo la suma correcta por método.
      const mergedBreakdownMap = new Map<string, PaymentBreakdownItem>()
      if (isGrouped) {
        for (const x of groupedRows) {
            const items = (x.breakdown && x.breakdown.length > 0)
              ? x.breakdown
              : [{
                  method: x.rawMethod,
                  currency: (['cash_ves', 'transfer', 'pago_movil', 'punto_venta'].includes(x.rawMethod) ? 'VES' : 'USD') as 'USD' | 'VES',
                  inputAmount: x.amount,
                  amount: x.amount,
                }]
            for (const item of items) {
              allMethods.add(item.method)
              if (item.currency === 'VES') anyVES = true
              else anyUSD = true
              const key = `${item.method}:${item.currency}`
              const existing = mergedBreakdownMap.get(key)
              if (existing) {
                existing.inputAmount += item.inputAmount
                existing.amount += item.amount
              } else {
                mergedBreakdownMap.set(key, { ...item })
              }
            }
        }
      }
      const methodsDifferAcrossGroup = allMethods.size > 1
      const currenciesMixed = anyVES && anyUSD
      const mergedBreakdown = isGrouped ? [...mergedBreakdownMap.values()] : null
      return {
        ...r,
        transactionIds: visitIds,
        groupSubTransactions: isGrouped
          ? groupedRows.map(x => ({ id: x.id, amount: x.amount, tipAmount: x.tipAmount ?? 0 }))
          : undefined,
        employee: r.employees.filter(e => e && e !== '—').join(', ') || '—',
        service: r.services.filter(s => s).join(' + '),
        method: isGrouped && (isMixed || methodsDifferAcrossGroup || currenciesMixed)
          ? 'Mixto'
          : r.method,
        breakdownLabel: isGrouped ? formatBreakdownLabel(mergedBreakdown) : r.breakdownLabel,
        breakdown: isGrouped ? (mergedBreakdown && mergedBreakdown.length > 0 ? mergedBreakdown : null) : r.breakdown,
        employees: undefined as any,
        services: undefined as any,
        rawRows: undefined as any,
        receiptCode: r.receiptCode,
      }
    })
  })

  const appointmentIncomeDetails = computed<TransactionRow[]>(() =>
    (allTransactionsRaw.value ?? []).filter((tx) => !!tx.appointmentId),
  )

  // ── Product Sales ──
  const { data: productSalesData } = useQuery({
    queryKey: computed(() => [
      'finanzas-product-sales', businessId.value, selectedPeriod.value,
      selectedMonth?.value ?? null, customTo?.value ?? null, branchId.value,
    ] as const),
    queryFn: async () => {
      const cfg = periodConfig.value
      const params = new URLSearchParams({
        start: toYmd(cfg.start) + 'T00:00:00',
        end: toYmd(cfg.end) + 'T23:59:59',
      })
      if (branchId.value) params.set('branch_id', branchId.value)
      return await apiRequest<any[]>('GET', `/finanzas/product-sales?${params.toString()}`)
    },
    enabled: computed(() => !!businessId.value),
    placeholderData: keepPreviousData,
    staleTime: 15000,
  })

  const productSalesTotal = computed(() =>
    (productSalesData.value ?? []).reduce((acc: number, r: any) => acc + Number(r.total ?? 0), 0),
  )

  const vesProductSalesTotal = computed(() =>
    (productSalesData.value ?? []).reduce(
      (acc: number, r: any) => acc + Number(r.total ?? 0) * Number(r.exchange_rate_used ?? 1), 0,
    ),
  )

  const productSalesBreakdown = computed(() => {
    const map = new Map<string, number>()
    for (const r of (productSalesData.value ?? [])) {
      const name = r.product ?? 'Sin producto'
      map.set(name, (map.get(name) ?? 0) + Number(r.total ?? 0))
    }
    return [...map.entries()].map(([name, amount]) => ({ name, amount })).sort((a, b) => b.amount - a.amount)
  })

  const productSalesDetails = computed<ProductSaleDetail[]>(() => {
    return (productSalesData.value ?? []).map((r: any) => {
      const breakdown = r.payments_breakdown as PaymentBreakdownItem[] | null
      const firstBreakdown = breakdown?.[0]
      const isVES = firstBreakdown?.currency === 'VES'
      const rate = Number(r.exchange_rate_used ?? 1)
      const total = Number(r.total ?? 0)
      return {
        id: r.id,
        date: formatDate(r.date),
        product: r.product ?? 'Sin producto',
        clientName: r.client_name || extractClientFromNotes(r.notes) || undefined,
        employeeName: r.employee_name || undefined,
        quantity: Number(r.quantity ?? 0),
        unitPrice: Number(r.unit_price ?? 0),
        total,
        currency: isVES ? 'VES' as const : 'USD' as const,
        exchangeRateUsed: rate,
        originalAmount: total * rate,
        isAppointmentSale: r.is_appointment_sale ?? false,
        paymentMethod: r.payment_method ?? 'cash',
        breakdown: breakdown,
        referenceId: r.reference_id ?? null,
      }
    })
  })

  const productSalesInvoices = computed<ProductSaleInvoice[]>(() => {
    const map = new Map<string, ProductSaleInvoice>()
    for (const r of (productSalesData.value ?? [])) {
      const invId = (r as any).reference_id || (r as any).id
      const breakdown = (r as any).payments_breakdown as PaymentBreakdownItem[] | null
      const firstBreakdown = breakdown?.[0]
      const isVES = firstBreakdown?.currency === 'VES'
      const rate = Number((r as any).exchange_rate_used ?? 1)
      const total = Number((r as any).total ?? 0)
      const qty = Number((r as any).quantity ?? 0)
      const unitPrice = Number((r as any).unit_price ?? 0)
      const originalAmount = total * rate
      const clientName = (r as any).client_name || extractClientFromNotes((r as any).notes) || undefined
      const employeeName = (r as any).employee_name || undefined

      const itemObj = {
        id: (r as any).id,
        product: (r as any).product ?? 'Sin producto',
        productId: (r as any).product_id ?? null,
        quantity: qty,
        unitPrice: unitPrice,
        total,
        notes: (r as any).notes ?? null,
      }

      if (map.has(invId)) {
        const existing = map.get(invId)!
        existing.items.push(itemObj)
        existing.total += total
        existing.originalAmount += originalAmount
        existing.totalQuantity += qty
        if (!existing.clientName && clientName) existing.clientName = clientName
        if (!existing.employeeName && employeeName) existing.employeeName = employeeName
      } else {
        map.set(invId, {
          id: invId,
          date: formatDate((r as any).date ?? (r as any).created_at),
          clientName,
          employeeName,
          total,
          currency: isVES ? 'VES' as const : 'USD' as const,
          exchangeRateUsed: rate,
          originalAmount,
          paymentMethod: (r as any).payment_method ?? 'cash',
          breakdown,
          items: [itemObj],
          totalQuantity: qty,
          receiptCode: (r as any).receipt_code ?? undefined,
          isAppointmentSale: Boolean((r as any).is_appointment_sale),
        })
      }
    }
    return Array.from(map.values())
  })

  // ── Unified transactions ──
  const transactions = computed<UnifiedTransaction[]>(() => {
    const result: UnifiedTransaction[] = []

    // Build product name lookup from product sales data
    const productNamesByTxId = new Map<string, string>()
    // Track direct sale transaction IDs that have product sales entries
    const directSaleTxIds = new Set<string>()
    for (const ps of (productSalesData.value ?? [])) {
      const refId = (ps as any).reference_id as string | undefined
      const product = (ps as any).product as string | undefined
      if (refId && product) productNamesByTxId.set(refId, product)
      if ((ps as any).reference_type === 'direct' && refId) {
        directSaleTxIds.add(refId)
      }
    }

    // Appointment payments (skip direct sales that have product sales entries)
    for (const tx of (transactionsData.value ?? [])) {
      if (tx.method === 'credito' || tx.method === 'crédito' || tx.method === 'cortesia') continue
      const isDirectSale = !tx.appointment_id
      if (isDirectSale && directSaleTxIds.has(tx.id)) continue

      const tip = Number(tx.tip_amount ?? 0)
      // Lo cobrado: de un pago mixto no cuenta lo que quedó a crédito ni la cortesía (la comisión sí sale sobre el total).
      const amt = collectedAmount(tx)
      const exchangeRateUsed = Number(tx.exchange_rate_used ?? 1)
      const breakdown = tx.payments_breakdown as PaymentBreakdownItem[] | null
      const isStandaloneTip = !!tx.is_standalone_tip
      const clientLabel = isStandaloneTip
        ? (tx.employee_name ? `Propina para ${tx.employee_name}` : 'Propina directa')
        : (tx.client_name ?? extractClientFromNotes(tx.notes) ?? 'Venta directa')
      const serviceLabel = isStandaloneTip ? 'Propina' : (tx.service_name ?? productNamesByTxId.get(tx.id) ?? '—')

      const isVES = breakdown && breakdown.length > 0
        ? breakdown[0].currency === 'VES'
        : false
      const originalAmount = isVES
        ? (breakdown ? breakdown.filter(b => b.currency === 'VES' && !isUncollectedSplit(b)).reduce((s, b) => s + Number(b.inputAmount ?? 0), 0) : amt * exchangeRateUsed)
        : amt * exchangeRateUsed
      const singleBankName = breakdown && breakdown.length === 1 ? breakdown[0].bank_name : null

      const matchedVisit = tx.appointment_id
        ? appointmentIncomeDetails.value.find(r => r.appointmentId === tx.appointment_id || (r.transactionIds?.includes(tx.id) ?? false))
        : undefined

      result.push({
        id: tx.id,
        appointmentId: tx.appointment_id || undefined,
        appointment_id: tx.appointment_id || undefined,
        transactionIds: matchedVisit?.transactionIds ?? [tx.id],
        date: formatDate(tx.paid_at),
        description: isStandaloneTip ? clientLabel : `${clientLabel} · ${serviceLabel}`,
        clientName: clientLabel,
        employee: (tx.employee_name as string) || undefined,
        method: formatMethod(tx.method) + (singleBankName ? ` (${singleBankName})` : ''),
        rawMethod: tx.method,
        // El monto que cuenta como ingreso del negocio es total_amount (0 para una propina
        // directa — es 100% del empleado); tipAmount se muestra aparte, nunca se suma aquí.
        amount: amt,
        total: amt,
        type: 'ingreso',
        exchangeRateUsed,
        notes: tx.notes,
        tipAmount: tip,
        source: isStandaloneTip ? 'standalone_tip' : (tx.appointment_id ? 'appointment_payment' : 'direct_sale'),
        sourceLabel: isStandaloneTip ? 'Propina directa' : (tx.appointment_id ? 'Cobro cita' : 'Venta directa'),
        _currency: isVES ? 'VES' : 'USD',
        _originalAmount: isVES ? originalAmount : undefined,
        _rawSortDate: tx.paid_at || '',
        receiptCode: tx.receipt_code ?? undefined,
      } as any)
    }

    // Expenses
    for (const ex of expenses.value) {
      result.push({
        id: 'ex-' + (ex as any).id,
        date: (ex as any).date ?? (ex as any).expense_date,
        description: (ex as any).name ?? 'Gasto',
        method: '—',
        amount: (ex as any).amount ?? 0,
        type: 'gasto',
        source: 'expense',
        sourceLabel: 'Gasto',
        _rawSortDate: (ex as any).date ?? (ex as any).expense_date ?? '',
      } as any)
    }

    if (hasRetailModule(businessStore.nicheType, businessStore.features)) {
      // Group product sales by invoice/reference_id for tienda niche
      const psGroupMap = new Map<string, {
        id: string
        date: string
        clientName?: string
        employeeName?: string
        method: string
        rawMethod: string
        breakdown: PaymentBreakdownItem[] | null
        breakdownLabel: string
        amount: number
        exchangeRateUsed: number
        notes?: string | null
        isVES: boolean
        originalAmount: number
        rawSortDate: string
        receiptCode?: string
        items: Array<{ id: string; product: string; quantity: number; unitPrice: number; total: number }>
      }>()

      for (const ps of (productSalesData.value ?? [])) {
        const invId = (ps as any).reference_id || ('ps-' + (ps as any).id)
        const clientLabel = (ps as any).client_name || extractClientFromNotes((ps as any).notes) || undefined
        const employeeLabel = (ps as any).employee_name || undefined
        const productName = (ps as any).product ?? 'Producto'
        const method = (ps as any).payment_method ?? 'cash'
        const breakdown = (ps as any).payments_breakdown ?? null
        const exchangeRateUsed = Number((ps as any).exchange_rate_used ?? 1)
        const total = Number((ps as any).total ?? 0)
        const qty = Number((ps as any).quantity ?? 0)
        const unitPrice = Number((ps as any).unit_price ?? 0)
        const isVES = breakdown && breakdown.length > 0 ? breakdown[0].currency === 'VES' : false
        const originalAmount = total * exchangeRateUsed
        const rawSortDate = (ps as any).date ?? (ps as any).created_at ?? ''

        const itemObj = { id: (ps as any).id, product: productName, quantity: qty, unitPrice, total }

        if (psGroupMap.has(invId)) {
          const existing = psGroupMap.get(invId)!
          existing.items.push(itemObj)
          existing.amount += total
          existing.originalAmount += originalAmount
          if (!existing.clientName && clientLabel) existing.clientName = clientLabel
          if (!existing.employeeName && employeeLabel) existing.employeeName = employeeLabel
        } else {
          psGroupMap.set(invId, {
            id: invId,
            date: formatDate(rawSortDate),
            clientName: clientLabel,
            employeeName: employeeLabel,
            method: formatMethod(method),
            rawMethod: method,
            breakdown,
            breakdownLabel: formatBreakdownLabel(breakdown),
            amount: total,
            exchangeRateUsed,
            notes: (ps as any).notes ?? null,
            isVES,
            originalAmount,
            rawSortDate,
            receiptCode: (ps as any).receipt_code ?? undefined,
            items: [itemObj],
          })
        }
      }

      for (const inv of psGroupMap.values()) {
        if (inv.method.toLowerCase() === 'crédito' || inv.method.toLowerCase() === 'credito' || inv.method.toLowerCase() === 'cortesia') continue
        const prodCount = inv.items.reduce((s, i) => s + i.quantity, 0)
        const prodCountLabel = prodCount === 1 ? '1 producto' : `${prodCount} productos`
        const desc = inv.clientName ? `${inv.clientName} · ${prodCountLabel}` : `Venta · ${prodCountLabel}`
        result.push({
          id: inv.id,
          date: inv.date,
          description: desc,
          clientName: inv.clientName,
          employeeName: inv.employeeName || undefined,
          employee: inv.employeeName || undefined,
          method: inv.method,
          rawMethod: inv.rawMethod,
          breakdown: inv.breakdown,
          breakdownLabel: inv.breakdownLabel,
          amount: inv.amount,
          total: inv.amount,
          paymentMethod: inv.rawMethod,
          currency: inv.isVES ? 'VES' : 'USD',
          type: 'ingreso',
          exchangeRateUsed: inv.exchangeRateUsed,
          notes: inv.notes,
          source: 'product_sale',
          receiptCode: inv.receiptCode,
          sourceLabel: 'Factura de venta',
          _currency: inv.isVES ? 'VES' : 'USD',
          _originalAmount: inv.isVES ? inv.originalAmount : undefined,
          _rawSortDate: inv.rawSortDate,
          items: inv.items,
        } as any)
      }
    } else {
      // Non-tienda niche (product sales per item line)
      for (const ps of (productSalesData.value ?? [])) {
        const method = (ps as any).payment_method ?? 'cash'
        if (method === 'credito' || method === 'crédito' || method === 'cortesia') continue
        const clientLabel = (ps as any).client_name as string | undefined
        const productName = (ps as any).product ?? 'Producto'
        const breakdown = (ps as any).payments_breakdown ?? null
        const isAppointmentSale = (ps as any).is_appointment_sale ?? false
        const exchangeRateUsed = Number((ps as any).exchange_rate_used ?? 1)
        const total = Number((ps as any).total ?? 0)

        const isVES = breakdown && breakdown.length > 0
          ? breakdown[0].currency === 'VES'
          : false
        const originalAmount = total * exchangeRateUsed

        result.push({
          id: 'ps-' + (ps as any).id,
          date: formatDate((ps as any).date ?? (ps as any).created_at),
          description: clientLabel ? `${clientLabel} · ${productName}` : productName,
          clientName: clientLabel,
          method: formatMethod(method),
          breakdownLabel: formatBreakdownLabel(breakdown),
          amount: total,
          type: 'ingreso',
          exchangeRateUsed,
          notes: (ps as any).notes ?? null,
          source: 'product_sale',
          sourceLabel: isAppointmentSale ? 'Producto en cita' : 'Venta producto',
          _currency: isVES ? 'VES' : 'USD',
          _originalAmount: isVES ? originalAmount : undefined,
          _rawSortDate: (ps as any).date ?? (ps as any).created_at ?? '',
        } as any)
      }
    }

    result.sort((a, b) => {
      const dateA = (a as any)._rawSortDate ?? ''
      const dateB = (b as any)._rawSortDate ?? ''
      return dateB.localeCompare(dateA)
    })
    return result
  })

  const allTransactions = transactions

  // ── Standalone tips (propina directa en el POS, sin servicio/cita asociada) — su propio
  // apartado en vez de enterrarlas en "Transacciones" con $0.00 de monto de negocio, donde son
  // faciles de pasar por alto. El monto que importa aqui es la propina misma, no total_amount
  // (que siempre es 0 para estas filas — no son ingreso del negocio).
  const standaloneTips = computed<TransactionRow[]>(() => {
    return (transactionsData.value ?? [])
      .filter((tx: any) => tx.is_standalone_tip)
      .map((tx: any) => {
        const tip = Number(tx.tip_amount ?? 0)
        return {
          id: tx.id,
          appointmentId: null,
          date: formatDate(tx.paid_at),
          client: tx.employee_name ? `Propina para ${tx.employee_name}` : 'Propina directa',
          employee: tx.employee_name ?? '—',
          service: 'Propina',
          method: formatMethod(tx.method),
          rawMethod: tx.method as PaymentMethod,
          amount: tip,
          exchangeRateUsed: Number(tx.exchange_rate_used ?? 1),
          notes: tx.notes ?? null,
          tipAmount: tip,
          source: 'standalone_tip',
          transactionIds: [tx.id],
          receiptCode: tx.receipt_code ?? undefined,
          _rawSortDate: tx.paid_at || '',
        } as any
      })
      .sort((a: any, b: any) => (b._rawSortDate ?? '').localeCompare(a._rawSortDate ?? ''))
  })
  const standaloneTipsTotal = computed(() => standaloneTips.value.reduce((sum, t) => sum + Number(t.amount ?? 0), 0))

  // ── Employee payments ──
  const employeePayments = computed<PaymentRow[]>(() => {
    const rows: PaymentRow[] = []
    for (const tx of (transactionsData.value ?? [])) {
      if (!tx.employee_name) continue
      const tip = Number(tx.tip_amount ?? 0)
      const amt = Number(tx.total_amount ?? 0)
      const empAmt = Number(tx.employee_amount ?? 0)
      const pct = Number(tx.employee_percentage ?? 0)
      // Un abono a credito hereda la cita (para mostrarse como "Cobro cita" y no "Venta
      // directa") pero no genera comision nueva -- ya se registro en la transaccion 'credito'
      // original. Sin este filtro aparecia aqui una fila fantasma de "costo" con 0% y $0.
      if (pct === 0 && empAmt === 0 && tip === 0) continue
      rows.push({
        id: tx.id,
        employee: tx.employee_name ?? '—',
        client: tx.client_name ?? '—',
        service: tx.service_name ?? '—',
        amount: pct > 0 && empAmt > 0 ? Math.round((empAmt / pct * 100) * 100) / 100 : amt,
        percentage: pct,
        earnings: empAmt + tip,
        tipAmount: tip,
      })
    }
    return rows
  })

  // ── Employee earnings by employee ──
  const employeeEarningsByEmployee = computed<EmployeeEarningSummary[]>(() => {
    const map = new Map<string, EmployeeEarningSummary>()
    for (const tx of (transactionsData.value ?? [])) {
      if (!tx.employee_name) continue
      const eid = (tx.is_direct_sale ? 'direct' : tx.appointment_id) ?? tx.employee_name
      if (!map.has(tx.employee_name)) {
        map.set(tx.employee_name, {
          employeeId: eid,
          employeeName: tx.employee_name,
          payType: tx.employee_pay_type ?? 'percentage',
          payPercentage: Number(tx.employee_pay_percentage ?? 0),
          baseSalary: 0,
          commissionTotal: 0,
          totalEarned: 0,
        })
      }
      const entry = map.get(tx.employee_name)!
      const tip = Number(tx.tip_amount ?? 0)
      const empAmt = Number(tx.employee_amount ?? 0)
      const earnings = empAmt + tip
      entry.commissionTotal += earnings
      entry.totalEarned += earnings
    }
    return [...map.values()]
  })

  // ── Services revenue ──
  const servicesRevenue = computed<ServiceRevenue[]>(() => {
    const totals = new Map<string, number>()
    for (const tx of (transactionsData.value ?? [])) {
      const name = tx.service_name ?? 'Sin servicio'
      totals.set(name, (totals.get(name) ?? 0) + collectedAmount(tx))
    }
    const total = incomeTotal.value
    return [...totals.entries()]
      .map(([name, amount]) => ({ name, amount, percentage: total > 0 ? Math.round((amount / total) * 100) : 0 }))
      .sort((a, b) => b.amount - a.amount)
  })

  // ── Chart data ──
  const chartData = computed<ChartBar[]>(() => {
    return summaryBuckets.value.map((row: any) => ({
      label: formatDate(row.bucket, { month: 'short', day: 'numeric' }),
      income: Number(row.total_amount ?? 0),
      expense: 0,
    }))
  })

  // ── Loading state ──
  const isLoading = computed(() => isSummaryLoading.value || isTxLoading.value)

  // ── Mutations ──
  const { success: notify, error: showError } = useNotification()

  type EditTransactionPayload = {
    transactionId: string
    totalAmount?: number
    method?: PaymentMethod
    notes?: string | null
    exchangeRate?: number
    paymentsBreakdown?: PaymentBreakdownItem[]
    tipAmount?: number
    employeePercentage?: number
  }

  const editTransactionMutation = useMutation({
    mutationFn: async (params: EditTransactionPayload | { batch: EditTransactionPayload[] }) => {
      const items = 'batch' in params ? params.batch : [params]
      await Promise.all(items.map((item) => apiRequest('PUT', `/transactions/${item.transactionId}`, {
        total_amount: item.totalAmount,
        method: item.method,
        notes: item.notes,
        exchange_rate_used: item.exchangeRate,
        payments_breakdown: item.paymentsBreakdown,
        tip_amount: item.tipAmount,
        employee_percentage: item.employeePercentage,
      })))
    },
    onSuccess: () => {
      void Promise.allSettled([
        queryClient.invalidateQueries({ exact: false, queryKey: ['finanzas-transactions'] }),
        queryClient.invalidateQueries({ exact: false, queryKey: ['finanzas-summary'] }),
        queryClient.invalidateQueries({ exact: false, queryKey: ['appointments'] }),
      ])
      notify('Cobro actualizado')
    },
    onError: (err: unknown) => showError(translateError(err, 'Error al actualizar cobro')),
  })

  const deleteTransactionMutation = useMutation({
    mutationFn: (params: { transactionId: string; reason?: string | null }) =>
      apiRequest('DELETE', `/transactions/${params.transactionId}`, params.reason ? { reason: params.reason } : undefined),
    onSuccess: () => {
      void Promise.allSettled([
        queryClient.invalidateQueries({ exact: false, queryKey: ['finanzas-transactions'] }),
        queryClient.invalidateQueries({ exact: false, queryKey: ['finanzas-product-sales'] }),
        queryClient.invalidateQueries({ exact: false, queryKey: ['finanzas-summary'] }),
        queryClient.invalidateQueries({ exact: false, queryKey: ['appointments'] }),
      ])
      notify('Cobro eliminado')
    },
    onError: (err: unknown) => showError(translateError(err, 'Error al eliminar cobro')),
  })

  const deleteProductSaleMutation = useMutation({
    mutationFn: (movementId: string) =>
      apiRequest('DELETE', `/inventory-movements/${movementId}`),
    onSuccess: () => {
      void Promise.allSettled([
        queryClient.invalidateQueries({ exact: false, queryKey: ['inventario'] }),
        queryClient.invalidateQueries({ exact: false, queryKey: ['finanzas-product-sales'] }),
        queryClient.invalidateQueries({ exact: false, queryKey: ['finanzas-transactions'] }),
        queryClient.invalidateQueries({ exact: false, queryKey: ['finanzas-summary'] }),
      ])
      notify('Venta de producto eliminada')
    },
    onError: (err: unknown) => showError(translateError(err, 'Error al eliminar venta')),
  })

  // ── Edit modal state ──
  const showEditModal = ref(false)
  const editingTransaction = ref<any>(null)
  const editingAmount = ref(0)
  const editingCurrency = ref<'USD' | 'VES'>('USD')
  const editingMethod = ref('')
  const editingBreakdown = ref<PaymentBreakdownItem[]>([])
  const editingNotes = ref('')
  const editingTipAmount = ref(0)
  const editingEmployeePercentage = ref<number | null>(null)
  // Banco del método principal (no-mixto) cuando es pago_movil/transfer/punto_venta -- el
  // desglose por banco de "Desglose de Ingresos" depende de que esto se guarde correctamente.
  const editingBankId = ref<string | null>(null)
  // Solo tiene sentido editar el % de comisión de un cobro sin agrupar (una sola transaccion,
  // un solo empleado) -- un grupo de varios servicios/transacciones no tiene un unico % que
  // cambiar.
  const canEditEmployeePercentage = computed(() =>
    !!editingTransaction.value?.employee &&
    editingTransaction.value.employee !== '—' &&
    (editingTransaction.value.transactionIds?.length ?? 1) <= 1,
  )
  // Una propina directa (sin cita) no tiene "monto" propio -- ese campo es siempre 0, es 100%
  // del empleado y no cuenta como ingreso del negocio. Lo único editable ahí es la propina misma.
  const isEditingStandaloneTip = computed(() => editingTransaction.value?.source === 'standalone_tip')
  const isEditingMixed = computed(() => (editingBreakdown.value?.length ?? 0) > 1)
  const editingTotalAmount = computed(() =>
    editingBreakdown.value.reduce((sum, b) => sum + (b.currency === 'VES' ? b.inputAmount / (editingTransaction.value?.exchange_rate_used ?? 1) : b.inputAmount), 0),
  )
  const paymentMethodOptions = ref([
    { label: 'Efectivo ($)', value: 'cash' },
    { label: 'Efectivo (Bs)', value: 'cash_ves' },
    { label: 'Tarjeta', value: 'card' },
    { label: 'Transferencia', value: 'transfer' },
    { label: 'Zelle', value: 'zelle' },
    { label: 'Pago Móvil', value: 'pago_movil' },
    { label: 'Punto de Vta (Bs)', value: 'punto_venta' },
    { label: 'Mixto', value: 'mixed' },
    { label: 'Otro', value: 'other' },
  ])

  const setEditingCurrency = (_v: 'USD' | 'VES') => {}

  const startEdit = (item: any) => {
    const hasMixed = item.breakdown && item.breakdown.length > 1
    editingTransaction.value = item
    editingAmount.value = item.amount ?? 0
    editingCurrency.value = item.primaryCurrency ?? 'USD'
    editingMethod.value = hasMixed ? 'mixed' : (item.rawMethod ?? 'cash')
    editingNotes.value = item.notes ?? ''
    editingTipAmount.value = item.tipAmount ?? 0
    editingEmployeePercentage.value = item.employeePercentage ?? null
    editingBreakdown.value = item.breakdown && item.breakdown.length > 0
      ? [...item.breakdown]
      : [{
        method: item.rawMethod ?? 'cash',
        inputAmount: item.primaryCurrency === 'VES' ? item.primaryAmount : item.amount,
        currency: item.primaryCurrency ?? 'USD',
        amount: item.amount,
      }]
    editingBankId.value = (!hasMixed && editingBreakdown.value[0]?.bank_id) || null
    showEditModal.value = true
  }

  const cancelEdit = () => { showEditModal.value = false }

  const setEditingMethod = (v: string) => { editingMethod.value = v }

  const setEditingBankId = (v: string | null) => { editingBankId.value = v }

  // (idx, key, value) -- antes recibía un tercer argumento que ignoraba silenciosamente
  // (el template ya llamaba con 3 args), así que cambiar el método/monto de una fila del
  // desglose mixto nunca se aplicaba realmente.
  const updateBreakdownItem = (idx: number, key: keyof PaymentBreakdownItem, value: any) => {
    if (editingBreakdown.value[idx]) {
      editingBreakdown.value[idx] = { ...editingBreakdown.value[idx], [key]: value }
    }
  }

  const addBreakdownItem = () => {
    editingBreakdown.value.push({ method: 'cash', inputAmount: 0, currency: 'USD', amount: 0 })
  }

  const removeBreakdownItem = (idx: number) => {
    editingBreakdown.value.splice(idx, 1)
  }

  // Reconstruye el único item del desglose para el caso NO mixto, tomando el método/monto/banco
  // tal como quedaron editados -- sin esto, `payments_breakdown` se quedaba con el método viejo
  // aunque `transactions.method` sí se actualizara, y todo lo que lee el banco/método desde el
  // desglose (Desglose de Ingresos, la lista de Cobros) seguía mostrando el dato desactualizado.
  const buildSingleBreakdownItem = (): PaymentBreakdownItem => {
    const method = editingMethod.value as PaymentMethod
    const base = editingBreakdown.value[0]
    const currency = base?.currency ?? editingCurrency.value
    const rate = Number(editingTransaction.value?.exchange_rate_used ?? editingTransaction.value?.exchangeRateUsed ?? 1) || 1
    const inputAmount = currency === 'VES' ? editingAmount.value * rate : editingAmount.value
    const bankId = isBankMethod(method) ? editingBankId.value : null
    return {
      method,
      currency,
      inputAmount,
      amount: editingAmount.value,
      bank_id: bankId ?? undefined,
      bank_name: bankId ? bankName(bankId) ?? undefined : undefined,
    }
  }

  const saveEdit = () => {
    const tx = editingTransaction.value
    if (!tx) return
    const desiredTotal = isEditingStandaloneTip.value
      ? 0
      : (isEditingMixed.value ? editingTotalAmount.value : editingAmount.value)
    const subTxs = Array.isArray(tx.groupSubTransactions) && tx.groupSubTransactions.length > 1
      ? (tx.groupSubTransactions as Array<{ id: string; amount: number; tipAmount: number }>)
      : null

    if (subTxs && !isEditingStandaloneTip.value) {
      const currentTotal = subTxs.reduce((s, r) => s + Number(r.amount ?? 0), 0)
      const amountUnchanged = Math.abs(desiredTotal - currentTotal) < 0.01
      const planned = amountUnchanged
        ? subTxs.map(r => ({ id: r.id, newTotal: Number(r.amount ?? 0) }))
        : distributeGroupPayment(
            // `transactions.total_amount` no incluye propina (se guarda aparte en `tip_amount`).
            subTxs.map(r => ({ id: r.id, totalAmount: Number(r.amount ?? 0), tipAmount: 0 })),
            desiredTotal,
          )

      const rate = Number(tx.exchange_rate_used ?? tx.exchangeRateUsed ?? 1) || 1
      const method = editingMethod.value as PaymentMethod
      const bankId = !isEditingMixed.value && isBankMethod(method) ? editingBankId.value : null
      const baseCurrency = editingBreakdown.value[0]?.currency ?? editingCurrency.value

      const batch: EditTransactionPayload[] = planned.map((row) => {
        let subBreakdown: PaymentBreakdownItem[] | undefined
        if (isEditingMixed.value && desiredTotal > 0) {
          const share = row.newTotal / desiredTotal
          subBreakdown = editingBreakdown.value.map(item => ({
            ...item,
            inputAmount: Number((item.inputAmount * share).toFixed(2)),
            amount: Number((item.amount * share).toFixed(2)),
          }))
        } else if (!isEditingMixed.value) {
          subBreakdown = [{
            method,
            currency: baseCurrency,
            inputAmount: baseCurrency === 'VES' ? Number((row.newTotal * rate).toFixed(2)) : row.newTotal,
            amount: row.newTotal,
            bank_id: bankId ?? undefined,
            bank_name: bankId ? bankName(bankId) ?? undefined : undefined,
          }]
        }
        return {
          transactionId: row.id,
          totalAmount: row.newTotal,
          method,
          notes: editingNotes.value || null,
          paymentsBreakdown: subBreakdown,
        }
      })

      editTransactionMutation.mutate({ batch })
      showEditModal.value = false
      return
    }

    const breakdown = isEditingStandaloneTip.value
      ? null
      : (isEditingMixed.value ? editingBreakdown.value : [buildSingleBreakdownItem()])
    editTransactionMutation.mutate({
      transactionId: tx.id,
      totalAmount: desiredTotal,
      method: editingMethod.value as PaymentMethod,
      notes: editingNotes.value || null,
      paymentsBreakdown: breakdown ?? undefined,
      tipAmount: editingTipAmount.value,
      employeePercentage: canEditEmployeePercentage.value && editingEmployeePercentage.value !== null
        ? editingEmployeePercentage.value
        : undefined,
    })
    showEditModal.value = false
  }

  /**
   * Elimina varios cobros UNO POR UNO, esperando a que termine cada uno. El servidor recalcula el estado de pago de la
   * cita con los cobros que le quedan; si se mandan todos a la vez, cada borrado todavía "ve" a los demás y la cita
   * puede quedar como pagada sin tener ningún cobro (y ya no vuelve al punto de venta, p. ej. un crédito y su abono).
   */
  const deleteTransactions = async (ids: string[], reason: string | null = null) => {
    for (const id of ids) {
      await deleteTransactionMutation.mutateAsync({ transactionId: id, reason })
    }
  }

  /**
   * `onlyThis`: eliminar SOLO ese cobro. Se usa en la lista de transacciones individuales: ahí cada fila es un cobro, y
   * arrastrar al resto del grupo borraba también los cobros buenos (p. ej. al quitar un cobro duplicado). Sin esto, la
   * fila de «Cobros de citas» agrupa los cobros de una cita (o de un grupo) y los elimina todos juntos.
   */
  const handleConfirmDelete = (txId: string, onlyThis = false) => {
    const item = onlyThis ? undefined : appointmentIncomeDetails.value.find(r => r.id === txId || (r.transactionIds?.includes(txId) ?? false))
    const ids = item?.transactionIds && item.transactionIds.length > 1 ? item.transactionIds : [txId]
    const single = (transactionsData.value ?? []).find((t: any) => t.id === txId)
    const label = ids.length > 1
      ? `¿Eliminar los ${ids.length} cobros de esta cita?`
      : onlyThis && single
        ? `¿Eliminar solo este cobro (${single.client_name ?? 'Venta directa'} · ${single.service_name ?? 'Producto'} · $${Number(single.total_amount ?? 0).toFixed(2)})? Los demás cobros de la cita no se tocan.`
        : '¿Eliminar este cobro?'
    if (window.confirm(label)) {
      // Opcional: queda guardado en el historial de correcciones aunque se deje en blanco, esto
      // solo añade el porqué para quien lo revise después.
      const reason = window.prompt('Motivo (opcional) -- queda guardado en el historial de correcciones:') || null
      deleteTransactions(ids, reason)
        .catch((err: unknown) => showError(translateError(err, 'Error al eliminar cobro')))
    }
  }

  const handleDeleteProductSale = (movementId: string, productName: string) => {
    if (window.confirm(`¿Eliminar la venta de "${productName}"?`)) {
      deleteProductSaleMutation.mutate(movementId)
    }
  }

  return {
    summaryBuckets,
    transactions,
    allTransactions,
    transactionsAll: allTransactionsRaw,
    incomeTotal,
    localIncomeTotal,
    employeeCommissionsTotal,
    netProfitTotal,
    profitTotal,
    tipsTotal,
    employeePaymentsTotal,
    consumptionsTotal,
    cogsTotal,
    vesIncomeTotal,
    servicesRevenue,
    chartData,
    employeePayments,
    employeeEarningsByEmployee,
    appointmentIncomeDetails,
    productSalesTotal,
    vesProductSalesTotal,
    productSalesBreakdown,
    productSalesDetails,
    productSalesInvoices,
    standaloneTips,
    standaloneTipsTotal,
    isLoading,
    editTransactionMutation,
    deleteTransactionMutation,
    deleteTransactions,
    deleteProductSaleMutation,
    handleDeleteProductSale,
    showEditModal,
    editingTransaction,
    editingAmount,
    editingCurrency,
    setEditingCurrency,
    editingMethod,
    editingBreakdown,
    editingNotes,
    editingTipAmount,
    editingEmployeePercentage,
    canEditEmployeePercentage,
    isEditingStandaloneTip,
    isEditingMixed,
    editingTotalAmount,
    paymentMethodOptions,
    editingBankId,
    setEditingBankId,
    banks,
    isBankMethod,
    startEdit,
    cancelEdit,
    setEditingMethod,
    updateBreakdownItem,
    addBreakdownItem,
    removeBreakdownItem,
    saveEdit,
    confirmDeleteTransaction: handleConfirmDelete,
  }
}

export { useFinancialSummary }
