import { onBeforeUnmount, ref, watch, type Ref } from 'vue'

export interface FloatingMenuOptions {
  minWidth?: number
  maxWidth?: number
  maxHeight?: number
  gap?: number
  margin?: number
  matchTriggerWidth?: boolean
}

/**
 * Computes fixed positioning for a teleported menu anchored to `triggerRef`,
 * flipping above the trigger when viewport space below is tight and tracking
 * scroll/resize events while `isOpen` is true.
 */
export function useFloatingMenu(
  triggerRef: Ref<HTMLElement | null>,
  isOpen: Ref<boolean>,
  options: FloatingMenuOptions = {},
) {
  const menuStyle = ref<Record<string, string>>({})

  const gap = options.gap ?? 6
  const margin = options.margin ?? 12
  const maxMenuHeight = options.maxHeight ?? 288
  const minWidth = options.minWidth ?? 224
  const maxWidth = options.maxWidth

  function place() {
    if (typeof window === 'undefined') return
    const el = triggerRef.value
    if (!el) return

    const r = el.getBoundingClientRect()
    const vw = window.innerWidth
    const vh = window.innerHeight
    const below = vh - r.bottom - margin
    const above = r.top - margin
    const goUp = below < 180 && above > below
    const maxHeight = Math.max(120, Math.min(maxMenuHeight, goUp ? above : below) - gap)

    const availableWidth = Math.max(120, vw - margin * 2)
    let width = options.matchTriggerWidth
      ? Math.max(r.width, minWidth)
      : Math.max(r.width, minWidth)
    if (maxWidth !== undefined) {
      width = Math.min(width, maxWidth)
    }
    width = Math.min(width, availableWidth)

    const left = Math.min(Math.max(margin, r.left), Math.max(margin, vw - width - margin))

    menuStyle.value = {
      position: 'fixed',
      left: `${left}px`,
      width: `${width}px`,
      maxHeight: `${maxHeight}px`,
      ...(goUp ? { bottom: `${vh - r.top + gap}px` } : { top: `${r.bottom + gap}px` }),
    }
  }

  const onViewportChange = () => {
    if (isOpen.value) place()
  }

  watch(
    isOpen,
    (open) => {
      if (typeof window === 'undefined') return
      if (open) {
        place()
        window.addEventListener('resize', onViewportChange)
        window.addEventListener('scroll', onViewportChange, true)
      } else {
        window.removeEventListener('resize', onViewportChange)
        window.removeEventListener('scroll', onViewportChange, true)
      }
    },
    { flush: 'sync' },
  )

  onBeforeUnmount(() => {
    if (typeof window === 'undefined') return
    window.removeEventListener('resize', onViewportChange)
    window.removeEventListener('scroll', onViewportChange, true)
  })

  return { menuStyle, place }
}
