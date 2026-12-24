import { computed, type Ref } from 'vue'
import { useMutation, useQuery, useQueryClient } from '@tanstack/vue-query'
import { apiRequest } from '../../lib/api'
import { useNotification } from '../common/useNotification'
import { translateError } from '../../lib/errors'
import type { RefundRecord, RefundTransactionItem } from './useRefunds'

export interface ExchangeItemRecord {
  id: string
  direction: 'returned' | 'new'
  product_id: string
  variant_id: string | null
  quantity: number
  unit_price: number
  unit_cost: number
  restock: boolean
  line_amount: number
  product?: { id: string; name: string } | null
  variant?: { id: string; name: string } | null
}

export interface ExchangeRecord {
  id: string
  original_transaction_id: string
  difference_transaction_id: string | null
  difference_refund_id: string | null
  direction: 'even' | 'customer_pays' | 'store_refunds'
  returned_subtotal: number
  returned_discount_reversed: number
  returned_tax_reversed: number
  returned_total: number
  new_subtotal: number
  new_tax_rate: number
  new_tax_amount: number
  new_total: number
  difference_amount: number
  payment_method: string | null
  currency: 'USD' | 'VES'
  exchange_rate_used: number
  reason: string | null
  created_at: string
  creator?: { id: string; full_name: string } | null
  items: ExchangeItemRecord[]
}

export interface TransactionExchangesResponse {
  transaction: {
    id: string
    receipt_code: string | null
    total_amount: number
    subtotal_amount: number
    discount_amount: number
    tax_amount: number
    tax_rate: number
    method: string
    exchange_rate_used: number
    paid_at: string | null
    already_refunded_amount: number
  }
  items: RefundTransactionItem[]
  refunds: RefundRecord[]
  exchanges: ExchangeRecord[]
  tax_config: {
    tax_enabled: boolean
    tax_rate: number
  }
}

export interface CreateExchangePayload {
  transactionId: string
  returned_items: Array<{
    product_id: string
    variant_id: string | null
    quantity: number
    restock: boolean
  }>
  new_items: Array<{
    product_id: string
    variant_id: string | null
    quantity: number
  }>
  payment_method: string | null
  currency: 'USD' | 'VES'
  exchange_rate_used?: number
  reason?: string | null
}

export function useTransactionExchanges(transactionId: Ref<string | null>) {
  return useQuery({
    queryKey: computed(() => ['transaction-exchanges', transactionId.value]),
    queryFn: () => apiRequest<TransactionExchangesResponse>('GET', `/pos/transactions/${transactionId.value}/exchanges`),
    enabled: computed(() => !!transactionId.value),
    staleTime: 0,
  })
}

export function useCreateExchange() {
  const queryClient = useQueryClient()
  const { success, error: showError } = useNotification()

  return useMutation({
    mutationFn: (payload: CreateExchangePayload) =>
      apiRequest<ExchangeRecord>('POST', `/pos/transactions/${payload.transactionId}/exchanges`, {
        returned_items: payload.returned_items,
        new_items: payload.new_items,
        payment_method: payload.payment_method,
        currency: payload.currency,
        exchange_rate_used: payload.exchange_rate_used,
        reason: payload.reason || null,
      }),
    onSuccess: async () => {
      await Promise.allSettled([
        queryClient.invalidateQueries({ queryKey: ['transaction-exchanges'], exact: false }),
        queryClient.invalidateQueries({ queryKey: ['transaction-refunds'], exact: false }),
        queryClient.invalidateQueries({ queryKey: ['finanzas-summary'], exact: false }),
        queryClient.invalidateQueries({ queryKey: ['finanzas-transactions'], exact: false }),
        queryClient.invalidateQueries({ queryKey: ['finanzas-product-sales'], exact: false }),
        queryClient.invalidateQueries({ queryKey: ['inventario'], exact: false }),
        queryClient.invalidateQueries({ queryKey: ['productos'], exact: false }),
        queryClient.invalidateQueries({ queryKey: ['pos-products'], exact: false }),
        queryClient.invalidateQueries({ queryKey: ['daily-reports'], exact: false }),
      ])
      success('Cambio registrado correctamente')
    },
    onError: (err) => {
      showError(translateError(err, 'No se pudo registrar el cambio'))
    },
  })
}
