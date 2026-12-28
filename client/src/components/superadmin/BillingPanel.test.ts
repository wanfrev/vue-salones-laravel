import { beforeEach, describe, expect, it, vi } from 'vitest'
import { mount, flushPromises } from '@vue/test-utils'
import { createPinia } from 'pinia'
import { QueryClient, VueQueryPlugin } from '@tanstack/vue-query'
import type { BusinessBillingData } from '../../lib/billing'

const apiRequestMock = vi.fn()
vi.mock('../../lib/api', () => ({
  apiRequest: (...args: unknown[]) => apiRequestMock(...args),
}))

import BillingPanel from './BillingPanel.vue'

function mountPanel(billingData: BusinessBillingData) {
  apiRequestMock.mockResolvedValueOnce(billingData)
  const queryClient = new QueryClient({
    defaultOptions: { queries: { retry: false } },
  })
  return mount(BillingPanel, {
    props: { businessId: 'b1' },
    global: {
      plugins: [createPinia(), [VueQueryPlugin, { queryClient }]],
    },
  })
}

const configuredData: BusinessBillingData = {
  plan: {
    enabled: true,
    currency: 'USD',
    trial_ends_on: '2026-11-20',
    initial_amount: null,
    cycle: 'monthly',
    recurring_amount: 30,
    next_due_on: '2026-12-20',
    next_is_initial: false,
    remind_days_before: [5, 3, 1],
    payment_instructions: 'Pago móvil 0102',
    custom_message: null,
  },
  amount_due: 30,
  today: '2026-12-28',
  notice_today: {
    status: 'overdue',
    kind: 'recurring',
    in_trial: false,
    amount: 30,
    currency: 'USD',
    due_on: '2026-12-20',
    days_left: 0,
    days_overdue: 8,
    cycle: 'monthly',
    payment_instructions: 'Pago móvil 0102',
    custom_message: null,
    dismissible: false,
  },
  payments: [],
}

describe('BillingPanel', () => {
  beforeEach(() => {
    apiRequestMock.mockReset()
  })

  it('muestra el registro de pago arriba y oculta la configuración cuando ya hay plan', async () => {
    const wrapper = mountPanel(configuredData)
    await flushPromises()

    expect(wrapper.text()).toContain('Registrar pago')
    expect(wrapper.text()).toContain('Vencido hace 8 días')
    expect((wrapper.find('[data-testid="payment-next-due"]').element as HTMLInputElement).value).toBe('2027-01-20')
    expect(wrapper.find('[data-testid="billing-config-form"]').exists()).toBe(false)

    await wrapper.findAll('button').find(b => b.text().includes('Configurar plan'))!.trigger('click')
    expect(wrapper.find('[data-testid="billing-config-form"]').exists()).toBe(true)
  })

  it('abre la configuración automáticamente si el negocio aún no tiene plan', async () => {
    const wrapper = mountPanel({
      plan: null,
      amount_due: null,
      today: '2026-12-28',
      notice_today: null,
      payments: [],
    })
    await flushPromises()

    expect(wrapper.text()).toContain('Sin plan de cobro configurado')
    expect(wrapper.find('[data-testid="billing-config-form"]').exists()).toBe(true)
    expect(wrapper.text()).toContain('Activar mes gratis')
  })
})
