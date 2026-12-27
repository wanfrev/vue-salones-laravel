import { describe, it, expect, vi, beforeEach } from 'vitest'
import { defineComponent, h, ref } from 'vue'
import { mount, flushPromises } from '@vue/test-utils'
import { QueryClient, VueQueryPlugin } from '@tanstack/vue-query'

const api = vi.hoisted(() => ({
  recordSale: vi.fn(),
  recordDirectSale: vi.fn(),
  recordDirectServiceSale: vi.fn(),
  recordStandaloneTip: vi.fn(),
}))
const store = vi.hoisted(() => ({ features: { gift_cards: true } as Record<string, boolean> }))

vi.mock('../../services/posService', () => ({
  ...api,
  posKeys: { pending: () => ['pos-pending'], products: () => ['pos-products'] },
}))
vi.mock('../common/useAuth', () => ({ useAuth: () => ({ authStore: { businessId: 'b1', role: 'admin' } }) }))
vi.mock('../common/useNotification', () => ({ useNotification: () => ({ success: vi.fn(), error: vi.fn() }) }))
vi.mock('../../store/business', () => ({ useBusinessStore: () => ({ currentBranchId: null, nicheType: 'salon', features: store.features }) }))
vi.mock('../finanzas/useBanks', () => ({ useBanks: () => ({ banks: ref([]) }) }))

import { usePOSPayment } from './usePOSPayment'

function setup() {
  let pos!: ReturnType<typeof usePOSPayment>
  const Host = defineComponent({ setup() { pos = usePOSPayment(); return () => h('div') } })
  mount(Host, { global: { plugins: [[VueQueryPlugin, { queryClient: new QueryClient() }]] } })
  return pos
}

beforeEach(() => {
  for (const fn of Object.values(api)) fn.mockReset().mockResolvedValue({ id: 'tx' })
  store.features = { gift_cards: true }
  localStorage.clear()
})

describe('usePOSPayment — múltiples Gift Cards', () => {
  it('paga una cita de $25 usando dos Gift Cards ($5 + $20) en modo gift_card', async () => {
    const pos = setup()
    pos.selectMethod('gift_card')
    pos.setGiftCardSlot(0, 'gc-5')
    pos.addGiftCardSlot()
    pos.setGiftCardSlot(1, 'gc-20')

    await pos.processPayment({
      appointmentId: 'a1',
      serviceAmount: 25,
      productsAmount: 0,
      products: [],
      exchangeRate: 50,
      tipAmount: 0,
      giftCards: [
        { id: 'gc-5', amount: 5 },
        { id: 'gc-20', amount: 20 },
      ],
    })
    await flushPromises()

    const [call] = api.recordSale.mock.calls.map(c => c[0] as Record<string, any>)
    expect(call.method).toBe('gift_card')
    expect(call.paymentsBreakdown).toEqual([
      { method: 'gift_card', currency: 'USD', inputAmount: 5, amount: 5, gift_card_id: 'gc-5', giftCardId: 'gc-5' },
      { method: 'gift_card', currency: 'USD', inputAmount: 20, amount: 20, gift_card_id: 'gc-20', giftCardId: 'gc-20' },
    ])
  })

  it('reparte 2 Gift Cards ($5 + $20) en un grupo de 3 citas ($8.33, $8.33, $8.34) sin deriva de centavos', async () => {
    const pos = setup()
    pos.selectMethod('gift_card')
    pos.setGiftCardSlot(0, 'gc-5')
    pos.addGiftCardSlot()
    pos.setGiftCardSlot(1, 'gc-20')

    await pos.processPayment({
      appointmentId: 'a1',
      serviceAmount: 25,
      productsAmount: 0,
      products: [],
      exchangeRate: 50,
      tipAmount: 0,
      isGroup: true,
      groupIds: ['a1', 'a2', 'a3'],
      groupPrice: 25,
      members: [
        { employeeId: 'e1', price: 8.33 },
        { employeeId: 'e1', price: 8.33 },
        { employeeId: 'e1', price: 8.34 },
      ],
      giftCards: [
        { id: 'gc-5', amount: 5 },
        { id: 'gc-20', amount: 20 },
      ],
    })
    await flushPromises()

    expect(api.recordSale).toHaveBeenCalledTimes(3)
    const calls = api.recordSale.mock.calls.map(c => c[0] as Record<string, any>)
    const gc5Total = Math.round(
      calls.reduce((sum, c) => sum + (c.paymentsBreakdown.find((b: any) => b.gift_card_id === 'gc-5')?.amount ?? 0), 0) * 100,
    ) / 100
    const gc20Total = Math.round(
      calls.reduce((sum, c) => sum + (c.paymentsBreakdown.find((b: any) => b.gift_card_id === 'gc-20')?.amount ?? 0), 0) * 100,
    ) / 100
    expect(gc5Total).toBe(5)
    expect(gc20Total).toBe(20)
  })

  it('convierte Gift Cards insuficientes ($5 + $10 para $25) a pago mixto con faltante en efectivo', () => {
    const pos = setup()
    pos.selectMethod('gift_card')
    pos.setGiftCardSlot(0, 'gc-5')
    pos.addGiftCardSlot()
    pos.setGiftCardSlot(1, 'gc-10')

    pos.convertGiftCardsToMixed(
      [
        { id: 'gc-5', amount: 5 },
        { id: 'gc-10', amount: 10 },
      ],
      25,
    )

    expect(pos.paymentMethod.value).toBe('mixed')
    expect(pos.selectedGiftCardIds.value).toEqual([])
    expect(pos.paymentsBreakdown.value).toEqual([
      { method: 'gift_card', currency: 'USD', inputAmount: 5, amount: 5, gift_card_id: 'gc-5', giftCardId: 'gc-5' },
      { method: 'gift_card', currency: 'USD', inputAmount: 10, amount: 10, gift_card_id: 'gc-10', giftCardId: 'gc-10' },
      { method: 'cash', currency: 'USD', inputAmount: 10, amount: 10 },
    ])
  })

  it('preserva cada gift_card_id individual en pago mixto en cita, venta directa y servicio directo', async () => {
    const pos = setup()
    const splits = [
      { method: 'gift_card' as const, currency: 'USD' as const, inputAmount: 5, amount: 5, gift_card_id: 'gc-5', giftCardId: 'gc-5' },
      { method: 'gift_card' as const, currency: 'USD' as const, inputAmount: 10, amount: 10, gift_card_id: 'gc-10', giftCardId: 'gc-10' },
      { method: 'cash' as const, currency: 'USD' as const, inputAmount: 10, amount: 10 },
    ]

    pos.selectMethod('mixed')
    pos.paymentsBreakdown.value = splits.map(s => ({ ...s }))
    await pos.processPayment({ appointmentId: 'a1', serviceAmount: 25, productsAmount: 0, products: [], exchangeRate: 50, tipAmount: 0 })

    pos.selectMethod('mixed')
    pos.paymentsBreakdown.value = splits.map(s => ({ ...s }))
    await pos.processDirectSale({ totalAmount: 25, products: [], exchangeRate: 50 })

    pos.selectMethod('mixed')
    pos.paymentsBreakdown.value = splits.map(s => ({ ...s }))
    await pos.processDirectServiceSale({ serviceAmount: 25, products: [], exchangeRate: 50 })

    await flushPromises()

    const expectIds = (breakdown: any[]) =>
      breakdown.map(b => [b.method, b.gift_card_id ?? null, b.amount])

    expect(expectIds(api.recordSale.mock.calls[0][0].paymentsBreakdown)).toEqual([
      ['gift_card', 'gc-5', 5],
      ['gift_card', 'gc-10', 10],
      ['cash', null, 10],
    ])
    expect(expectIds(api.recordDirectSale.mock.calls[0][0].paymentsBreakdown)).toEqual([
      ['gift_card', 'gc-5', 5],
      ['gift_card', 'gc-10', 10],
      ['cash', null, 10],
    ])
    expect(expectIds(api.recordDirectServiceSale.mock.calls[0][0].paymentsBreakdown)).toEqual([
      ['gift_card', 'gc-5', 5],
      ['gift_card', 'gc-10', 10],
      ['cash', null, 10],
    ])
  })
})
