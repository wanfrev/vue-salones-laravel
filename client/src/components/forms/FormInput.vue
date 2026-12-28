<template>
  <div class="space-y-1.5 min-w-0 w-full" :class="attrs.class" :style="attrs.style as any">
    <label v-if="label" :for="inputId" class="block text-sm font-medium text-text-secondary">
      {{ label }}
      <span v-if="required" class="text-danger">*</span>
    </label>
    <div class="relative min-w-0 w-full">
      <div v-if="hasPrefixIcon" class="pointer-events-none absolute left-3 top-1/2 z-10 -translate-y-1/2 text-text-muted">
        <svg v-if="prefixIconPath" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" :d="prefixIconPath" />
        </svg>
        <component v-else-if="prefixIconComponent" :is="prefixIconComponent" :size="18" />
      </div>
      <input
        v-bind="inputAttrs"
        :id="inputId"
        :type="inputType"
        :value="modelValue"
        @input="handleInput"
        @blur="$emit('blur', $event)"
        @focus="$emit('focus', $event)"
        :placeholder="placeholder"
        :required="required"
        :disabled="disabled"
        :readonly="readonly"
        :autocomplete="autocomplete"
        :aria-invalid="error ? 'true' : undefined"
        :aria-describedby="feedbackId"
        :class="[
          'w-full min-w-0 max-w-full rounded-xl border bg-surface-elevated text-text outline-none transition-theme',
          'focus:border-primary focus:ring-2 focus:ring-primary/20',
          'disabled:cursor-not-allowed disabled:opacity-50 disabled:bg-bg-secondary',
          error ? 'border-danger focus:border-danger focus:ring-danger/20' : 'border-border hover:border-border-strong',
          hasPrefixIcon ? (inputType === 'date' ? 'pl-9' : 'pl-10') : 'pl-4',
          hasSuffixIcon || showPasswordToggle ? 'pr-10' : 'pr-4',
          sizeClasses[size],
        ]"
      />
      <button
        v-if="showPasswordToggle && type === 'password'"
        type="button"
        class="absolute right-3 top-1/2 z-10 -translate-y-1/2 text-xs font-semibold text-primary transition-colors hover:opacity-80"
        :aria-label="passwordVisible ? 'Ocultar contraseña' : 'Mostrar contraseña'"
        @click="passwordVisible = !passwordVisible"
      >
        {{ passwordVisible ? 'Ocultar' : 'Ver' }}
      </button>
      <div v-else-if="hasSuffixIcon" class="pointer-events-none absolute right-3 top-1/2 z-10 -translate-y-1/2 text-text-muted">
        <svg v-if="suffixIconPath" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" :d="suffixIconPath" />
        </svg>
        <component v-else-if="suffixIconComponent" :is="suffixIconComponent" :size="18" />
      </div>
    </div>
    <p v-if="error" :id="feedbackId" class="text-xs text-danger">{{ error }}</p>
    <p v-else-if="hint" :id="feedbackId" class="text-xs text-text-muted">{{ hint }}</p>
  </div>
</template>

<script setup lang="ts">
import { computed, ref, useAttrs, useId, type Component } from 'vue'

defineOptions({ inheritAttrs: false })

export type InputSize = 'sm' | 'md' | 'lg'
export type InputType = 'text' | 'email' | 'tel' | 'password' | 'number' | 'date' | 'time' | 'search' | 'url'

interface Props {
  modelValue: string | number | undefined
  label?: string
  type?: InputType
  placeholder?: string
  required?: boolean
  disabled?: boolean
  readonly?: boolean
  error?: string
  hint?: string
  prefixIcon?: string | Component
  suffixIcon?: string | Component
  size?: InputSize
  id?: string
  autocomplete?: string
  showPasswordToggle?: boolean
}

const props = withDefaults(defineProps<Props>(), {
  type: 'text',
  size: 'md',
})

const emit = defineEmits<{
  'update:modelValue': [value: string | number]
  blur: [event: FocusEvent]
  focus: [event: FocusEvent]
}>()

const attrs = useAttrs()
const inputAttrs = computed(() => {
  const { class: _class, style: _style, ...rest } = attrs
  return rest
})

const autoId = useId()
const inputId = computed(() => props.id || autoId)
const feedbackId = computed(() => (props.error || props.hint ? `${inputId.value}-feedback` : undefined))

const passwordVisible = ref(false)

const prefixIconPath = computed(() => (typeof props.prefixIcon === 'string' && props.prefixIcon.trim() ? props.prefixIcon : null))
const prefixIconComponent = computed(() => (props.prefixIcon && typeof props.prefixIcon !== 'string' ? (props.prefixIcon as Component) : null))
const hasPrefixIcon = computed(() => Boolean(prefixIconPath.value || prefixIconComponent.value))

const suffixIconPath = computed(() => (typeof props.suffixIcon === 'string' && props.suffixIcon.trim() ? props.suffixIcon : null))
const suffixIconComponent = computed(() => (props.suffixIcon && typeof props.suffixIcon !== 'string' ? (props.suffixIcon as Component) : null))
const hasSuffixIcon = computed(() => Boolean(suffixIconPath.value || suffixIconComponent.value))

const inputType = computed(() => {
  if (props.type === 'password' && props.showPasswordToggle && passwordVisible.value) {
    return 'text'
  }
  return props.type
})

const sizeClasses: Record<InputSize, string> = {
  sm: 'py-1.5 text-base sm:text-sm',
  md: 'py-2.5 text-base sm:text-sm',
  lg: 'py-3 text-base',
}

const handleInput = (event: Event) => {
  const target = event.target as HTMLInputElement
  const raw = target.value
  emit('update:modelValue', props.type === 'number' ? (raw === '' ? '' : Number(raw)) : raw)
}
</script>
