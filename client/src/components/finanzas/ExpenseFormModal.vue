<template>
  <ModalBase
    :is-open="isOpen"
    :title="isEditing ? t('finance.expense.titleEdit') : t('finance.expense.titleNew')"
    :subtitle="isEditing ? t('finance.expense.subtitleEdit') : t('finance.expense.subtitleNew')"
    size="md"
    :is-loading="isSaving"
    :cancel-text="t('common.cancel')"
    :confirm-text="t('common.save')"
    :loading-text="t('common.saving')"
    @close="$emit('close')"
    @confirm="formRef?.requestSubmit()"
  >
    <form ref="formRef" class="space-y-4" @submit.prevent="$emit('save')">
      <div>
        <label class="mb-1.5 block text-sm font-medium text-text-secondary" for="exp-name">{{ t('finance.expense.concept') }}</label>
        <input
          id="exp-name"
          v-model="form.name"
          type="text"
          class="w-full rounded-xl border border-border bg-surface-elevated px-3.5 py-2.5 text-base sm:text-sm text-text outline-none transition-theme focus:border-primary focus:ring-2 focus:ring-primary/20"
          :placeholder="t('finance.expense.conceptPlaceholder')"
          required
        />
        <p v-if="formErrors?.name" class="text-xs text-danger mt-1">{{ formErrors.name }}</p>
      </div>
      <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
        <div>
          <label class="mb-1.5 block text-sm font-medium text-text-secondary" for="exp-category">{{ t('finance.expense.category') }}</label>
          <select
            id="exp-category"
            v-model="form.category"
            class="w-full rounded-xl border border-border bg-surface-elevated px-3 py-2.5 text-base sm:text-sm text-text outline-none transition-theme focus:border-primary focus:ring-2 focus:ring-primary/20"
          >
            <option value="Fijos">{{ t('finance.expense.cat.Fijos') }}</option>
            <option value="Insumos">{{ t('finance.expense.cat.Insumos') }}</option>
            <option value="General">{{ t('finance.expense.cat.General') }}</option>
          </select>
        </div>
        <div>
          <label class="mb-1.5 block text-sm font-medium text-text-secondary" for="exp-amount">{{ t('finance.expense.amount') }}</label>
          <input
            id="exp-amount"
            v-model.number="form.amount"
            type="number"
            min="0"
            step="0.01"
            class="w-full rounded-xl border border-border bg-surface-elevated px-3 py-2.5 text-base sm:text-sm tabular-nums text-text outline-none transition-theme focus:border-primary focus:ring-2 focus:ring-primary/20"
            placeholder="0.00"
            required
          />
          <p v-if="formErrors?.amount" class="text-xs text-danger mt-1">{{ formErrors.amount }}</p>
        </div>
        <div>
          <label class="mb-1.5 block text-sm font-medium text-text-secondary" for="exp-currency">{{ t('finance.expense.currency') }}</label>
          <select
            id="exp-currency"
            v-model="form.currency"
            class="w-full rounded-xl border border-border bg-surface-elevated px-3 py-2.5 text-base sm:text-sm text-text outline-none transition-theme focus:border-primary focus:ring-2 focus:ring-primary/20"
          >
            <option value="USD">USD $</option>
            <option v-if="!isSingleCurrency" value="VES">Bs</option>
          </select>
        </div>
      </div>
      <div>
        <label class="mb-1.5 block text-sm font-medium text-text-secondary" for="exp-date">{{ t('finance.expense.date') }}</label>
        <input
          id="exp-date"
          v-model="form.expenseDate"
          type="date"
          class="w-full rounded-xl border border-border bg-surface-elevated px-3.5 py-2.5 text-base sm:text-sm text-text outline-none transition-theme focus:border-primary focus:ring-2 focus:ring-primary/20"
          required
        />
        <p v-if="formErrors?.expenseDate" class="text-xs text-danger mt-1">{{ formErrors.expenseDate }}</p>
      </div>
      <div>
        <label class="mb-1.5 block text-sm font-medium text-text-secondary" for="exp-notes">{{ t('finance.expense.notes') }}</label>
        <textarea
          id="exp-notes"
          v-model="form.notes"
          rows="2"
          class="w-full resize-none rounded-xl border border-border bg-surface-elevated px-3.5 py-2.5 text-base sm:text-sm text-text outline-none transition-theme focus:border-primary focus:ring-2 focus:ring-primary/20"
          :placeholder="t('finance.manual.optional')"
        />
      </div>
      <p v-if="saveError" class="text-sm text-danger">{{ saveError }}</p>
    </form>
  </ModalBase>
</template>

<script setup lang="ts">
import { ref } from 'vue'
import { useI18n } from '../../i18n'
import { useCurrency } from '../../composables/common/useCurrency'
import ModalBase from '../common/ModalBase.vue'

defineProps<{
  isOpen: boolean
  isEditing: boolean
  form: Record<string, string | number>
  saveError: string
  isSaving: boolean
  formErrors?: Record<string, string>
}>()

const formRef = ref<HTMLFormElement | null>(null)
const { isSingleCurrency } = useCurrency()
const { t } = useI18n()

defineEmits<{
  close: []
  save: []
}>()
</script>
