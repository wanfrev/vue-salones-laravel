import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'

type RegisterSWOptions = {
  onNeedRefresh?: () => void
  onOfflineReady?: () => void
  onRegisteredSW?: (swUrl: string, registration: ServiceWorkerRegistration | undefined) => void
  onRegisterError?: (err: unknown) => void
}

let capturedOptions: RegisterSWOptions = {}
const updateSWMock = vi.fn(async (_reloadPage?: boolean) => {})

vi.mock('virtual:pwa-register', () => ({
  registerSW: (opts: RegisterSWOptions) => {
    capturedOptions = opts
    return updateSWMock
  },
}))

import {
  _resetPwaUpdateForTest,
  applyUpdateOnNavigation,
  initPwaUpdate,
  shouldApplyUpdateOnNavigation,
  usePwaUpdate,
} from './usePwaUpdate'

function createMockServiceWorkerTarget() {
  const listeners = new Map<string, Set<EventListener>>()
  const target = {
    addEventListener(type: string, listener: EventListener) {
      if (!listeners.has(type)) listeners.set(type, new Set())
      listeners.get(type)!.add(listener)
    },
    removeEventListener(type: string, listener: EventListener) {
      listeners.get(type)?.delete(listener)
    },
    dispatch(type: string) {
      const event = new Event(type)
      listeners.get(type)?.forEach(fn => fn(event))
    },
  }
  return target
}

describe('usePwaUpdate (silent updates on safe navigation)', () => {
  let swTarget: ReturnType<typeof createMockServiceWorkerTarget>
  let originalSWDescriptor: PropertyDescriptor | undefined

  beforeEach(() => {
    vi.useFakeTimers()
    sessionStorage.clear()
    updateSWMock.mockClear()
    capturedOptions = {}
    _resetPwaUpdateForTest()

    swTarget = createMockServiceWorkerTarget()
    originalSWDescriptor = Object.getOwnPropertyDescriptor(navigator, 'serviceWorker')
    Object.defineProperty(navigator, 'serviceWorker', {
      configurable: true,
      value: swTarget,
    })
  })

  afterEach(() => {
    _resetPwaUpdateForTest()
    if (originalSWDescriptor) {
      Object.defineProperty(navigator, 'serviceWorker', originalSWDescriptor)
    } else {
      delete (navigator as any).serviceWorker
    }
    vi.useRealTimers()
  })

  function setupWaitingRegistration() {
    const reg = {
      waiting: {} as ServiceWorker,
      update: vi.fn(async () => {}),
    } as unknown as ServiceWorkerRegistration
    initPwaUpdate()
    capturedOptions.onRegisteredSW?.('/sw.js', reg)
    return reg
  }

  it('shouldApplyUpdateOnNavigation returns false until all safe conditions hold', () => {
    setupWaitingRegistration()

    // No pending refresh yet
    expect(shouldApplyUpdateOnNavigation({
      fromMatched: true,
      fromPath: '/admin/empresas',
      toPath: '/admin/finanzas',
      isMutating: false,
    })).toBe(false)

    capturedOptions.onNeedRefresh?.()

    // Initial load (from.matched.length === 0)
    expect(shouldApplyUpdateOnNavigation({
      fromMatched: false,
      fromPath: '/',
      toPath: '/admin/finanzas',
      isMutating: false,
    })).toBe(false)

    // Same route path (e.g. query string filter change)
    expect(shouldApplyUpdateOnNavigation({
      fromMatched: true,
      fromPath: '/admin/finanzas',
      toPath: '/admin/finanzas',
      isMutating: false,
    })).toBe(false)

    // Mutation in flight
    expect(shouldApplyUpdateOnNavigation({
      fromMatched: true,
      fromPath: '/admin/pos',
      toPath: '/admin/agenda',
      isMutating: true,
    })).toBe(false)

    // Safe route change with pending refresh
    expect(shouldApplyUpdateOnNavigation({
      fromMatched: true,
      fromPath: '/admin/empresas',
      toPath: '/admin/finanzas',
      isMutating: false,
    })).toBe(true)
  })

  it('active tab calls updateSW(false), sets grace timestamp, and navigates on controllerchange', async () => {
    setupWaitingRegistration()
    capturedOptions.onNeedRefresh?.()

    const nav = vi.fn()
    await applyUpdateOnNavigation('/admin/finanzas?period=month', nav)

    expect(updateSWMock).toHaveBeenCalledTimes(1)
    expect(updateSWMock).toHaveBeenCalledWith(false)
    expect(sessionStorage.getItem('luma_pwa_just_updated')).toBeTruthy()
    expect(nav).not.toHaveBeenCalled()

    swTarget.dispatch('controllerchange')

    expect(nav).toHaveBeenCalledTimes(1)
    expect(nav).toHaveBeenCalledWith('/admin/finanzas?period=month')
  })

  it('navigates via fallback timer if controllerchange never fires', async () => {
    setupWaitingRegistration()
    capturedOptions.onNeedRefresh?.()

    const nav = vi.fn()
    await applyUpdateOnNavigation('/admin/nomina', nav)
    expect(nav).not.toHaveBeenCalled()

    vi.advanceTimersByTime(2500)

    expect(nav).toHaveBeenCalledTimes(1)
    expect(nav).toHaveBeenCalledWith('/admin/nomina')
  })

  it('multi-tab: external controllerchange marks update pending without reloading immediately', async () => {
    setupWaitingRegistration()
    const { needRefresh } = usePwaUpdate()
    expect(needRefresh.value).toBe(false)

    swTarget.dispatch('controllerchange')

    expect(needRefresh.value).toBe(true)
    expect(updateSWMock).not.toHaveBeenCalled()

    const nav = vi.fn()
    await applyUpdateOnNavigation('/admin/pos', nav)

    // Since controller was already updated by the other tab, navigates directly without calling updateSW again
    expect(updateSWMock).not.toHaveBeenCalled()
    expect(nav).toHaveBeenCalledTimes(1)
    expect(nav).toHaveBeenCalledWith('/admin/pos')
  })

  it('anti-loop grace period defers onNeedRefresh within 20s of an update', () => {
    setupWaitingRegistration()
    const { needRefresh } = usePwaUpdate()

    sessionStorage.setItem('luma_pwa_just_updated', String(Date.now()))
    capturedOptions.onNeedRefresh?.()

    expect(needRefresh.value).toBe(false)

    vi.advanceTimersByTime(20_000)

    expect(needRefresh.value).toBe(true)
  })
})
