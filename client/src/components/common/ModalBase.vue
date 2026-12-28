<template>
  <Teleport to="body">
    <Transition
      enter-active-class="transition-opacity duration-200 ease-out"
      enter-from-class="opacity-0"
      enter-to-class="opacity-100"
      leave-active-class="transition-opacity duration-150 ease-in"
      leave-from-class="opacity-100"
      leave-to-class="opacity-0"
    >
      <div
        v-if="isOpen"
        class="fixed inset-0 z-50 flex justify-center"
        :class="mobileSheet ? 'items-end p-0 sm:items-center sm:p-6' : 'items-center p-4 sm:p-6'"
        @click.self="handleBackdropClick"
      >
        <!-- Backdrop -->
        <div class="absolute inset-0 bg-black/50 backdrop-blur-[1px]" aria-hidden="true"></div>

        <!-- Modal Container -->
        <Transition
          enter-active-class="transition-[opacity,transform] duration-200 ease-out"
          enter-from-class="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
          enter-to-class="opacity-100 translate-y-0 sm:scale-100"
          leave-active-class="transition-[opacity,transform] duration-150 ease-in"
          leave-from-class="opacity-100 translate-y-0 sm:scale-100"
          leave-to-class="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
        >
          <div
            ref="dialogRef"
            role="dialog"
            aria-modal="true"
            :aria-label="title"
            tabindex="-1"
            class="relative flex w-full flex-col overflow-hidden border border-border bg-surface shadow-xl outline-none"
            @keydown.escape="onKeydown"
            :class="[
              sizeClasses[size],
              mobileSheet ? 'max-h-[92dvh] rounded-t-2xl sm:max-h-[88dvh] sm:rounded-2xl' : 'max-h-[90dvh] rounded-2xl',
            ]"
          >
            <!-- Subtle grab handle on mobile bottom-sheet -->
            <div v-if="mobileSheet" class="flex shrink-0 justify-center pt-2.5 pb-0.5 sm:hidden" aria-hidden="true">
              <span class="h-1 w-10 rounded-full bg-border-strong"></span>
            </div>

            <!-- Header -->
            <div class="flex shrink-0 items-center justify-between gap-3 border-b border-border-subtle px-5 py-3.5 sm:px-6 sm:py-4">
              <div class="flex min-w-0 items-center gap-2.5">
                <svg v-if="icon" class="h-5 w-5 shrink-0" :class="iconColorClass" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" :d="icon" />
                </svg>
                <div class="min-w-0">
                  <h3 class="truncate text-base font-bold tracking-tight text-text">{{ title }}</h3>
                  <p v-if="subtitle" class="truncate text-xs text-text-muted">{{ subtitle }}</p>
                </div>
              </div>
              <button
                v-if="showCloseButton"
                type="button"
                aria-label="Cerrar"
                @click="close"
                class="-mr-1.5 shrink-0 rounded-xl p-2 text-text-muted transition-theme hover:bg-bg-secondary hover:text-text"
              >
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M6 18L18 6M6 6l12 12" />
                </svg>
              </button>
            </div>

            <!-- Body -->
            <div
              class="px-5 py-4 sm:px-6 touch-pan-y overscroll-contain"
              :class="{ 'flex-1 min-h-0 overflow-y-auto scroll-thin': scrollable }"
              style="-webkit-overflow-scrolling: touch;"
            >
              <slot />
            </div>

            <!-- Footer -->
            <div
              v-if="showFooter"
              class="flex shrink-0 items-center justify-end gap-2.5 border-t border-border-subtle bg-surface px-5 pt-3 sm:px-6"
              :class="mobileSheet ? 'pb-[calc(0.75rem+var(--safe-bottom))] sm:pb-3.5' : 'pb-3.5'"
            >
              <slot name="footer">
                <button
                  v-if="showCancelButton"
                  type="button"
                  @click="handleCancel"
                  class="rounded-xl border border-border bg-surface px-4 py-2.5 text-sm font-medium text-text-secondary transition-theme hover:bg-bg-secondary disabled:opacity-50"
                  :disabled="isLoading"
                >
                  {{ cancelText }}
                </button>
                <button
                  v-if="showConfirmButton"
                  type="button"
                  @click="handleConfirm"
                  class="flex items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold text-text-inverse transition-theme disabled:opacity-50"
                  :class="confirmButtonClass"
                  :disabled="isLoading || isConfirmDisabled"
                >
                  <svg v-if="isLoading" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor"
                      d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                    </path>
                  </svg>
                  {{ isLoading ? loadingText : confirmText }}
                </button>
              </slot>
            </div>
          </div>
        </Transition>
      </div>
    </Transition>
  </Teleport>
</template>

<script lang="ts">
// Module-level ref-counter so stacked modals keep body scroll locked until the last one closes.
let openModalCount = 0
let savedBodyOverflow = ''
</script>

<script setup lang="ts">
import { computed, nextTick, onUnmounted, ref, watch } from 'vue'

export type ModalSize = 'sm' | 'md' | 'lg' | 'xl' | 'full'
export type ModalVariant = 'default' | 'danger' | 'warning' | 'success'

interface Props {
  isOpen: boolean
  title: string
  subtitle?: string
  size?: ModalSize
  variant?: ModalVariant
  icon?: string
  showCloseButton?: boolean
  showFooter?: boolean
  showCancelButton?: boolean
  showConfirmButton?: boolean
  cancelText?: string
  confirmText?: string
  loadingText?: string
  isLoading?: boolean
  isConfirmDisabled?: boolean
  scrollable?: boolean
  closeOnBackdrop?: boolean
  mobileSheet?: boolean
}

const props = withDefaults(defineProps<Props>(), {
  size: 'md',
  variant: 'default',
  showCloseButton: true,
  showFooter: true,
  showCancelButton: true,
  showConfirmButton: true,
  cancelText: 'Cancelar',
  confirmText: 'Guardar',
  loadingText: 'Guardando...',
  isLoading: false,
  isConfirmDisabled: false,
  scrollable: true,
  closeOnBackdrop: true,
  mobileSheet: true,
})

const emit = defineEmits<{
  close: []
  confirm: []
  cancel: []
}>()

const dialogRef = ref<HTMLElement | null>(null)
let previousActiveElement: HTMLElement | null = null
let holdsScrollLock = false

const sizeClasses: Record<ModalSize, string> = {
  sm: 'max-w-sm',
  md: 'max-w-lg',
  lg: 'max-w-2xl',
  xl: 'max-w-4xl',
  full: 'max-w-[90vw]',
}

const variantClasses: Record<ModalVariant, string> = {
  default: 'text-primary',
  danger: 'text-danger',
  warning: 'text-warning',
  success: 'text-success',
}

const confirmButtonClasses: Record<ModalVariant, string> = {
  default: 'bg-primary hover:bg-primary-hover',
  danger: 'bg-danger hover:bg-danger-hover',
  warning: 'bg-warning hover:bg-warning-hover',
  success: 'bg-success hover:bg-success-hover',
}

const iconColorClass = computed(() => {
  if (!props.icon) return ''
  return variantClasses[props.variant]
})

const confirmButtonClass = computed(() => confirmButtonClasses[props.variant])

const lockScroll = () => {
  if (typeof document === 'undefined' || holdsScrollLock) return
  if (openModalCount === 0) {
    savedBodyOverflow = document.body.style.overflow
    document.body.style.overflow = 'hidden'
  }
  openModalCount++
  holdsScrollLock = true
}

const unlockScroll = () => {
  if (typeof document === 'undefined' || !holdsScrollLock) return
  holdsScrollLock = false
  openModalCount = Math.max(0, openModalCount - 1)
  if (openModalCount === 0) {
    document.body.style.overflow = savedBodyOverflow
    savedBodyOverflow = ''
  }
}

const close = () => emit('close')

const handleBackdropClick = () => {
  if (props.closeOnBackdrop) {
    close()
  }
}

const handleCancel = () => {
  emit('cancel')
  close()
}

const handleConfirm = () => {
  emit('confirm')
}

const onKeydown = (e: KeyboardEvent) => {
  if (e.defaultPrevented) return
  if (e.key === 'Escape' && props.isOpen && props.closeOnBackdrop && !props.isLoading) {
    e.preventDefault()
    close()
  }
}

watch(
  () => props.isOpen,
  (open) => {
    if (typeof window === 'undefined') return
    if (open) {
      previousActiveElement = document.activeElement instanceof HTMLElement ? document.activeElement : null
      lockScroll()
      window.addEventListener('keydown', onKeydown)
      nextTick(() => {
        if (dialogRef.value && !dialogRef.value.contains(document.activeElement)) {
          dialogRef.value.focus()
        }
      })
    } else {
      window.removeEventListener('keydown', onKeydown)
      unlockScroll()
      if (previousActiveElement && document.contains(previousActiveElement)) {
        previousActiveElement.focus()
      }
      previousActiveElement = null
    }
  },
  { immediate: true },
)

onUnmounted(() => {
  if (typeof window !== 'undefined') {
    window.removeEventListener('keydown', onKeydown)
  }
  unlockScroll()
  if (previousActiveElement && typeof document !== 'undefined' && document.contains(previousActiveElement)) {
    previousActiveElement.focus()
  }
  previousActiveElement = null
})
</script>
