import { describe, it, expect } from 'vitest'
import {
  allocateGiftCards,
  buildGiftCardBreakdown,
  distributeBreakdownAcrossShares,
  validateMixedGiftCardSplits,
} from './giftCardAllocation'
import type { PaymentBreakdownItem } from '../types/pos'

describe('allocateGiftCards', () => {
  it('asigna exactamente $5 + $20 para cubrir una cita de $25', () => {
    const res = allocateGiftCards(
      ['gc-5', 'gc-20'],
      [
        { id: 'gc-5', amount: 5 },
        { id: 'gc-20', amount: 20 },
      ],
      25,
    )

    expect(res.totalAvailable).toBe(25)
    expect(res.totalUsed).toBe(25)
    expect(res.shortfall).toBe(0)
    expect(res.allocations).toEqual([
      { id: 'gc-5', available: 5, used: 5, remainingAfter: 0 },
      { id: 'gc-20', available: 20, used: 20, remainingAfter: 0 },
    ])
  })

  it('deja saldo remanente en la última tarjeta cuando sobra dinero ($5 + $30 para $25)', () => {
    const res = allocateGiftCards(
      ['gc-5', 'gc-30'],
      [
        { id: 'gc-5', amount: 5 },
        { id: 'gc-30', amount: 30 },
      ],
      25,
    )

    expect(res.totalAvailable).toBe(35)
    expect(res.totalUsed).toBe(25)
    expect(res.shortfall).toBe(0)
    expect(res.allocations).toEqual([
      { id: 'gc-5', available: 5, used: 5, remainingAfter: 0 },
      { id: 'gc-30', available: 30, used: 20, remainingAfter: 10 },
    ])
  })

  it('no consume una tercera tarjeta si las dos primeras ya cubren el total', () => {
    const cards = [
      { id: 'gc-10', amount: 10 },
      { id: 'gc-20', amount: 20 },
      { id: 'gc-15', amount: 15 },
    ]
    const res = allocateGiftCards(['gc-10', 'gc-20', 'gc-15'], cards, 25)
    const breakdown = buildGiftCardBreakdown(['gc-10', 'gc-20', 'gc-15'], cards, 25)

    expect(res.allocations[2]).toEqual({ id: 'gc-15', available: 15, used: 0, remainingAfter: 15 })
    expect(breakdown).toHaveLength(2)
    expect(breakdown.map(b => [b.gift_card_id, b.amount])).toEqual([
      ['gc-10', 10],
      ['gc-20', 15],
    ])
  })

  it('calcula el faltante cuando las tarjetas combinadas no alcanzan ($5 + $10 para $25)', () => {
    const res = allocateGiftCards(
      ['gc-5', 'gc-10'],
      [
        { id: 'gc-5', amount: 5 },
        { id: 'gc-10', amount: 10 },
      ],
      25,
    )

    expect(res.totalAvailable).toBe(15)
    expect(res.totalUsed).toBe(15)
    expect(res.shortfall).toBe(10)
  })

  it('deduplica IDs repetidos preservando el orden', () => {
    const res = allocateGiftCards(
      ['gc-5', '', 'gc-5', 'gc-20'],
      [
        { id: 'gc-5', amount: 5 },
        { id: 'gc-20', amount: 20 },
      ],
      25,
    )

    expect(res.allocations).toHaveLength(2)
    expect(res.totalUsed).toBe(25)
    expect(res.shortfall).toBe(0)
  })
})

describe('buildGiftCardBreakdown', () => {
  it('genera una línea por cada tarjeta con gift_card_id y giftCardId', () => {
    const breakdown = buildGiftCardBreakdown(
      ['gc-5', 'gc-20'],
      [
        { id: 'gc-5', amount: 5 },
        { id: 'gc-20', amount: 20 },
      ],
      25,
    )

    expect(breakdown).toEqual([
      { method: 'gift_card', currency: 'USD', inputAmount: 5, amount: 5, gift_card_id: 'gc-5', giftCardId: 'gc-5' },
      { method: 'gift_card', currency: 'USD', inputAmount: 20, amount: 20, gift_card_id: 'gc-20', giftCardId: 'gc-20' },
    ])
  })

  it('suma el shortfall al último ítem si se fuerza cobro solo con gift card insuficiente', () => {
    const breakdown = buildGiftCardBreakdown(
      ['gc-5', 'gc-10'],
      [
        { id: 'gc-5', amount: 5 },
        { id: 'gc-10', amount: 10 },
      ],
      25,
    )

    expect(breakdown.map(b => [b.gift_card_id, b.amount])).toEqual([
      ['gc-5', 5],
      ['gc-10', 20],
    ])
    expect(breakdown.reduce((s, b) => s + b.amount, 0)).toBe(25)
  })
})

describe('distributeBreakdownAcrossShares', () => {
  it('reparte 2 Gift Cards ($5 + $20) entre 3 citas ($8.33, $8.33, $8.34) sin deriva de $0.01', () => {
    const breakdown: PaymentBreakdownItem[] = [
      { method: 'gift_card', currency: 'USD', inputAmount: 5, amount: 5, gift_card_id: 'gc-5', giftCardId: 'gc-5' },
      { method: 'gift_card', currency: 'USD', inputAmount: 20, amount: 20, gift_card_id: 'gc-20', giftCardId: 'gc-20' },
    ]
    const distributed = distributeBreakdownAcrossShares(breakdown, [8.33, 8.33, 8.34])

    expect(distributed).toHaveLength(3)
    const gc5Sum = Math.round(distributed.reduce((s, list) => s + list[0].amount, 0) * 100) / 100
    const gc20Sum = Math.round(distributed.reduce((s, list) => s + list[1].amount, 0) * 100) / 100
    expect(gc5Sum).toBe(5)
    expect(gc20Sum).toBe(20)
  })
})

describe('validateMixedGiftCardSplits', () => {
  const cards = [
    { id: 'gc-5', amount: 5 },
    { id: 'gc-10', amount: 10 },
  ]

  it('detecta filas gift_card sin tarjeta seleccionada', () => {
    const res = validateMixedGiftCardSplits(
      [{ method: 'gift_card', currency: 'USD', inputAmount: 5, amount: 5 }],
      cards,
      50,
    )
    expect(res.valid).toBe(false)
    expect(res.missingCardIndices).toEqual([0])
  })

  it('detecta exceso de saldo al usar la misma tarjeta en dos filas', () => {
    const res = validateMixedGiftCardSplits(
      [
        { method: 'gift_card', currency: 'USD', inputAmount: 4, amount: 4, gift_card_id: 'gc-5' },
        { method: 'gift_card', currency: 'USD', inputAmount: 3, amount: 3, gift_card_id: 'gc-5' },
      ],
      cards,
      50,
    )
    expect(res.valid).toBe(false)
    expect(res.exceededCardIds['gc-5']).toEqual({ assigned: 7, available: 5 })
  })

  it('acepta 2 Gift Cards distintas + efectivo dentro del saldo', () => {
    const res = validateMixedGiftCardSplits(
      [
        { method: 'gift_card', currency: 'USD', inputAmount: 5, amount: 5, gift_card_id: 'gc-5' },
        { method: 'gift_card', currency: 'USD', inputAmount: 10, amount: 10, gift_card_id: 'gc-10' },
        { method: 'cash', currency: 'USD', inputAmount: 10, amount: 10 },
      ],
      cards,
      50,
    )
    expect(res.valid).toBe(true)
    expect(res.missingCardIndices).toEqual([])
    expect(res.exceededCardIds).toEqual({})
  })
})
