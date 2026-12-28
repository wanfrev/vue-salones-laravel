import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { defineComponent, nextTick, ref } from 'vue'
import { mount } from '@vue/test-utils'
import { QueryClient, VueQueryPlugin } from '@tanstack/vue-query'

const channelStub = {
  listen: vi.fn(),
}
channelStub.listen.mockReturnValue(channelStub)

const privateMock = vi.fn((_name: string) => channelStub)
const leaveMock = vi.fn((_name: string) => {})
const businessIdRef = ref<string | null>('biz-1')

vi.mock('../../lib/echo', () => ({
  echoClient: {
    private: (name: string) => privateMock(name),
    leave: (name: string) => leaveMock(name),
  },
}))

vi.mock('../../store/auth', () => ({
  useAuthStore: () => ({
    get businessId() {
      return businessIdRef.value
    },
  }),
}))

import { useRealtime } from './useRealtime'

function mountRealtime(queryClient: QueryClient) {
  let result!: ReturnType<typeof useRealtime>
  const Wrapper = defineComponent({
    setup() {
      result = useRealtime()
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

describe('useRealtime', () => {
  beforeEach(() => {
    vi.useFakeTimers()
    channelStub.listen.mockClear()
    channelStub.listen.mockReturnValue(channelStub)
    privateMock.mockClear()
    leaveMock.mockClear()
    businessIdRef.value = 'biz-1'
  })

  afterEach(() => {
    vi.useRealTimers()
  })

  it('invalida billing-notice con exact: false tras el debounce de 150ms cuando llega billing_plan', () => {
    const queryClient = new QueryClient()
    const invalidateSpy = vi.spyOn(queryClient, 'invalidateQueries')

    const { wrapper, result } = mountRealtime(queryClient)
    expect(privateMock).toHaveBeenCalledWith('business.biz-1')

    result.handleEntityChange({
      businessId: 'biz-2',
      entity: 'billing_plan',
      action: 'updated',
    })
    vi.advanceTimersByTime(200)
    expect(invalidateSpy).not.toHaveBeenCalled()

    result.handleEntityChange({
      businessId: 'biz-1',
      entity: 'billing_plan',
      action: 'updated',
    })
    expect(invalidateSpy).not.toHaveBeenCalled()
    vi.advanceTimersByTime(150)

    expect(invalidateSpy).toHaveBeenCalledWith({
      queryKey: ['billing-notice'],
      exact: false,
    })

    wrapper.unmount()
    expect(leaveMock).toHaveBeenCalledWith('business.biz-1')
  })

  it('cambia de canal cuando cambia businessId y se desuscribe al quedar vacío', async () => {
    const queryClient = new QueryClient()
    businessIdRef.value = null

    const { wrapper } = mountRealtime(queryClient)
    expect(privateMock).not.toHaveBeenCalled()

    businessIdRef.value = 'biz-1'
    await nextTick()
    expect(privateMock).toHaveBeenCalledWith('business.biz-1')

    businessIdRef.value = 'biz-2'
    await nextTick()
    expect(leaveMock).toHaveBeenCalledWith('business.biz-1')
    expect(privateMock).toHaveBeenCalledWith('business.biz-2')

    businessIdRef.value = null
    await nextTick()
    expect(leaveMock).toHaveBeenCalledWith('business.biz-2')

    wrapper.unmount()
  })
})
