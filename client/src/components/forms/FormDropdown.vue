<template>
  <div class="space-y-1.5" ref="dropdownRef">
    <label v-if="label" :for="buttonId" class="block text-sm font-medium text-text-secondary">
      {{ label }}
      <span v-if="required" class="text-danger">*</span>
    </label>
    <div class="relative">
      <button
        :id="buttonId"
        ref="triggerRef"
        type="button"
        @click="toggleDropdown"
        :disabled="disabled"
        aria-haspopup="listbox"
        :aria-expanded="isOpen"
        class="w-full flex items-center gap-2 rounded-xl border bg-surface-elevated text-text outline-none transition-colors text-left"
        :class="[
          isOpen ? 'border-primary ring-2 ring-primary/20' : 'border-border hover:border-border-strong',
          error ? 'border-danger focus:border-danger focus:ring-danger/20' : '',
          disabled ? 'cursor-not-allowed opacity-50 bg-bg-secondary' : 'cursor-pointer',
          sizeClasses[size],
        ]"
      >
        <template v-if="selectedOption">
          <div v-if="selectedOption.icon" class="flex h-6 w-6 items-center justify-center rounded-full bg-primary/10 flex-shrink-0">
            <span class="text-[10px] font-bold text-primary">{{ selectedOption.icon }}</span>
          </div>
          <span class="truncate flex-1">{{ selectedOption.label }}</span>
        </template>
        <span v-else class="text-text-muted truncate flex-1">{{ placeholder }}</span>
        <svg class="h-4 w-4 flex-shrink-0 text-text-muted transition-transform duration-200" :class="{ 'rotate-180': isOpen }" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
          <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
        </svg>
      </button>

      <Teleport to="body">
        <Transition
          enter-active-class="transition ease-out duration-150"
          enter-from-class="opacity-0 scale-95"
          enter-to-class="opacity-100 scale-100"
          leave-active-class="transition ease-in duration-100"
          leave-from-class="opacity-100 scale-100"
          leave-to-class="opacity-0 scale-95"
        >
          <div
            v-if="isOpen"
            ref="menuRef"
            role="listbox"
            :style="menuStyle"
            class="fixed z-[95] rounded-xl border border-border bg-surface p-1.5 shadow-xl overflow-y-auto overscroll-contain flex flex-col"
            @keydown.escape.stop="closeAndFocusTrigger"
          >
            <div v-if="searchable && options.length > 3" class="px-1.5 py-1.5 mb-1 shrink-0">
              <input
                v-model="searchQuery"
                type="text"
                placeholder="Buscar..."
                class="w-full rounded-lg border border-border bg-bg px-3 py-1.5 text-base sm:text-sm text-text outline-none placeholder:text-text-muted focus:border-primary focus:ring-1 focus:ring-primary/20"
                @click.stop
                ref="searchInputRef"
              />
            </div>
            <div class="flex-1 min-h-0">
              <button
                v-if="!required && !placeholder"
                type="button"
                role="option"
                :aria-selected="modelValue === ''"
                @click="selectOption('')"
                class="flex items-center gap-2.5 w-full rounded-lg px-2.5 py-2 text-sm transition-colors"
                :class="modelValue === '' ? 'bg-primary/10 text-primary font-medium' : 'text-text hover:bg-bg-secondary'"
              >
                <span class="flex-1 text-left text-text-muted">Ninguna</span>
                <svg v-if="modelValue === ''" class="h-4 w-4 flex-shrink-0 text-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                </svg>
              </button>
              <div v-for="option in filteredOptions" :key="option.value" class="flex items-center gap-1">
                <button
                  type="button"
                  role="option"
                  :aria-selected="modelValue === option.value"
                  @click="selectOption(option.value)"
                  :disabled="option.disabled"
                  class="flex flex-1 min-w-0 items-center gap-2.5 rounded-lg px-2.5 py-2 text-sm transition-colors disabled:opacity-40 disabled:cursor-not-allowed"
                  :class="modelValue === option.value ? 'bg-primary/10 text-primary font-medium' : 'text-text hover:bg-bg-secondary'"
                >
                  <div
                    v-if="option.icon"
                    class="flex h-6 w-6 items-center justify-center rounded-full flex-shrink-0"
                    :class="modelValue === option.value ? 'bg-primary/20 text-primary' : 'bg-bg-secondary text-text-secondary'"
                  >
                    <span class="text-[10px] font-bold">{{ option.icon }}</span>
                  </div>
                  <span class="flex-1 min-w-0 text-left whitespace-normal break-words">{{ option.label }}</span>
                  <span v-if="option.sublabel" class="text-[11px] text-text-muted whitespace-nowrap shrink-0 ml-1 tabular-nums">{{ option.sublabel }}</span>
                  <svg v-if="modelValue === option.value" class="h-4 w-4 flex-shrink-0 text-primary ml-1" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                  </svg>
                </button>
                <button
                  v-if="option.editable"
                  type="button"
                  @click.stop="handleEdit(option.value)"
                  title="Editar categoría"
                  aria-label="Editar categoría"
                  class="flex-shrink-0 rounded-lg p-1.5 text-text-muted transition-colors hover:bg-bg-secondary hover:text-primary"
                >
                  <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                  </svg>
                </button>
                <button
                  v-if="option.editable"
                  type="button"
                  @click.stop="handleDelete(option.value)"
                  title="Eliminar categoría"
                  aria-label="Eliminar categoría"
                  class="flex-shrink-0 rounded-lg p-1.5 text-text-muted transition-colors hover:bg-bg-secondary hover:text-danger"
                >
                  <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6M9 7V4a1 1 0 011-1h4a1 1 0 011 1v3M4 7h16" />
                  </svg>
                </button>
              </div>
              <div v-if="filteredOptions.length === 0" class="px-3 py-4 text-center text-sm text-text-muted">
                Sin resultados
              </div>
            </div>
          </div>
        </Transition>
      </Teleport>
    </div>
    <p v-if="error" class="text-xs text-danger">{{ error }}</p>
    <p v-else-if="hint" class="text-xs text-text-muted">{{ hint }}</p>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, watch, nextTick, onMounted, onUnmounted, useId } from 'vue'
import { useFloatingMenu } from '../../composables/common/useFloatingMenu'

export interface DropdownOption {
  value: string | number
  label: string
  disabled?: boolean
  icon?: string
  sublabel?: string
  editable?: boolean
}

export type DropdownSize = 'sm' | 'md' | 'lg'

interface Props {
  modelValue: string | number
  options: DropdownOption[]
  label?: string
  placeholder?: string
  required?: boolean
  disabled?: boolean
  error?: string
  hint?: string
  size?: DropdownSize
  searchable?: boolean
  id?: string
}

const props = withDefaults(defineProps<Props>(), {
  size: 'md',
  searchable: false,
})

const emit = defineEmits<{
  'update:modelValue': [value: string]
  'edit-option': [value: string | number]
  'delete-option': [value: string | number]
}>()

const autoId = useId()
const buttonId = computed(() => props.id || autoId)

const isOpen = ref(false)
const searchQuery = ref('')
const dropdownRef = ref<HTMLElement | null>(null)
const triggerRef = ref<HTMLElement | null>(null)
const menuRef = ref<HTMLElement | null>(null)
const searchInputRef = ref<HTMLInputElement | null>(null)

const { menuStyle } = useFloatingMenu(triggerRef, isOpen, {
  minWidth: 240,
  maxWidth: 400,
  maxHeight: 240,
  gap: 6,
  margin: 12,
})

const sizeClasses: Record<DropdownSize, string> = {
  sm: 'py-1.5 pl-2.5 pr-2 text-base sm:text-sm',
  md: 'py-2.5 pl-3 pr-2.5 text-base sm:text-sm',
  lg: 'py-3 pl-3.5 pr-3 text-base',
}

const selectedOption = computed(() => props.options.find(o => o.value === props.modelValue))

const filteredOptions = computed(() => {
  if (!props.searchable || !searchQuery.value) return props.options
  const q = searchQuery.value.toLowerCase()
  return props.options.filter(o => o.label.toLowerCase().includes(q))
})

const toggleDropdown = () => {
  if (props.disabled) return
  isOpen.value = !isOpen.value
  if (isOpen.value && props.searchable && props.options.length > 3) {
    const isTouchDevice = 'ontouchstart' in window || navigator.maxTouchPoints > 0
    if (!isTouchDevice) {
      nextTick(() => searchInputRef.value?.focus())
    }
  }
}

const selectOption = (value: string | number) => {
  emit('update:modelValue', value as string)
  isOpen.value = false
  searchQuery.value = ''
}

const handleEdit = (value: string | number) => {
  isOpen.value = false
  searchQuery.value = ''
  emit('edit-option', value)
}

const handleDelete = (value: string | number) => {
  isOpen.value = false
  searchQuery.value = ''
  emit('delete-option', value)
}

const closeAndFocusTrigger = () => {
  isOpen.value = false
  searchQuery.value = ''
  triggerRef.value?.focus()
}

const handleClickOutside = (e: MouseEvent) => {
  if (!isOpen.value) return
  const target = e.target as Node
  if (dropdownRef.value?.contains(target)) return
  if (menuRef.value?.contains(target)) return
  isOpen.value = false
  searchQuery.value = ''
}

const handleKeydown = (e: KeyboardEvent) => {
  if (e.key === 'Escape' && isOpen.value) {
    e.stopPropagation()
    closeAndFocusTrigger()
  }
}

onMounted(() => {
  document.addEventListener('click', handleClickOutside, true)
  document.addEventListener('keydown', handleKeydown, true)
})
onUnmounted(() => {
  document.removeEventListener('click', handleClickOutside, true)
  document.removeEventListener('keydown', handleKeydown, true)
})

watch(() => isOpen.value, (val) => {
  if (!val) searchQuery.value = ''
})
</script>
