<template>
  <div class="w-full">
    <div class="flex items-center justify-between gap-4">
      <div class="flex-1 min-w-0">
        <label v-if="label" :for="toggleId" class="block cursor-pointer text-sm font-medium text-text">
          {{ label }}
          <span v-if="required" class="text-danger">*</span>
        </label>
        <p v-if="helperText" class="text-xs text-text-muted leading-relaxed mt-0.5">{{ helperText }}</p>
      </div>
      <button
        :id="toggleId"
        type="button"
        role="switch"
        :aria-checked="modelValue"
        @click="toggle"
        :disabled="disabled"
        :class="[
          'relative inline-flex h-6 w-11 shrink-0 cursor-pointer items-center rounded-full transition-theme focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2 focus:ring-offset-surface',
          'disabled:cursor-not-allowed',
          modelValue ? (disabled ? 'bg-primary/40' : 'bg-primary') : (disabled ? 'bg-border-strong/50' : 'bg-border-strong'),
        ]"
      >
        <span
          :class="[
            'inline-block h-4 w-4 transform rounded-full bg-text-inverse transition-theme shadow-sm',
            modelValue ? 'translate-x-6' : 'translate-x-1',
          ]"
        />
      </button>
    </div>
    <p v-if="error" class="mt-1 text-xs text-danger">{{ error }}</p>
  </div>
</template>

<script setup lang="ts">
import { computed, useId } from 'vue'

interface Props {
  modelValue: boolean
  label?: string
  required?: boolean
  disabled?: boolean
  error?: string
  hint?: string
  description?: string
  id?: string
}

const props = defineProps<Props>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
}>()

const autoId = useId()
const toggleId = computed(() => props.id || autoId)
const helperText = computed(() => props.hint || props.description)

const toggle = () => {
  if (!props.disabled) {
    emit('update:modelValue', !props.modelValue)
  }
}
</script>
