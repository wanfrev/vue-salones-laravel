<template>
  <div class="space-y-1.5">
    <label v-if="label" :for="selectId" class="block text-sm font-medium text-text-secondary">
      {{ label }}
      <span v-if="required" class="text-danger">*</span>
    </label>
    <div ref="containerRef" class="relative">
      <button
        :id="selectId"
        type="button"
        @click="toggleOpen"
        :disabled="disabled"
        aria-haspopup="listbox"
        :aria-expanded="open"
        :class="[
          'w-full rounded-xl border bg-surface-elevated text-left outline-none transition-theme',
          'focus:border-primary focus:ring-2 focus:ring-primary/20',
          'disabled:cursor-not-allowed disabled:opacity-50 disabled:bg-bg-secondary',
          error ? 'border-danger focus:border-danger focus:ring-danger/20' : 'border-border hover:border-border-strong',
          open ? 'border-primary ring-2 ring-primary/20' : '',
          sizeClasses[size],
        ]"
      >
        <span v-if="selectedLabel" class="text-text">{{ selectedLabel }}</span>
        <span v-else class="text-text-muted">{{ placeholder }}</span>
      </button>
      <span class="pointer-events-none absolute right-2 top-1/2 -translate-y-1/2 text-text-muted" aria-hidden="true">
        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
        </svg>
      </span>

      <Teleport to="body">
        <div
          v-if="open"
          ref="dropdownRef"
          role="listbox"
          :style="menuStyle"
          class="fixed z-[95] rounded-xl border border-border bg-surface shadow-xl overflow-hidden flex flex-col"
        >
          <div class="relative border-b border-border shrink-0">
            <input
              ref="searchInputRef"
              v-model="search"
              type="text"
              :placeholder="searchPlaceholder"
              class="w-full border-0 bg-surface px-3 py-2 text-base sm:text-sm text-text outline-none placeholder:text-text-muted"
              @keydown.escape.stop="closeAndFocus"
              @keydown.enter.prevent="selectFirstMatch"
            />
            <div class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-text-muted">
              <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
              </svg>
            </div>
          </div>
          <div class="flex-1 min-h-0 overflow-y-auto touch-pan-y overscroll-contain" style="-webkit-overflow-scrolling: touch;">
            <div v-if="filteredOptions.length === 0" class="w-full px-3 py-2 text-sm text-text-muted text-left">
              Sin resultados
            </div>
            <button
              v-for="option in filteredOptions"
              :key="option.value"
              type="button"
              role="option"
              :aria-selected="option.value === modelValue"
              :disabled="option.disabled"
              :class="[
                'w-full px-3 py-2 text-sm text-left transition-colors',
                option.value === modelValue ? 'bg-primary/10 text-primary font-medium' : 'text-text hover:bg-bg-secondary',
                option.disabled ? 'opacity-50 cursor-not-allowed' : '',
              ]"
              @mousedown.prevent="select(option.value)"
            >
              {{ option.label }}
            </button>
          </div>
        </div>
      </Teleport>
    </div>
    <p v-if="error" class="text-xs text-danger">{{ error }}</p>
    <p v-else-if="hint" class="text-xs text-text-muted">{{ hint }}</p>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, nextTick, onMounted, onUnmounted, useId } from 'vue'
import { useFloatingMenu } from '../../composables/common/useFloatingMenu'
import type { SelectOption, SelectSize } from './FormSelect.vue'

const props = withDefaults(defineProps<{
  modelValue: string | number
  options: SelectOption[]
  label?: string
  placeholder?: string
  searchPlaceholder?: string
  required?: boolean
  disabled?: boolean
  error?: string
  hint?: string
  size?: SelectSize
  id?: string
}>(), {
  size: 'md',
  searchPlaceholder: 'Buscar...',
})

const emit = defineEmits<{
  'update:modelValue': [value: string]
  blur: [event: FocusEvent]
}>()

const autoId = useId()
const selectId = computed(() => props.id || autoId)
const containerRef = ref<HTMLElement | null>(null)
const dropdownRef = ref<HTMLElement | null>(null)
const searchInputRef = ref<HTMLInputElement | null>(null)
const open = ref(false)
const search = ref('')

const { menuStyle } = useFloatingMenu(containerRef, open, {
  matchTriggerWidth: true,
  minWidth: 200,
  maxHeight: 260,
  gap: 4,
  margin: 12,
})

const normalize = (s: string) => (s || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '')

const filteredOptions = computed(() => {
  if (!search.value) return props.options
  const q = normalize(search.value)
  return props.options.filter(o => normalize(o.label).includes(q))
})

const selectedLabel = computed(() => {
  const opt = props.options.find(o => o.value === props.modelValue)
  return opt?.label ?? ''
})

const sizeClasses: Record<SelectSize, string> = {
  sm: 'py-1.5 pl-3 pr-10 text-base sm:text-sm',
  md: 'py-2.5 pl-4 pr-10 text-base sm:text-sm',
  lg: 'py-3 pl-4 pr-10 text-base',
}

const toggleOpen = () => {
  if (props.disabled) return
  open.value = !open.value
  if (open.value) {
    search.value = ''
    const isTouchDevice = 'ontouchstart' in window || navigator.maxTouchPoints > 0
    if (!isTouchDevice) {
      nextTick(() => searchInputRef.value?.focus())
    }
  }
}

const select = (value: string | number) => {
  emit('update:modelValue', String(value))
  open.value = false
  search.value = ''
}

const close = () => {
  open.value = false
  search.value = ''
}

const closeAndFocus = () => {
  close()
  containerRef.value?.querySelector('button')?.focus()
}

const selectFirstMatch = () => {
  if (filteredOptions.value.length > 0) {
    select(filteredOptions.value[0].value)
  }
}

const handleClickOutside = (e: MouseEvent) => {
  if (!open.value) return
  const target = e.target as HTMLElement
  if (containerRef.value?.contains(target)) return
  if (dropdownRef.value?.contains(target)) return
  close()
}

const handleEscape = (e: KeyboardEvent) => {
  if (e.key === 'Escape' && open.value) {
    e.stopPropagation()
    closeAndFocus()
  }
}

onMounted(() => {
  document.addEventListener('mousedown', handleClickOutside, true)
  document.addEventListener('keydown', handleEscape, true)
})

onUnmounted(() => {
  document.removeEventListener('mousedown', handleClickOutside, true)
  document.removeEventListener('keydown', handleEscape, true)
})
</script>
