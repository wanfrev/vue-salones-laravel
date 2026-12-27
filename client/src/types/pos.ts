import type { PaymentMethod } from './database'

export interface POSProductItem {
  productId: string
  productName: string
  availableQty: number
  variantId: string | null
  variantName: string | null
  quantity: number
  unitPrice: number
  unitCost: number
  subtotal: number
  unitPrice1?: number
  unitPrice2?: number | null
  priceIndex?: 1 | 2
  taxExempt?: boolean
}

export interface POSTransaction {
  appointmentId: string
  amount: number
  method: PaymentMethod
  products: POSProductItem[]
  notes: string
}

export interface PaymentBreakdownItem {
  /** `descuento` no es un método de pago: es la línea del descuento por % (ver composables/pos/usePOSPayment). */
  method: PaymentMethod | 'descuento'
  /** Solo en la línea `descuento`: el porcentaje aplicado. */
  percentage?: number
  inputAmount: number
  currency: 'USD' | 'VES'
  amount: number
  gift_card_id?: string | null
  giftCardId?: string | null
  bank_id?: string | null
  bank_name?: string | null
}

export interface TipAllocationItem {
  employee_id: string
  amount: number
  employee_name?: string
}
