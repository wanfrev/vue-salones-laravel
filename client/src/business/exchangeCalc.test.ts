import { describe, expect, it } from 'vitest'
import { calculateExchangeSummary } from './exchangeCalc'

describe('exchangeCalc', () => {
  it('detecta cambio parejo cuando lo devuelto y lo nuevo cuestan igual', () => {
    const res = calculateExchangeSummary({
      returnedLines: [
        { productId: 'p1', variantId: 'v-m', quantity: 1, unitPrice: 25, maxQuantity: 1, restock: true },
      ],
      newLines: [
        { productId: 'p1', variantId: 'v-l', productName: 'Franela', variantName: 'L', quantity: 1, unitPrice: 25, maxQuantity: 4, taxExempt: false },
      ],
      originalSubtotal: 25,
      originalDiscountAmount: 0,
      originalTaxAmount: 0,
      originalTotalAmount: 25,
      alreadyRefundedAmount: 0,
      taxEnabled: false,
      taxRate: 0,
    })

    expect(res.direction).toBe('even')
    expect(res.differenceAmount).toBe(0)
    expect(res.canProceed).toBe(true)
  })

  it('calcula diferencia a cobrar cuando el producto nuevo cuesta más', () => {
    const res = calculateExchangeSummary({
      returnedLines: [
        { productId: 'p1', variantId: null, quantity: 1, unitPrice: 20, maxQuantity: 1, restock: true },
      ],
      newLines: [
        { productId: 'p2', variantId: null, productName: 'Pantalón', variantName: null, quantity: 1, unitPrice: 30, maxQuantity: 5, taxExempt: false },
      ],
      originalSubtotal: 20,
      originalDiscountAmount: 0,
      originalTaxAmount: 0,
      originalTotalAmount: 20,
      alreadyRefundedAmount: 0,
      taxEnabled: false,
      taxRate: 0,
    })

    expect(res.direction).toBe('customer_pays')
    expect(res.differenceAmount).toBe(10)
    expect(res.returnedTotal).toBe(20)
    expect(res.newTotal).toBe(30)
  })

  it('calcula diferencia a devolver al cliente cuando el producto nuevo cuesta menos', () => {
    const res = calculateExchangeSummary({
      returnedLines: [
        { productId: 'p1', variantId: null, quantity: 1, unitPrice: 40, maxQuantity: 1, restock: true },
      ],
      newLines: [
        { productId: 'p2', variantId: null, productName: 'Gorra', variantName: null, quantity: 1, unitPrice: 25, maxQuantity: 3, taxExempt: false },
      ],
      originalSubtotal: 40,
      originalDiscountAmount: 0,
      originalTaxAmount: 0,
      originalTotalAmount: 40,
      alreadyRefundedAmount: 0,
      taxEnabled: false,
      taxRate: 0,
    })

    expect(res.direction).toBe('store_refunds')
    expect(res.differenceAmount).toBe(15)
  })

  it('reversa descuento e IVA proporcional de la factura y aplica IVA solo a nuevos productos no exentos', () => {
    // Factura original: subtotal $100, descuento $10 (10%), IVA 16% sobre $90 = $14.40, total $104.40
    // Devuelve mitad ($50): crédito = $50 - $5 + $7.20 = $52.20
    // Se lleva 1 gravado ($50 -> IVA $8) + 1 exento ($10 -> IVA $0) => total nuevo = $68.00
    // Diferencia: $68.00 - $52.20 = $15.80 a pagar por el cliente
    const res = calculateExchangeSummary({
      returnedLines: [
        { productId: 'p1', variantId: null, quantity: 1, unitPrice: 50, maxQuantity: 2, restock: true },
      ],
      newLines: [
        { productId: 'p2', variantId: null, productName: 'Chaqueta', variantName: null, quantity: 1, unitPrice: 50, maxQuantity: 5, taxExempt: false },
        { productId: 'p3', variantId: null, productName: 'Libro', variantName: null, quantity: 1, unitPrice: 10, maxQuantity: 5, taxExempt: true },
      ],
      originalSubtotal: 100,
      originalDiscountAmount: 10,
      originalTaxAmount: 14.4,
      originalTotalAmount: 104.4,
      alreadyRefundedAmount: 0,
      taxEnabled: true,
      taxRate: 16,
    })

    expect(res.returnedDiscountReversed).toBe(5)
    expect(res.returnedTaxReversed).toBe(7.2)
    expect(res.returnedTotal).toBe(52.2)
    expect(res.newSubtotal).toBe(60)
    expect(res.newTaxAmount).toBe(8)
    expect(res.newTotal).toBe(68)
    expect(res.direction).toBe('customer_pays')
    expect(res.differenceAmount).toBe(15.8)
  })
})
