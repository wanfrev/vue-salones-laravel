export interface PublicCartItem {
  productId: string
  variantId: string | null
  name: string
  variantName: string | null
  unitPrice: number
  quantity: number
  maxQty: number
  taxExempt: boolean
  imageUrl?: string | null
}

export interface CatalogTotals {
  itemCount: number
  subtotal: number
  taxRate: number
  taxAmount: number
  total: number
}

const round2 = (n: number) => Math.round((n + Number.EPSILON) * 100) / 100

export const cartItemKey = (productId: string, variantId: string | null): string =>
  `${productId}:${variantId ?? ''}`

export function calculateCatalogTotals(
  items: PublicCartItem[],
  taxEnabled: boolean,
  taxRate: number,
): CatalogTotals {
  let itemCount = 0
  let subtotal = 0
  let taxableSubtotal = 0

  for (const item of items) {
    const qty = Math.max(0, Number(item.quantity) || 0)
    const price = Math.max(0, Number(item.unitPrice) || 0)
    if (qty <= 0) continue
    const line = round2(qty * price)
    itemCount += qty
    subtotal += line
    if (!item.taxExempt) {
      taxableSubtotal += line
    }
  }

  subtotal = round2(subtotal)
  const effectiveRate = taxEnabled && taxRate > 0 ? Math.min(100, round2(taxRate)) : 0
  const taxAmount = effectiveRate > 0 ? round2(taxableSubtotal * (effectiveRate / 100)) : 0
  const total = round2(subtotal + taxAmount)

  return {
    itemCount,
    subtotal,
    taxRate: effectiveRate,
    taxAmount,
    total,
  }
}

export function upsertCartItem(
  current: PublicCartItem[],
  incoming: Omit<PublicCartItem, 'quantity'>,
  addQty = 1,
): PublicCartItem[] {
  const safeAdd = Math.max(1, Math.round(addQty))
  const key = cartItemKey(incoming.productId, incoming.variantId)
  const idx = current.findIndex(i => cartItemKey(i.productId, i.variantId) === key)

  if (idx === -1) {
    const maxQty = Math.max(1, Math.floor(incoming.maxQty))
    return [
      ...current,
      { ...incoming, maxQty, quantity: Math.min(safeAdd, maxQty) },
    ]
  }

  const next = [...current]
  const existing = next[idx]!
  const maxQty = Math.max(1, Math.floor(incoming.maxQty || existing.maxQty))
  next[idx] = {
    ...existing,
    unitPrice: incoming.unitPrice,
    maxQty,
    quantity: Math.min(existing.quantity + safeAdd, maxQty),
  }
  return next
}

export function setCartItemQuantity(
  current: PublicCartItem[],
  productId: string,
  variantId: string | null,
  quantity: number,
): PublicCartItem[] {
  const key = cartItemKey(productId, variantId)
  if (quantity <= 0) {
    return current.filter(i => cartItemKey(i.productId, i.variantId) !== key)
  }
  return current.map(i => {
    if (cartItemKey(i.productId, i.variantId) !== key) return i
    const clamped = Math.max(1, Math.min(Math.round(quantity), Math.max(1, i.maxQty)))
    return { ...i, quantity: clamped }
  })
}

export function loadStoredCart(slug: string): PublicCartItem[] {
  try {
    const raw = localStorage.getItem(`luma_catalog_cart_${slug}`)
    if (!raw) return []
    const parsed = JSON.parse(raw)
    return Array.isArray(parsed) ? parsed : []
  } catch {
    return []
  }
}

export function saveStoredCart(slug: string, items: PublicCartItem[]): void {
  try {
    if (items.length === 0) {
      localStorage.removeItem(`luma_catalog_cart_${slug}`)
    } else {
      localStorage.setItem(`luma_catalog_cart_${slug}`, JSON.stringify(items))
    }
  } catch { /* ignore storage quota errors */ }
}

export function sanitizeWhatsAppPhone(phone?: string | null): string {
  if (!phone) return ''
  return phone.replace(/\D/g, '')
}

export function buildCatalogWhatsAppUrl(params: {
  storePhone?: string | null
  businessName: string
  orderCode: string
  customerName: string
  deliveryType: 'pickup' | 'delivery'
  deliveryAddress?: string | null
  paymentMethodLabel?: string | null
  items: Array<{ product_name: string; variant_name?: string | null; quantity: number; line_subtotal: number }>
  subtotal: number
  taxAmount: number
  total: number
  vesRate?: number
  showVes?: boolean
}): string | null {
  const cleanPhone = sanitizeWhatsAppPhone(params.storePhone)
  if (!cleanPhone) return null

  const lines: string[] = [
    `Hola *${params.businessName}*, acabo de hacer el pedido *${params.orderCode}*:`,
    '',
    ...params.items.map(i => {
      const label = i.variant_name ? `${i.product_name} (${i.variant_name})` : i.product_name
      return `• ${i.quantity}x ${label} — $${Number(i.line_subtotal).toFixed(2)}`
    }),
    '',
  ]

  if (params.taxAmount > 0) {
    lines.push(`Subtotal: $${params.subtotal.toFixed(2)}`)
    lines.push(`IVA: $${params.taxAmount.toFixed(2)}`)
  }
  const vesText = params.showVes && params.vesRate && params.vesRate > 0
    ? ` (${(params.total * params.vesRate).toLocaleString('es-VE', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} Bs)`
    : ''
  lines.push(`*Total: $${params.total.toFixed(2)}${vesText}*`)
  lines.push('')
  lines.push(`Cliente: ${params.customerName}`)
  lines.push(`Modalidad: ${params.deliveryType === 'delivery' ? 'Delivery' : 'Retiro en tienda'}`)
  if (params.deliveryType === 'delivery' && params.deliveryAddress) {
    lines.push(`Dirección: ${params.deliveryAddress}`)
  }
  if (params.paymentMethodLabel) {
    lines.push(`Pago preferido: ${params.paymentMethodLabel}`)
  }

  return `https://wa.me/${cleanPhone}?text=${encodeURIComponent(lines.join('\n'))}`
}
