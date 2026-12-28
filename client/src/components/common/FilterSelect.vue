<template>
  <div ref="root" class="relative" @keydown.esc="onEscape">
    <button
      ref="trigger"
      type="button"
      class="flex w-full items-center justify-between gap-2 rounded-xl border border-border bg-surface px-3 py-2 text-left text-base sm:text-sm text-text outline-none transition-theme hover:border-border-strong focus:border-primary focus:ring-2 focus:ring-primary/15"
      :class="open ? 'border-primary ring-2 ring-primary/15' : ''"
      aria-haspopup="listbox"
      :aria-expanded="open"
      :aria-label="ariaLabel"
      @click="toggle"
    >
      <span class="truncate" :class="isDefault ? 'text-text-secondary' : 'font-medium text-text'">{{ selectedLabel }}</span>
      <svg class="h-4 w-4 shrink-0 text-text-muted transition-transform" :class="open ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
      </svg>
    </button>

    <!-- El menú va en <body> con posición fija: ninguna tarjeta con overflow lo recorta ni se sale de la pantalla -->
    <Teleport to="body">
      <template v-if="open">
        <div class="fixed inset-0 z-[90]" @click="close" />
        <ul
          role="listbox"
          :style="menuStyle"
          class="fixed z-[91] overflow-y-auto overscroll-contain rounded-xl border border-border bg-surface p-1 shadow-xl"
        >
          <li v-for="o in options" :key="o.value" role="option" :aria-selected="o.value === modelValue">
            <button
              type="button"
              class="flex w-full items-center justify-between gap-2 rounded-lg px-3 py-2 text-left text-sm transition-colors hover:bg-bg-secondary"
              :class="o.value === modelValue ? 'bg-primary/10 font-semibold text-primary' : 'text-text'"
              @click="pick(o.value)"
            >
              <span class="truncate">{{ o.label }}</span>
              <svg v-if="o.value === modelValue" class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
              </svg>
            </button>
          </li>
        </ul>
      </template>
    </Teleport>
  </div>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue'
import { useFloatingMenu } from '../../composables/common/useFloatingMenu'

const props = defineProps<{
  modelValue: string
  options: { value: string; label: string }[]
  ariaLabel?: string
  /** Valor «sin filtro» (primera opción): se muestra en gris. */
  defaultValue?: string
}>()

const emit = defineEmits<{ 'update:modelValue': [value: string] }>()

const root = ref<HTMLElement | null>(null)
const trigger = ref<HTMLElement | null>(null)
const open = ref(false)

const { menuStyle } = useFloatingMenu(trigger, open, {
  minWidth: 224,
  maxHeight: 288,
  gap: 6,
  margin: 12,
})

const selectedLabel = computed(() => props.options.find(o => o.value === props.modelValue)?.label ?? '')
const isDefault = computed(() => props.modelValue === (props.defaultValue ?? props.options[0]?.value))

function toggle() {
  open.value = !open.value
}
function close() { open.value = false }
function onEscape(e: KeyboardEvent) {
  if (!open.value) return
  e.stopPropagation()
  close()
  trigger.value?.focus()
}
function pick(value: string) {
  emit('update:modelValue', value)
  close()
}
</script>
