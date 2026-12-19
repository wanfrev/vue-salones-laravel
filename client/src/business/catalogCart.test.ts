import { describe, expect, it } from 'vitest'
import {
  buildCatalogWhatsAppUrl,
  calculateCatalogTotals,
  setCartItemQuantity,
  upsertCartItem,
  type PublicCartItem,
} from './catalogCart'

describe('catalogCart', () => {
  it('calcula subtotal, IVA excluyendo exentos y total correctamente', () => {
    const items: PublicCartItem[] = [
      {
        productId: 'p1',
        variantId: null,
        name: 'Camisa',
        variantName: null,
        unitPrice: 25,
        quantity: 2,
        maxQty: 10,
        taxExempt: false,
      },
      {
        productId: 'p2',
        variantId: null,
        name: 'Libro exento',
        variantName: null,
        unitPrice: 10,
        quantity: 1,
        maxQty: 5,
        taxExempt: true,
      },
    ]

    const res = calculateCatalogTotals(items, true, 16)
    expect(res.itemCount).toBe(3)
    expect(res.subtotal).toBe(60)
    // IVA 16% solo sobre $50 gravables = $8.00
    expect(res.taxRate).toBe(16)
    expect(res.taxAmount).toBe(8)
    expect(res.total).toBe(68)
  })

  it('no aplica IVA cuando está desactivado', () => {
    const items: PublicCartItem[] = [
      {
        productId: 'p1',
        variantId: 'v1',
        name: 'Zapato',
        variantName: 'Talla 40',
        unitPrice: 40,
        quantity: 2,
        maxQty: 3,
        taxExempt: false,
      },
    ]

    const res = calculateCatalogTotals(items, false, 16)
    expect(res.subtotal).toBe(80)
    expect(res.taxAmount).toBe(0)
    expect(res.total).toBe(80)
  })

  it('respeta el tope de stock al agregar y actualizar cantidades, y elimina en 0', () => {
    let cart: PublicCartItem[] = []
    cart = upsertCartItem(cart, {
      productId: 'p1',
      variantId: null,
      name: 'Gorra',
      variantName: null,
      unitPrice: 15,
      maxQty: 2,
      taxExempt: false,
    }, 1)
    expect(cart).toHaveLength(1)
    expect(cart[0]!.quantity).toBe(1)

    cart = upsertCartItem(cart, {
      productId: 'p1',
      variantId: null,
      name: 'Gorra',
      variantName: null,
      unitPrice: 15,
      maxQty: 2,
      taxExempt: false,
    }, 5)
    expect(cart[0]!.quantity).toBe(2)

    cart = setCartItemQuantity(cart, 'p1', null, 0)
    expect(cart).toHaveLength(0)
  })

  it('construye enlace wa.me con detalle del pedido y modalidad', () => {
    const url = buildCatalogWhatsAppUrl({
      storePhone: '+58 414-1234567',
      businessName: 'Tienda Norte',
      orderCode: 'PED-0012',
      customerName: 'Ana López',
      deliveryType: 'delivery',
      deliveryAddress: 'Av. Principal #10',
      paymentMethodLabel: 'Pago Móvil (Bs)',
      items: [
        { product_name: 'Camisa', variant_name: 'M', quantity: 2, line_subtotal: 40 },
      ],
      subtotal: 40,
      taxAmount: 6.4,
      total: 46.4,
      vesRate: 50,
      showVes: true,
    })

    expect(url).toContain('https://wa.me/584141234567?text=')
    const decoded = decodeURIComponent(url!.split('text=')[1]!)
    expect(decoded).toContain('PED-0012')
    expect(decoded).toContain('2x Camisa (M)')
    expect(decoded).toContain('$46.40')
    expect(decoded).toContain('Av. Principal #10')
  })
})
