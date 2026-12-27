import { ref, computed } from 'vue'
import { useMutation, useQueryClient } from '@tanstack/vue-query'
import { useAuth } from '../common/useAuth'
import { useNotification } from '../common/useNotification'
import { useBusinessStore } from '../../store/business'
import { useBanks } from '../finanzas/useBanks'
import { ALREADY_CHARGED_HINT, ALREADY_CHARGED_MESSAGE } from '../../lib/posErrors'
import { recordSale, recordDirectSale, recordDirectServiceSale, recordStandaloneTip, posKeys, type CasheaPayload } from '../../services/posService'
import { useCasheaDraft } from './useCasheaDraft'
import { spreadOver } from '../../components/pos/cashea'
import {
  allocateGiftCards,
  buildGiftCardBreakdown,
  distributeBreakdownAcrossShares,
  type GiftCardBalance,
} from '../../business/giftCardAllocation'
import type { PaymentMethod } from '../../types/database'
import type { POSProductItem, PaymentBreakdownItem } from '../../types/pos'

export function usePOSPayment() {
  const { authStore } = useAuth()
  const queryClient = useQueryClient()
  const { success, error: showError } = useNotification()
  const businessStore = useBusinessStore()
  const businessId = computed(() => authStore.businessId)
  const branchId = computed(() => businessStore.currentBranchId)
  const { banks } = useBanks()
  const cashea = useCasheaDraft()
  /** Bloque `cashea` para este cobro, o undefined si no se cobra con Cashea. */
  const casheaFor = (method: PaymentMethod): CasheaPayload | undefined => (method === 'cashea' ? cashea.payload() : undefined)
  /** Monto cobrado por Cashea (sin escribirlo, el precio). Nunca menos que el precio: el POS ya no deja cobrar así. */
  const casheaTotal = (base: number): number => Math.max(base, cashea.draft.total ?? base)
  const bankName = (id: string | null | undefined): string | null => banks.value.find(b => b.id === id)?.name ?? null

  const paymentMethod = ref<PaymentMethod>('cash')
  const otherCurrency = ref<'USD' | 'VES'>('USD')
  const paymentNotes = ref('')
  const tipAmount = ref(0)
  /** Which currency the cashier actually entered the tip in — display/capture only, `tipAmount` stays USD. */
  const tipCurrency = ref<'USD' | 'VES'>('USD')
  const paymentsBreakdown = ref<PaymentBreakdownItem[]>([])
  const selectedGiftCardIds = ref<string[]>([])
  /** Compatibilidad con callers heredados que leen/escriben una sola Gift Card. */
  const selectedGiftCardId = computed<string | null>({
    get: () => selectedGiftCardIds.value.find(Boolean) ?? null,
    set: (val) => {
      selectedGiftCardIds.value = val ? [val] : []
    },
  })
  const addGiftCardSlot = () => {
    selectedGiftCardIds.value.push('')
  }
  const removeGiftCardSlot = (idx: number) => {
    selectedGiftCardIds.value.splice(idx, 1)
    if (selectedGiftCardIds.value.length === 0 && paymentMethod.value === 'gift_card') {
      selectedGiftCardIds.value = ['']
    }
  }
  const setGiftCardSlot = (idx: number, id: string) => {
    if (idx < 0) return
    while (selectedGiftCardIds.value.length <= idx) {
      selectedGiftCardIds.value.push('')
    }
    selectedGiftCardIds.value[idx] = id
  }
  const convertGiftCardsToMixed = (activeCards: GiftCardBalance[], totalToCover: number) => {
    const result = allocateGiftCards(selectedGiftCardIds.value, activeCards, totalToCover)
    const rows: PaymentBreakdownItem[] = result.allocations
      .filter(a => a.used > 0)
      .map(a => ({
        method: 'gift_card',
        currency: 'USD',
        inputAmount: a.used,
        amount: a.used,
        gift_card_id: a.id,
        giftCardId: a.id,
      }))
    if (result.shortfall > 0) {
      rows.push({
        method: 'cash',
        currency: 'USD',
        inputAmount: result.shortfall,
        amount: result.shortfall,
      })
    }
    if (rows.length === 0) {
      rows.push({ method: 'cash', currency: 'USD', inputAmount: 0, amount: 0 })
    }
    paymentMethod.value = 'mixed'
    paymentsBreakdown.value = rows
    selectedGiftCardIds.value = []
  }
  /** Banco elegido para un metodo unico (pago_movil/transfer/punto_venta) en bolivares — en un
   *  pago mixto cada linea de paymentsBreakdown lleva su propio bank_id/bank_name en su lugar. */
  const selectedBankId = ref<string | null>(null)
  const BANK_METHODS: PaymentMethod[] = ['pago_movil', 'transfer', 'punto_venta']
  const isBankMethod = (method: PaymentMethod): boolean => BANK_METHODS.includes(method)

  /** "Cobrar con otra fecha" (YYYY-MM-DD). Vacío = hoy. Solo existe si el negocio lo activó y
   *  quien cobra es admin/encargado -- el servidor vuelve a exigir ambas cosas
   *  (PosController::backdateDenied), esto solo evita mostrar el campo a quien no puede usarlo. */
  const paidDate = ref('')
  const canBackdate = computed(() =>
    !!businessStore.features.pos_backdate_enabled &&
    ['admin', 'superadmin', 'encargado'].includes(authStore.role ?? ''),
  )
  const effectivePaidDate = (): string | null => (canBackdate.value && paidDate.value ? paidDate.value : null)

  /** The mixed-payment panel only ever lets the cashier type `inputAmount` (the split's own
   *  currency) — nothing derived `amount` (its USD equivalent) from that, so every mixed split
   *  was saved with `amount: 0` regardless of what was actually typed. Most readers of
   *  payments_breakdown fall back to inputAmount and looked fine, but anything that trusts
   *  `amount` directly (Finanzas' USD totals, reprint/edit flows) saw a mixed sale as if it had
   *  no real split. */
  const withUsdAmount = (item: PaymentBreakdownItem, rate: number): PaymentBreakdownItem => ({
    ...item,
    amount: item.currency === 'VES'
      ? Number((rate > 0 ? item.inputAmount / rate : 0).toFixed(2))
      : Number((item.inputAmount || 0).toFixed(2)),
  })

  const paymentMethods = computed(() => {
    const methods = [
      { label: 'Efectivo ($)', value: 'cash' as PaymentMethod, currency: 'USD' as const },
      { label: 'Efectivo (Bs)', value: 'cash_ves' as PaymentMethod, currency: 'VES' as const },
      { label: 'Tarjeta', value: 'card' as PaymentMethod, currency: 'USD' as const },
      { label: 'Transferencia', value: 'transfer' as PaymentMethod, currency: 'VES' as const },
      { label: 'Zelle', value: 'zelle' as PaymentMethod, currency: 'USD' as const },
      { label: 'Binance', value: 'binance' as PaymentMethod, currency: 'USD' as const },
      { label: 'Cashea', value: 'cashea' as PaymentMethod, currency: 'USD' as const },
      { label: 'Pago Móvil', value: 'pago_movil' as PaymentMethod, currency: 'VES' as const },
    ]
    
    if (businessStore.features.gift_cards) {
      methods.push({ label: 'Gift Card', value: 'gift_card' as PaymentMethod, currency: 'USD' as const })
    }
    
    if (businessStore.nicheType !== 'staffing') {
      methods.push({ label: 'Crédito', value: 'credito' as PaymentMethod, currency: 'USD' as const })
    }

    if (businessStore.features.courtesy_charge_enabled) {
      methods.push({ label: 'Cortesía', value: 'cortesia' as PaymentMethod, currency: 'USD' as const })
    }

    methods.push(
      { label: 'Mixto', value: 'mixed' as PaymentMethod, currency: null as null },
      { label: 'Punto de Vta (Bs)', value: 'punto_venta' as PaymentMethod, currency: 'VES' as const },
      { label: 'Otro', value: 'other' as PaymentMethod, currency: null as null }
    )

    // Grouped by currency (all USD together, then all VES together) instead of the
    // declaration order above, which interleaves them — Array.sort is stable, so within each
    // group the original relative order (and any conditional push order) is preserved.
    const groupRank: Record<string, number> = { USD: 0, VES: 1 }
    return [...methods].sort((a, b) => (groupRank[a.currency ?? ''] ?? 2) - (groupRank[b.currency ?? ''] ?? 2))
  })

  // Cortesía SÍ puede ser una línea del pago mixto (p. ej. la clienta paga $17 de $53 y el resto es crédito y cortesía):
  // el valor de la venta sigue siendo el total, así la comisión de quien atendió sale sobre el total, y a Finanzas solo
  // entra lo cobrado (ver App\Support\UncollectedAmount). Un descuento manual, en cambio, bajaría también la comisión.
  // Cashea no: una venta con Cashea queda completa por cobrar a Cashea (no entra dinero hoy), así que
  // no puede ser solo una parte de un pago mixto.
  const mixedMethods = computed(() => paymentMethods.value.filter(m => m.value !== 'mixed' && m.value !== 'cashea'))

  // ── Descuento por % ──
  // Baja lo que se cobra, NO la comisión: el servidor calcula la comisión sobre el precio inicial (`serviceAmount`, que
  // aquí nunca se rebaja). El descuento viaja como una línea más del desglose con método `descuento`, y por eso el
  // reparto del desglose entre las citas de un grupo o de varios servicios lo reparte también. Es del servicio, no de
  // los productos; no aplica con Cashea (ya cobra un neto) ni con cortesía (no se cobra nada).
  const cents = (n: number) => Math.round(n * 100) / 100
  const discountPercent = ref(0)
  const discountAllowed = computed(() =>
    !!businessStore.features.discount_enabled && paymentMethod.value !== 'cashea' && paymentMethod.value !== 'cortesia')
  const discountFor = (serviceAmount: number): number =>
    discountAllowed.value && discountPercent.value > 0 ? cents(serviceAmount * Math.min(discountPercent.value, 100) / 100) : 0
  const discountLine = (amount: number): PaymentBreakdownItem[] =>
    amount > 0 ? [{ method: 'descuento', percentage: discountPercent.value, inputAmount: amount, currency: 'USD', amount }] : []

  const methodCurrency = (method: PaymentMethod): 'USD' | 'VES' | null => {
    return paymentMethods.value.find(m => m.value === method)?.currency ?? null
  }

  const selectMethod = (method: PaymentMethod) => {
    paymentMethod.value = method
    if (method === 'mixed') {
      paymentsBreakdown.value = [{ method: 'cash', inputAmount: 0, currency: 'USD', amount: 0 }]
    } else {
      paymentsBreakdown.value = []
    }
    if (method === 'gift_card') {
      if (selectedGiftCardIds.value.length === 0) selectedGiftCardIds.value = ['']
    } else {
      selectedGiftCardIds.value = []
    }
    if (!isBankMethod(method)) {
      selectedBankId.value = null
    }
  }

  const addSplit = () => {
    paymentsBreakdown.value.push({ method: 'cash', inputAmount: 0, currency: 'USD', amount: 0 })
  }

  const removeSplit = (idx: number) => {
    paymentsBreakdown.value.splice(idx, 1)
  }

  const reset = () => {
    paymentMethod.value = 'cash'
    otherCurrency.value = 'USD'
    paymentNotes.value = ''
    tipAmount.value = 0
    tipCurrency.value = 'USD'
    paymentsBreakdown.value = []
    selectedGiftCardIds.value = []
    selectedBankId.value = null
    paidDate.value = ''
    discountPercent.value = 0
    cashea.reset()
  }

  /** Bulk-restore the payment draft — used when resuming a held sale. */
  const loadState = (snapshot: {
    paymentMethod?: PaymentMethod
    otherCurrency?: 'USD' | 'VES'
    paymentNotes?: string
    tipAmount?: number
    tipCurrency?: 'USD' | 'VES'
    paymentsBreakdown?: PaymentBreakdownItem[]
    selectedGiftCardId?: string | null
    selectedGiftCardIds?: string[]
    selectedBankId?: string | null
  }) => {
    paymentMethod.value = snapshot.paymentMethod ?? 'cash'
    otherCurrency.value = snapshot.otherCurrency ?? 'USD'
    paymentNotes.value = snapshot.paymentNotes ?? ''
    tipAmount.value = snapshot.tipAmount ?? 0
    tipCurrency.value = snapshot.tipCurrency ?? 'USD'
    paymentsBreakdown.value = snapshot.paymentsBreakdown ?? []
    if (Array.isArray(snapshot.selectedGiftCardIds)) {
      selectedGiftCardIds.value = [...snapshot.selectedGiftCardIds]
    } else {
      selectedGiftCardIds.value = snapshot.selectedGiftCardId ? [snapshot.selectedGiftCardId] : []
    }
    selectedBankId.value = snapshot.selectedBankId ?? null
  }

  const invalidateQueries = async () => {
    const bid = businessId.value
    const brId = branchId.value
    await Promise.allSettled([
      queryClient.invalidateQueries({ exact: false, queryKey: ['pos-pending'] }),
      queryClient.invalidateQueries({ exact: false, queryKey: posKeys.products(bid, brId) }),
      queryClient.invalidateQueries({ exact: false, queryKey: ['inventario'] }),
      queryClient.invalidateQueries({ exact: false, queryKey: ['productos'] }),
      queryClient.invalidateQueries({ exact: false, queryKey: ['products'] }),
      queryClient.invalidateQueries({ exact: false, queryKey: ['appointments'] }),
      queryClient.invalidateQueries({ exact: false, queryKey: ['finanzas-transactions'] }),
      queryClient.invalidateQueries({ exact: false, queryKey: ['finanzas-summary'] }),
      queryClient.invalidateQueries({ exact: false, queryKey: ['finanzas-product-sales'] }),
      queryClient.invalidateQueries({ exact: false, queryKey: ['expenses'] }),
      queryClient.invalidateQueries({ exact: false, queryKey: ['supplier-payments'] }),
      queryClient.invalidateQueries({ exact: false, queryKey: ['gift-cards'] }),
      queryClient.invalidateQueries({ exact: false, queryKey: ['catalog-orders'] }),
      queryClient.invalidateQueries({ exact: false, queryKey: ['catalog-orders-pending-count'] }),
    ])
    await Promise.allSettled([
      queryClient.refetchQueries({ exact: false, queryKey: ['finanzas-transactions'] }),
      queryClient.refetchQueries({ exact: false, queryKey: ['finanzas-summary'] }),
      queryClient.refetchQueries({ exact: false, queryKey: ['finanzas-product-sales'] }),
      queryClient.refetchQueries({ exact: false, queryKey: ['gift-cards'] }),
    ])
  }

  const recordSaleMutation = useMutation({
    mutationFn: async (payloads: Array<{
      appointmentId: string
      serviceAmount: number
      productsAmount: number
      method: PaymentMethod
      products: POSProductItem[]
      notes: string
      exchangeRate: number
      paymentsBreakdown: PaymentBreakdownItem[]
      tipAmount?: number
      tipCurrency?: 'USD' | 'VES'
      cashea?: CasheaPayload
    }>) => {
      const results = []
      let alreadyCharged = 0
      for (const p of payloads) {
        // Un grupo cobrado a medias (falló un integrante) se reintenta completo: los que el servidor ya tiene cobrados
        // se saltan en vez de cobrarse otra vez, y se sigue con los que faltan.
        try {
          const res = await recordSale({
            appointmentId: p.appointmentId,
            serviceAmount: p.serviceAmount,
            productsAmount: p.productsAmount,
            method: p.method,
            products: p.products,
            notes: p.notes,
            exchangeRate: p.exchangeRate,
            paymentsBreakdown: p.paymentsBreakdown,
            tipAmount: p.tipAmount,
            tipCurrency: p.tipCurrency,
            businessId: businessId.value!,
            branchId: branchId.value,
            paidDate: effectivePaidDate(),
            cashea: p.cashea,
          })
          results.push(res)
        } catch (err) {
          if (!String((err as Error)?.message ?? '').includes(ALREADY_CHARGED_HINT)) throw err
          alreadyCharged++
        }
      }
      // Si TODO estaba ya cobrado no hay nada nuevo: se avisa en vez de mostrar «cobro registrado».
      if (results.length === 0 && alreadyCharged > 0) throw new Error(ALREADY_CHARGED_MESSAGE)
      return results
    },
    onMutate: async (payloads) => {
      await queryClient.cancelQueries({ queryKey: ['pos-pending'], exact: false })
      const previousQueries = queryClient.getQueriesData({ queryKey: ['pos-pending'], exact: false })
      const targetIds = new Set(payloads.map(p => p.appointmentId))

      for (const [key, oldData] of previousQueries) {
        if (Array.isArray(oldData)) {
          queryClient.setQueryData(key, oldData.filter((appt: any) => {
            if (appt.isGroup && Array.isArray(appt.groupIds)) {
              return !appt.groupIds.some((gid: string) => targetIds.has(gid))
            }
            return !targetIds.has(appt.id)
          }))
        }
      }
      return { previousQueries }
    },
    onSuccess: () => {
      success('Cobro registrado correctamente')
      invalidateQueries()
    },
    onError: (err, _vars, context) => {
      const msg = (err as any)?.message ?? 'Error al procesar el pago'
      if (msg === ALREADY_CHARGED_MESSAGE || String(msg).includes(ALREADY_CHARGED_HINT)) {
        invalidateQueries()
      } else if (context?.previousQueries) {
        for (const [key, data] of context.previousQueries) {
          queryClient.setQueryData(key, data)
        }
      }
      showError(msg)
    },
  })

  const directSaleMutation = useMutation({
    mutationFn: (params: {
      totalAmount: number
      method: PaymentMethod
      products: POSProductItem[]
      notes: string
      exchangeRate: number
      paymentsBreakdown: PaymentBreakdownItem[]
      clientId?: string | null
      clientNameInput?: string | null
      clientPhoneInput?: string | null
      cashea?: CasheaPayload
      subtotalAmount?: number
      discountType?: 'percent' | 'fixed' | null
      discountValue?: number
      discountAmount?: number
      taxRate?: number
      taxAmount?: number
      catalogOrderId?: string | null
    }) => recordDirectSale({
      totalAmount: params.totalAmount,
      method: params.method,
      products: params.products,
      notes: params.notes,
      exchangeRate: params.exchangeRate,
      paymentsBreakdown: params.paymentsBreakdown,
      clientId: params.clientId || null,
      clientNameInput: params.clientNameInput || null,
      clientPhoneInput: params.clientPhoneInput || null,
      businessId: businessId.value!,
      branchId: branchId.value || null,
      paidDate: effectivePaidDate(),
      cashea: params.cashea,
      subtotalAmount: params.subtotalAmount,
      discountType: params.discountType,
      discountValue: params.discountValue,
      discountAmount: params.discountAmount,
      taxRate: params.taxRate,
      taxAmount: params.taxAmount,
      catalogOrderId: params.catalogOrderId,
    }),
    onSuccess: () => {
      success('Venta directa registrada correctamente')
      invalidateQueries()
    },
    onError: (err) => {
      showError((err as any)?.message ?? 'Error al registrar venta directa')
    },
  })

  const directServiceSaleMutation = useMutation({
    mutationFn: (params: {
      services?: Array<{
        serviceId: string
        employeeId: string
        assistantEmployeeId?: string | null
        price: number
      }>
      serviceId?: string
      employeeId?: string
      assistantEmployeeId?: string | null
      clientId?: string | null
      serviceAmount?: number
      productsAmount?: number
      method: PaymentMethod
      products: POSProductItem[]
      notes: string
      exchangeRate: number
      paymentsBreakdown: PaymentBreakdownItem[]
      tipAmount?: number
      tipCurrency?: 'USD' | 'VES'
      cashea?: CasheaPayload
    }) => recordDirectServiceSale({
      services: params.services,
      serviceId: params.serviceId,
      employeeId: params.employeeId,
      assistantEmployeeId: params.assistantEmployeeId,
      clientId: params.clientId,
      serviceAmount: params.serviceAmount,
      productsAmount: params.productsAmount,
      method: params.method,
      products: params.products,
      notes: params.notes,
      exchangeRate: params.exchangeRate,
      paymentsBreakdown: params.paymentsBreakdown,
      businessId: businessId.value!,
      branchId: branchId.value,
      tipAmount: params.tipAmount,
      tipCurrency: params.tipCurrency,
      paidDate: effectivePaidDate(),
      cashea: params.cashea,
    }),
    onSuccess: () => {
      success('Cobro de servicio directo registrado correctamente')
      invalidateQueries()
    },
    onError: (err) => {
      showError((err as any)?.message ?? 'Error al registrar servicio directo')
    },
  })

  const standaloneTipMutation = useMutation({
    mutationFn: (params: {
      employeeId: string
      tipAmount: number
      tipCurrency?: 'USD' | 'VES'
      method: PaymentMethod
      notes: string
      exchangeRate: number
      paymentsBreakdown: PaymentBreakdownItem[]
    }) => recordStandaloneTip({
      employeeId: params.employeeId,
      tipAmount: params.tipAmount,
      tipCurrency: params.tipCurrency,
      method: params.method,
      notes: params.notes,
      exchangeRate: params.exchangeRate,
      paymentsBreakdown: params.paymentsBreakdown,
      branchId: branchId.value || null,
      paidDate: effectivePaidDate(),
    }),
    onSuccess: () => {
      success('Propina registrada correctamente')
      invalidateQueries()
    },
    onError: (err) => {
      showError((err as any)?.message ?? 'Error al registrar la propina')
    },
  })

  const isProcessing = computed(() =>
    recordSaleMutation.isPending.value || directSaleMutation.isPending.value || directServiceSaleMutation.isPending.value
    || standaloneTipMutation.isPending.value
  )

  const processStandaloneTip = async (params: {
    employeeId: string
    tipAmount: number
    tipCurrency?: 'USD' | 'VES'
    method: PaymentMethod
    notes: string
    exchangeRate: number
    paymentsBreakdown: PaymentBreakdownItem[]
  }): Promise<{ success: boolean }> => {
    try {
      await standaloneTipMutation.mutateAsync(params)
      return { success: true }
    } catch {
      return { success: false }
    }
  }

  const processPayment = async (params: {
    appointmentId: string
    serviceAmount: number
    products: POSProductItem[]
    exchangeRate: number
    tipAmount: number
    productsAmount: number
    isGroup?: boolean
    groupIds?: string[]
    members?: any[]
    groupPrice?: number
    tipAllocations?: Record<string, number>
    giftCards?: GiftCardBalance[]
  }): Promise<{ success: boolean; transactions?: Array<{ id: string, receipt_code?: string }> }> => {
    const method = paymentMethod.value
    // Cashea: lo cobrado por Cashea (122, 124...) puede ser más que el precio; la diferencia se suma al
    // servicio (en un grupo o un programa se reparte proporcional entre sus citas, como cualquier monto).
    const casheaBlock = casheaFor(method)
    if (casheaBlock) {
      const base = params.serviceAmount + params.productsAmount
      params = { ...params, serviceAmount: params.serviceAmount + (casheaTotal(base) - base) }
    }
    const { isGroup, groupIds, members, groupPrice, tipAllocations } = params
    const notes = paymentNotes.value
    const exchangeRt = params.exchangeRate
    const breakdownSource = paymentsBreakdown.value.map(item => withUsdAmount(item, exchangeRt))
    const pMethodObj = paymentMethods.value.find(m => m.value === method)
    const paymentCurrency = pMethodObj?.currency ?? otherCurrency.value
    const activeGiftCards = params.giftCards ?? []

    let payloads: Array<{
      appointmentId: string
      serviceAmount: number
      productsAmount: number
      method: PaymentMethod
      products: POSProductItem[]
      notes: string
      exchangeRate: number
      paymentsBreakdown: PaymentBreakdownItem[]
      tipAmount?: number
      tipCurrency?: 'USD' | 'VES'
      cashea?: CasheaPayload
    }> = []

    if (isGroup && groupIds && groupIds.length > 1 && members && groupPrice) {
      let remainingService = params.serviceAmount
      const productsTotal = params.productsAmount

      const memberMeta = groupIds.map((id, i) => {
        const isLast = i === groupIds.length - 1
        const proportion = members[i].price / groupPrice
        const serviceShare = isLast
          ? Math.max(0, Math.round(remainingService * 100) / 100)
          : Math.round(params.serviceAmount * proportion * 100) / 100

        if (!isLast) remainingService -= serviceShare

        const memberAmount = i === 0 ? serviceShare + productsTotal : serviceShare
        // El descuento de este integrante sale de SU parte del servicio; lo que paga es lo demás.
        const memberDiscount = discountFor(serviceShare)
        const memberPayable = cents(memberAmount - memberDiscount)
        const productsForThis = i === 0 ? productsTotal : 0
        const employeeId = members[i]?.employeeId
        const fullTip = employeeId ? (tipAllocations?.[employeeId] ?? 0) : 0
        const memberServices = members.filter((m: any) => m.employeeId === employeeId).length
        const memberTip = Number((memberServices > 0 ? fullTip / memberServices : 0).toFixed(2))
        return { id, serviceShare, memberAmount, memberDiscount, memberPayable, productsForThis, memberTip }
      })

      const memberPayables = memberMeta.map(m => m.memberPayable)
      const totalGroupPayable = cents(memberPayables.reduce((sum, v) => sum + v, 0))

      const distributedGiftCards = method === 'gift_card'
        ? distributeBreakdownAcrossShares(
            buildGiftCardBreakdown(selectedGiftCardIds.value, activeGiftCards, totalGroupPayable),
            memberPayables,
          )
        : null

      const normalizedMixed = method === 'mixed'
        ? breakdownSource.map(item => {
            const gcId = item.method === 'gift_card' ? (item.gift_card_id ?? item.giftCardId ?? selectedGiftCardId.value) : undefined
            return {
              ...item,
              gift_card_id: gcId,
              giftCardId: gcId,
            }
          })
        : null
      const mixedShares = tipAmount.value > 0
        ? memberMeta.map(m => cents(m.memberPayable + m.memberTip))
        : memberPayables
      const distributedMixed = normalizedMixed
        ? distributeBreakdownAcrossShares(normalizedMixed, mixedShares)
        : null

      for (let i = 0; i < memberMeta.length; i++) {
        const m = memberMeta[i]
        let memberBreakdown: PaymentBreakdownItem[]
        if (method === 'gift_card' && distributedGiftCards) {
          memberBreakdown = distributedGiftCards[i]
        } else if (method === 'mixed' && distributedMixed) {
          memberBreakdown = distributedMixed[i]
        } else {
          memberBreakdown = [{
            method,
            inputAmount: paymentCurrency === 'VES' ? m.memberPayable * exchangeRt : m.memberPayable,
            currency: paymentCurrency as 'USD' | 'VES',
            amount: m.memberPayable,
            bank_id: isBankMethod(method) ? selectedBankId.value : undefined,
            bank_name: isBankMethod(method) ? bankName(selectedBankId.value) : undefined,
          }]
        }

        memberBreakdown = [...memberBreakdown, ...discountLine(m.memberDiscount)]

        payloads.push({
          appointmentId: m.id,
          serviceAmount: i === 0 ? m.serviceShare : m.memberAmount,
          productsAmount: m.productsForThis,
          method: method as PaymentMethod,
          products: i === 0 ? params.products : [],
          notes,
          exchangeRate: exchangeRt,
          paymentsBreakdown: memberBreakdown,
          tipAmount: m.memberTip,
          tipCurrency: tipCurrency.value,
        })
      }
    } else {
      const totalAmount = params.serviceAmount + params.productsAmount
      const discount = discountFor(params.serviceAmount)
      const payable = cents(totalAmount - discount)
      let breakdown: PaymentBreakdownItem[]

      if (method === 'gift_card') {
        breakdown = buildGiftCardBreakdown(selectedGiftCardIds.value, activeGiftCards, payable)
      } else if (method !== 'mixed') {
        breakdown = [{
          method,
          inputAmount: paymentCurrency === 'VES' ? payable * exchangeRt : payable,
          currency: paymentCurrency as 'USD' | 'VES',
          amount: payable,
          bank_id: isBankMethod(method) ? selectedBankId.value : undefined,
          bank_name: isBankMethod(method) ? bankName(selectedBankId.value) : undefined,
        }]
      } else {
        breakdown = breakdownSource.map(item => {
          const gcId = item.method === 'gift_card' ? (item.gift_card_id ?? item.giftCardId ?? selectedGiftCardId.value) : undefined
          return {
            ...item,
            gift_card_id: gcId,
            giftCardId: gcId,
          }
        })
      }

      breakdown = [...breakdown, ...discountLine(discount)]

      payloads.push({
        appointmentId: params.appointmentId,
        serviceAmount: params.serviceAmount,
        productsAmount: params.productsAmount,
        method: method as PaymentMethod,
        products: params.products,
        notes,
        exchangeRate: exchangeRt,
        paymentsBreakdown: breakdown,
        tipAmount: params.tipAmount,
        tipCurrency: tipCurrency.value,
      })
    }

    // Cada cobro de la venta (en un programa, cada cita) lleva el bloque: el servidor guarda cada uno por su neto.
    if (casheaBlock) payloads = payloads.map(p => ({ ...p, cashea: casheaBlock }))

    try {
      const results = await recordSaleMutation.mutateAsync(payloads)
      reset()
      return { success: true, transactions: results }
    } catch {
      return { success: false }
    }
  }

  const processDirectSale = async (params: {
    totalAmount: number
    products: POSProductItem[]
    exchangeRate: number
    clientId?: string | null
    clientNameInput?: string | null
    clientPhoneInput?: string | null
    subtotalAmount?: number
    discountType?: 'percent' | 'fixed' | null
    discountValue?: number
    discountAmount?: number
    taxRate?: number
    taxAmount?: number
    catalogOrderId?: string | null
    giftCards?: GiftCardBalance[]
  }): Promise<{ success: boolean; transactions?: Array<{ id: string, receipt_code?: string }> }> => {
    const method = paymentMethod.value
    const notes = paymentNotes.value
    const pMethodObj = paymentMethods.value.find(m => m.value === method)
    const paymentCurrency = pMethodObj?.currency ?? otherCurrency.value

    let breakdown: PaymentBreakdownItem[]
    if (method === 'gift_card') {
      breakdown = buildGiftCardBreakdown(selectedGiftCardIds.value, params.giftCards ?? [], params.totalAmount)
    } else if (method !== 'mixed') {
      breakdown = [{
        method,
        inputAmount: paymentCurrency === 'VES' ? params.totalAmount * params.exchangeRate : params.totalAmount,
        currency: paymentCurrency as 'USD' | 'VES',
        amount: params.totalAmount,
        bank_id: isBankMethod(method) ? selectedBankId.value : undefined,
        bank_name: isBankMethod(method) ? bankName(selectedBankId.value) : undefined,
      }]
    } else {
      breakdown = paymentsBreakdown.value.map(item => {
        const gcId = item.method === 'gift_card' ? (item.gift_card_id ?? item.giftCardId ?? selectedGiftCardId.value) : undefined
        return {
          ...withUsdAmount(item, params.exchangeRate),
          gift_card_id: gcId,
          giftCardId: gcId,
        }
      })
    }

    try {
      const result = await directSaleMutation.mutateAsync({
        totalAmount: params.totalAmount,
        products: params.products,
        exchangeRate: params.exchangeRate,
        clientId: params.clientId,
        clientNameInput: params.clientNameInput,
        clientPhoneInput: params.clientPhoneInput,
        method: method as PaymentMethod,
        notes,
        paymentsBreakdown: breakdown,
        // Con Cashea, `totalAmount` ya es el monto de Cashea (el total del POS lo usa al elegir Cashea).
        cashea: casheaFor(method),
        subtotalAmount: params.subtotalAmount,
        discountType: params.discountType,
        discountValue: params.discountValue,
        discountAmount: params.discountAmount,
        taxRate: params.taxRate,
        taxAmount: params.taxAmount,
        catalogOrderId: params.catalogOrderId,
      })
      reset()
      return { success: true, transactions: [result] }
    } catch (err) {
      console.error('[POS Checkout Error]', err)
      return { success: false }
    }
  }

  const processDirectServiceSale = async (params: {
    services?: Array<{
      serviceId: string
      employeeId: string
      assistantEmployeeId?: string | null
      price: number
    }>
    serviceId?: string
    employeeId?: string
    assistantEmployeeId?: string | null
    clientId?: string | null
    serviceAmount: number
    productsAmount?: number
    products: POSProductItem[]
    exchangeRate: number
    tipAmount?: number
    giftCards?: GiftCardBalance[]
  }): Promise<{ success: boolean; transactions?: Array<{ id: string, receipt_code?: string }> }> => {
    const method = paymentMethod.value
    const notes = paymentNotes.value
    const pMethodObj = paymentMethods.value.find(m => m.value === method)
    const paymentCurrency = pMethodObj?.currency ?? otherCurrency.value
    // Cashea: el monto de Cashea se reparte entre los precios de los servicios, proporcional a cada uno.
    const casheaBlock = casheaFor(method)
    if (casheaBlock) {
      const base = params.serviceAmount + (params.productsAmount ?? 0)
      const serviceAmount = params.serviceAmount + (casheaTotal(base) - base)
      const prices = spreadOver((params.services ?? []).map(s => s.price), serviceAmount)
      params = { ...params, serviceAmount, services: params.services?.map((s, i) => ({ ...s, price: prices[i] })) }
    }
    const totalAmount = params.serviceAmount + (params.productsAmount ?? 0)
    const discount = discountFor(params.serviceAmount)
    const payable = cents(totalAmount - discount)

    let breakdown: PaymentBreakdownItem[]
    if (method === 'gift_card') {
      breakdown = buildGiftCardBreakdown(selectedGiftCardIds.value, params.giftCards ?? [], payable)
    } else if (method !== 'mixed') {
      breakdown = [{
        method,
        inputAmount: paymentCurrency === 'VES' ? payable * params.exchangeRate : payable,
        currency: paymentCurrency as 'USD' | 'VES',
        amount: payable,
        bank_id: isBankMethod(method) ? selectedBankId.value : undefined,
        bank_name: isBankMethod(method) ? bankName(selectedBankId.value) : undefined,
      }]
    } else {
      breakdown = paymentsBreakdown.value.map(item => {
        const gcId = item.method === 'gift_card' ? (item.gift_card_id ?? item.giftCardId ?? selectedGiftCardId.value) : undefined
        return {
          ...withUsdAmount(item, params.exchangeRate),
          gift_card_id: gcId,
          giftCardId: gcId,
        }
      })
    }

    breakdown = [...breakdown, ...discountLine(discount)]

    try {
      const result = await directServiceSaleMutation.mutateAsync({
        services: params.services,
        serviceId: params.serviceId,
        employeeId: params.employeeId,
        assistantEmployeeId: params.assistantEmployeeId,
        clientId: params.clientId,
        serviceAmount: params.serviceAmount,
        productsAmount: params.productsAmount ?? 0,
        products: params.products,
        exchangeRate: params.exchangeRate,
        method: method as PaymentMethod,
        notes,
        paymentsBreakdown: breakdown,
        tipAmount: params.tipAmount,
        tipCurrency: tipCurrency.value,
        cashea: casheaBlock,
      })
      reset()
      return { success: true, transactions: [result] }
    } catch {
      return { success: false }
    }
  }

  return {
    paymentMethod,
    otherCurrency,
    paymentNotes,
    tipAmount,
    tipCurrency,
    isProcessing,
    paymentsBreakdown,
    paymentMethods,
    mixedMethods,
    selectMethod,
    addSplit,
    removeSplit,
    processPayment,
    processDirectSale,
    processStandaloneTip,
    processDirectServiceSale,
    reset,
    loadState,
    selectedGiftCardId,
    selectedGiftCardIds,
    addGiftCardSlot,
    removeGiftCardSlot,
    setGiftCardSlot,
    convertGiftCardsToMixed,
    selectedBankId,
    isBankMethod,
    banks,
    paidDate,
    canBackdate,
    discountPercent,
    discountAllowed,
    discountFor,
  }
}
