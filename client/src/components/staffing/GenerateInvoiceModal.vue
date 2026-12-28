<template>
  <ModalBase
    :is-open="show"
    :title="t('invoiceModal.generateTitle')"
    :subtitle="t('invoiceModal.generateIntro')"
    size="md"
    :is-loading="Boolean(isGenerating)"
    :is-confirm-disabled="isGenerating || !invoiceNumber.trim()"
    :cancel-text="t('common.cancel')"
    :confirm-text="t('hours.generateInvoice')"
    :loading-text="t('hours.generating')"
    @close="emit('close')"
    @confirm="handleSubmit"
  >
    <div class="space-y-4">
      <div v-if="companyName || total !== undefined" class="rounded-xl border border-border bg-bg/60 p-3.5 text-xs space-y-1.5">
        <div v-if="companyName" class="flex justify-between gap-2">
          <span class="text-text-muted">{{ t('invoiceModal.company') }}</span>
          <span class="font-medium text-text">{{ companyName }}</span>
        </div>
        <div v-if="total !== undefined" class="flex justify-between gap-2">
          <span class="text-text-muted">{{ t('invoiceModal.amount') }}</span>
          <span class="font-bold tabular-nums text-text">{{ formatUSD(total) }}</span>
        </div>
      </div>

      <form @submit.prevent="handleSubmit" class="space-y-4">
        <div>
          <label for="staffing-invoice-number" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-text-muted">
            {{ t('invoiceModal.numberLabel') }} <span class="text-danger">*</span>
          </label>
          <input
            id="staffing-invoice-number"
            v-model="invoiceNumber"
            type="text"
            required
            autofocus
            :placeholder="t('invoiceModal.numberPlaceholder')"
            class="w-full rounded-xl border border-border bg-surface-elevated px-3.5 py-2.5 text-base sm:text-sm font-medium text-text outline-none transition-theme focus:border-primary focus:ring-2 focus:ring-primary/20"
          />
          <p class="mt-1.5 text-xs text-text-muted">
            {{ t('invoiceModal.numberHint') }}
          </p>
        </div>

        <div v-if="errorMsg" class="rounded-xl bg-danger/10 p-3 text-xs text-danger">
          {{ errorMsg }}
        </div>
      </form>
    </div>
  </ModalBase>
</template>

<script setup lang="ts">
import { ref, watch } from 'vue'
import { useCurrency } from '../../composables/common/useCurrency'
import { useI18n } from '../../i18n'
import ModalBase from '../common/ModalBase.vue'

const props = defineProps<{
  show: boolean
  companyName?: string
  total?: number
  isGenerating?: boolean
}>()

const emit = defineEmits<{
  (e: 'close'): void
  (e: 'generate', invoiceNumber: string): void
}>()

const { formatUSD } = useCurrency()
const { t } = useI18n()
const invoiceNumber = ref('')
const errorMsg = ref('')

watch(() => props.show, (isOpen) => {
  if (isOpen) {
    invoiceNumber.value = ''
    errorMsg.value = ''
  }
})

const handleSubmit = () => {
  const trimmed = invoiceNumber.value.trim()
  if (!trimmed) {
    errorMsg.value = t('invoiceModal.numberRequired')
    return
  }
  emit('generate', trimmed)
}
</script>
