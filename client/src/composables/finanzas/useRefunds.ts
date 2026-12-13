import { computed, type Ref } from 'vue'
import { useMutation, useQuery, useQueryClient } from '@tanstack/vue-query'
import { apiRequest } from '../../lib/api'
import { useNotification } from '../common/useNotification'
import { translateError } from '../../lib/errors'

export interface RefundTransactionItem {
  product_id: string
  variant_id: string | null
  product_name: string
  variant_name: string | null
  quantity_sold: number
  quantity_refunded: number
  quantity_available: number
  unit_price: number
  unit_cost: number
}

export interface RefundRecordItem {
  id: string
  product_id: string
  variant_id: string | null
  quantity: number
  unit_price: number
  restock: boolean
  line_amount: number
  product?: { id: string; name: string } | null
  variant?: { id: string; name: string } | null
}

export interface RefundRecord {
  id: string
  reason: string | null
  refund_method: string
  currency: 'USD' | 'VES'
  exchange_rate_used: number
  subtotal_refunded: number
  discount_reversed: number
  tax_reversed: number
  total_refunded: number
  created_at: string
  creator?: { id: string; full_name: string } | null
  items: RefundRecordItem[]
}

export interface TransactionRefundsResponse {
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
}

export interface CreateRefundPayload {
  transactionId: string
  items: Array<{
    product_id: string
    variant_id: string | null
    quantity: number
    restock: boolean
  }>
  refund_method: string
  currency: 'USD' | 'VES'
  exchange_rate_used?: number
  reason?: string | null
}

export function useTransactionRefunds(transactionId: Ref<string | null>) {
  return useQuery({
    queryKey: computed(() => ['transaction-refunds', transactionId.value]),
    queryFn: () => apiRequest<TransactionRefundsResponse>('GET', `/pos/transactions/${transactionId.value}/refunds`),
    enabled: computed(() => !!transactionId.value),
    staleTime: 0,
  })
}

export function useCreateRefund() {
  const queryClient = useQueryClient()
  const { success, error: showError } = useNotification()

  return useMutation({
    mutationFn: (payload: CreateRefundPayload) =>
      apiRequest<RefundRecord>('POST', `/pos/transactions/${payload.transactionId}/refunds`, {
        items: payload.items,
        refund_method: payload.refund_method,
        currency: payload.currency,
        exchange_rate_used: payload.exchange_rate_used,
        reason: payload.reason || null,
      }),
    onSuccess: async () => {
      await Promise.allSettled([
        queryClient.invalidateQueries({ queryKey: ['transaction-refunds'], exact: false }),
        queryClient.invalidateQueries({ queryKey: ['finanzas-summary'], exact: false }),
        queryClient.invalidateQueries({ queryKey: ['finanzas-transactions'], exact: false }),
        queryClient.invalidateQueries({ queryKey: ['finanzas-product-sales'], exact: false }),
        queryClient.invalidateQueries({ queryKey: ['inventario'], exact: false }),
        queryClient.invalidateQueries({ queryKey: ['productos'], exact: false }),
        queryClient.invalidateQueries({ queryKey: ['pos-products'], exact: false }),
        queryClient.invalidateQueries({ queryKey: ['daily-reports'], exact: false }),
      ])
      success('Devolución registrada correctamente')
    },
    onError: (err) => {
      showError(translateError(err, 'No se pudo registrar la devolución'))
    },
  })
}
