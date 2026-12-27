import { ref, readonly } from 'vue'
import { registerSW } from 'virtual:pwa-register'

/**
 * Estado del service worker a nivel de módulo: hay un único SW por pestaña, así
 * que el estado se comparte entre todos los componentes que lo consulten.
 */
const needRefresh = ref(false)
const offlineReady = ref(false)
const updating = ref(false)
const checking = ref(false)

let updateSW: ((reloadPage?: boolean) => Promise<void>) | null = null
let registration: ServiceWorkerRegistration | null = null
let initialized = false
let applyingInThisTab = false
let controllerAlreadyUpdated = false
let pendingTargetUrl: string | null = null
let pendingNavigate: ((url: string) => void) | null = null
let fallbackTimer: number | null = null
let updateIntervalId: number | null = null

const UPDATE_CHECK_MS = 60_000
const APPLY_FALLBACK_MS = 2_500

// Justo después de aplicar una actualización, el primer pedido de sw.js tras el
// reload puede caer en un servidor/nodo de CDN que todavía no terminó de
// propagar el deploy y devuelve otra build distinta a la que acabamos de
// instalar. Durante esta ventana, cualquier "hay actualización" se trata como
// ruido de propagación y se reintenta al terminar la gracia.
const JUST_UPDATED_KEY = 'luma_pwa_just_updated'
const PROPAGATION_GRACE_MS = 20_000

const CHUNK_RELOAD_KEY = 'luma_chunk_reload_at'
const CHUNK_RELOAD_GRACE_MS = 30_000

const defaultNavigate = (url: string) => {
  window.location.assign(url)
}

function clearFallbackTimer(): void {
  if (fallbackTimer !== null) {
    window.clearTimeout(fallbackTimer)
    fallbackTimer = null
  }
}

function finishNavigation(url?: string): void {
  clearFallbackTimer()
  const go = pendingNavigate ?? defaultNavigate
  const target = url ?? pendingTargetUrl ?? window.location.href
  applyingInThisTab = false
  pendingTargetUrl = null
  pendingNavigate = null
  go(target)
}

function handleControllerChange(): void {
  if (applyingInThisTab) {
    finishNavigation()
    return
  }
  // Otra pestaña activó el SW nuevo (clients.claim()). No recargamos esta pestaña
  // encima del usuario: la marcamos para actualizarse sola en su próxima navegación segura.
  controllerAlreadyUpdated = true
  needRefresh.value = true
}

function handleVisibilityChange(): void {
  if (document.visibilityState !== 'visible') return
  registration?.update().catch(() => {})
}

function handleOnline(): void {
  registration?.update().catch(() => {})
}

function handlePreloadError(event: Event): void {
  if (typeof navigator !== 'undefined' && navigator.onLine === false) return
  try {
    const last = Number(sessionStorage.getItem(CHUNK_RELOAD_KEY) || 0)
    if (last && Date.now() - last < CHUNK_RELOAD_GRACE_MS) return
    sessionStorage.setItem(CHUNK_RELOAD_KEY, String(Date.now()))
  } catch { /* sessionStorage puede fallar en modo privado estricto */ }
  event.preventDefault()
  window.location.reload()
}

export interface NavigationUpdateCheck {
  fromMatched: boolean
  fromPath: string
  toPath: string
  isMutating: boolean
}

/**
 * Decide si es seguro aplicar una actualización pendiente durante una transición de ruta.
 * Nunca se dispara en la carga inicial, en cambios de query en la misma pantalla ni con
 * mutaciones de TanStack Query en curso.
 */
export function shouldApplyUpdateOnNavigation(opts: NavigationUpdateCheck): boolean {
  if (!needRefresh.value || updating.value) return false
  if (!opts.fromMatched) return false
  if (opts.fromPath === opts.toPath) return false
  if (opts.isMutating) return false
  return true
}

/** Se llama una sola vez desde main.ts, antes de montar la app. */
export function initPwaUpdate(): void {
  if (initialized) return
  initialized = true

  try {
    navigator.serviceWorker?.addEventListener('controllerchange', handleControllerChange)
    window.addEventListener('vite:preloadError', handlePreloadError)

    updateSW = registerSW({
      onNeedRefresh() {
        let justUpdatedAt = 0
        try {
          justUpdatedAt = Number(sessionStorage.getItem(JUST_UPDATED_KEY) || 0)
        } catch { /* ignorar */ }
        const elapsed = Date.now() - justUpdatedAt
        if (justUpdatedAt && elapsed < PROPAGATION_GRACE_MS) {
          window.setTimeout(() => {
            try { sessionStorage.removeItem(JUST_UPDATED_KEY) } catch { /* ignorar */ }
            // El worker ya quedó en estado "waiting" — ese evento no vuelve a
            // dispararse solo al llamar a update() de nuevo, así que miramos
            // el registro directamente.
            if (registration?.waiting) {
              needRefresh.value = true
            }
          }, PROPAGATION_GRACE_MS - elapsed)
          return
        }
        try { sessionStorage.removeItem(JUST_UPDATED_KEY) } catch { /* ignorar */ }
        needRefresh.value = true
      },
      onOfflineReady() {
        offlineReady.value = true
      },
      onRegisteredSW(_swUrl: string, r: ServiceWorkerRegistration | undefined) {
        registration = r ?? null
        if (!r) return

        const check = () => { r.update().catch(() => {}) }

        check()
        if (updateIntervalId !== null) window.clearInterval(updateIntervalId)
        updateIntervalId = window.setInterval(check, UPDATE_CHECK_MS)

        document.addEventListener('visibilitychange', handleVisibilityChange)
        window.addEventListener('online', handleOnline)
      },
      onRegisterError(err: unknown) {
        console.error('Fallo al registrar el service worker:', err)
      },
    })
  } catch (err) {
    console.warn('PWA no disponible en este entorno:', err)
  }
}

/**
 * Activa el SW nuevo en espera (sin recargar otras pestañas) y navega limpiamente
 * a `targetUrl` bajo la nueva versión.
 */
export async function applyUpdateOnNavigation(
  targetUrl: string,
  navigateFn?: (url: string) => void,
): Promise<void> {
  if (updating.value) return
  updating.value = true
  needRefresh.value = false

  try {
    sessionStorage.setItem(JUST_UPDATED_KEY, String(Date.now()))
  } catch { /* ignorar */ }

  const go = navigateFn ?? defaultNavigate

  if (controllerAlreadyUpdated || !registration?.waiting) {
    controllerAlreadyUpdated = false
    go(targetUrl)
    return
  }

  applyingInThisTab = true
  pendingTargetUrl = targetUrl
  pendingNavigate = go

  fallbackTimer = window.setTimeout(() => {
    finishNavigation(targetUrl)
  }, APPLY_FALLBACK_MS)

  try {
    // false = no dejar que virtual:pwa-register fuerce reload en todas las pestañas.
    await updateSW?.(false)
  } catch {
    finishNavigation(targetUrl)
  }
}

/** Compatibilidad manual: aplica la actualización pendiente recargando la ruta actual. */
export async function applyUpdate(): Promise<void> {
  await applyUpdateOnNavigation(window.location.href)
}

/** Chequeo manual. Devuelve true si quedó una actualización pendiente de aplicar. */
export async function checkForUpdate(): Promise<boolean> {
  if (!registration) return needRefresh.value
  checking.value = true
  try {
    await registration.update()
  } catch { /* sin red o SW no disponible */ } finally {
    checking.value = false
  }
  return needRefresh.value
}

/**
 * Último recurso cuando la app quedó con assets corruptos: borra todo el caché,
 * desregistra el service worker y recarga desde red.
 */
export async function hardReset(): Promise<void> {
  try {
    if ('caches' in window) {
      const keys = await caches.keys()
      await Promise.all(keys.map(k => caches.delete(k)))
    }
    if ('serviceWorker' in navigator) {
      const regs = await navigator.serviceWorker.getRegistrations()
      await Promise.all(regs.map(r => r.unregister()))
    }
  } catch { /* seguimos igual: la recarga es lo importante */ }
  window.location.reload()
}

export function usePwaUpdate() {
  return {
    needRefresh: readonly(needRefresh),
    offlineReady: readonly(offlineReady),
    updating: readonly(updating),
    checking: readonly(checking),
    applyUpdate,
    applyUpdateOnNavigation,
    shouldApplyUpdateOnNavigation,
    checkForUpdate,
    hardReset,
  }
}

/** Solo para tests unitarios: limpia listeners y reinicia el estado del módulo. */
export function _resetPwaUpdateForTest(): void {
  clearFallbackTimer()
  if (updateIntervalId !== null) {
    window.clearInterval(updateIntervalId)
    updateIntervalId = null
  }
  if (typeof navigator !== 'undefined') {
    navigator.serviceWorker?.removeEventListener('controllerchange', handleControllerChange)
  }
  if (typeof window !== 'undefined') {
    window.removeEventListener('vite:preloadError', handlePreloadError)
    window.removeEventListener('online', handleOnline)
  }
  if (typeof document !== 'undefined') {
    document.removeEventListener('visibilitychange', handleVisibilityChange)
  }
  needRefresh.value = false
  offlineReady.value = false
  updating.value = false
  checking.value = false
  updateSW = null
  registration = null
  initialized = false
  applyingInThisTab = false
  controllerAlreadyUpdated = false
  pendingTargetUrl = null
  pendingNavigate = null
}
