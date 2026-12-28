import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { defineComponent, nextTick } from 'vue'
import { mount, flushPromises } from '@vue/test-utils'
import { QueryClient, VueQueryPlugin } from '@tanstack/vue-query'
import { createPinia, setActivePinia } from 'pinia'
import type { BillingNotice } from '../../lib/billing'

const apiRequestMock = vi.fn()
const authState = {
  role: 'admin' as string | null,
  profile: { business_id: 'biz-1' } as { business_id: string | null } | null,
}

vi.mock('../../lib/api', () => ({
  apiRequest: (...args: unknown[]) => apiRequestMock(...args),
}))

vi.mock('../../store/auth', () => ({
  useAuthStore: () => authState,
}))

import { useBillingNotice } from './useBillingNotice'

const overdueNotice: BillingNotice = {
  status: 'overdue',
  kind: 'recurring',
  in_trial: false,
  amount: 30,
  currency: 'USD',
  due_on: '2026-11-20',
  days_left: 0,
  days_overdue: 5,
  cycle: 'monthly',
  payment_instructions: null,
  custom_message: null,
  dismissible: false,
}

function mountNotice(queryClient: QueryClient) {
  let result!: ReturnType<typeof useBillingNotice>
  const Wrapper = defineComponent({
    setup() {
      result = useBillingNotice()
      return () => null
    },
  })
  const wrapper = mount(Wrapper, {
    global: {
      plugins: [[VueQueryPlugin, { queryClient }]],
    },
  })
  return { wrapper, result }
}

describe('useBillingNotice', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
    apiRequestMock.mockReset()
    authState.role = 'admin'
    authState.profile = { business_id: 'biz-1' }
    localStorage.clear()
  })

  afterEach(() => {
    vi.restoreAllMocks()
  })

  it('configura refetch automático y limpia el aviso al recibir 204 (null)', async () => {
    const queryClient = new QueryClient({
      defaultOptions: {
        queries: {
          retry: false,
          refetchOnWindowFocus: false,
          refetchOnReconnect: false,
          staleTime: 10 * 60 * 1000,
        },
      },
    })

    apiRequestMock.mockResolvedValueOnce(overdueNotice)
    const { wrapper, result } = mountNotice(queryClient)
    await flushPromises()

    expect(apiRequestMock).toHaveBeenCalledWith('GET', '/billing/notice')
    expect(result.notice.value).toEqual(overdueNotice)

    const query = queryClient.getQueryCache().find({ queryKey: ['billing-notice', 'biz-1'], exact: true })
    expect(query).toBeDefined()
    const opts = query!.options as {
      staleTime?: number
      refetchOnWindowFocus?: boolean
      refetchOnReconnect?: boolean
      refetchInterval?: number
    }
    expect(opts.staleTime).toBe(0)
    expect(opts.refetchOnWindowFocus).toBe(true)
    expect(opts.refetchOnReconnect).toBe(true)
    expect(opts.refetchInterval).toBe(5 * 60 * 1000)

    apiRequestMock.mockResolvedValueOnce(null)
    await queryClient.invalidateQueries({ queryKey: ['billing-notice'], exact: false })
    await flushPromises()
    await nextTick()

    expect(result.notice.value).toBeNull()
    wrapper.unmount()
  })
})
