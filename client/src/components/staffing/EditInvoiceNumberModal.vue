<template>
  <ModalBase
    :is-open="show"
    :title="t('invoiceModal.editTitle')"
    :subtitle="t('invoiceModal.editIntro')"
    size="sm"
    :is-loading="Boolean(isUpdating)"
    :is-confirm-disabled="isUpdating || !invoiceNumber.trim()"
    :cancel-text="t('common.cancel')"
    :confirm-text="t('invoiceModal.saveNumber')"
    :loading-text="t('common.saving')"
    @close="emit('close')"
    @confirm="handleSubmit"
  >
    <form @submit.prevent="handleSubmit" class="space-y-4">
      <div>
        <label for="edit-invoice-number-input" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-text-muted">
          {{ t('invoiceModal.numberLabel') }} <span class="text-danger">*</span>
        </label>
        <input
          id="edit-invoice-number-input"
          v-model="invoiceNumber"
          type="text"
          required
          autofocus
          :placeholder="t('invoiceModal.numberPlaceholder')"
          class="w-full rounded-xl border border-border bg-surface-elevated px-3.5 py-2.5 text-base sm:text-sm font-medium text-text outline-none transition-theme focus:border-primary focus:ring-2 focus:ring-primary/20"
        />
      </div>

      <div v-if="errorMsg" class="rounded-xl bg-danger/10 p-3 text-xs text-danger">
        {{ errorMsg }}
      </div>
    </form>
  </ModalBase>
</template>

<script setup lang="ts">
import { ref, watch } from 'vue'
import { useI18n } from '../../i18n'
import ModalBase from '../common/ModalBase.vue'

const props = defineProps<{
  show: boolean
  currentNumber: string
  isUpdating?: boolean
}>()

const emit = defineEmits<{
  (e: 'close'): void
  (e: 'save', newNumber: string): void
}>()

const { t } = useI18n()
const invoiceNumber = ref('')
const errorMsg = ref('')

watch(() => props.show, (isOpen) => {
  if (isOpen) {
    invoiceNumber.value = props.currentNumber || ''
    errorMsg.value = ''
  }
})

const handleSubmit = () => {
  const trimmed = invoiceNumber.value.trim()
  if (!trimmed) {
    errorMsg.value = t('invoiceModal.numberEmpty')
    return
  }
  emit('save', trimmed)
}
</script>
