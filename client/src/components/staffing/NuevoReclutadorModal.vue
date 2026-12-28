<template>
  <ModalBase
    :is-open="true"
    :title="t('recruiters.modal.newTitle')"
    :subtitle="t('recruiters.modal.newIntro')"
    size="md"
    :is-loading="saving"
    :cancel-text="t('common.cancel')"
    :confirm-text="t('common.save')"
    :loading-text="t('common.saving')"
    @close="emit('close')"
    @confirm="formRef?.requestSubmit()"
  >
    <form ref="formRef" class="space-y-3.5" @submit.prevent="submit">
      <div>
        <label class="mb-1.5 block text-sm font-medium text-text-secondary" for="rec-name">{{ t('crm.seller.name') }}</label>
        <input id="rec-name" v-model="form.name" type="text" required :class="inputClass" />
      </div>
      <div>
        <label class="mb-1.5 block text-sm font-medium text-text-secondary" for="rec-phone">{{ t('crm.seller.phone') }}</label>
        <input id="rec-phone" v-model="form.phone" type="tel" :class="inputClass" />
      </div>
      <div>
        <label class="mb-1.5 block text-sm font-medium text-text-secondary" for="rec-email">{{ t('crm.seller.email') }}</label>
        <input id="rec-email" v-model="form.email" type="email" required :class="inputClass" />
      </div>
      <div>
        <label class="mb-1.5 block text-sm font-medium text-text-secondary" for="rec-password">{{ t('crm.seller.password') }}</label>
        <input id="rec-password" v-model="form.password" type="password" required minlength="6" :class="inputClass" />
      </div>

      <div class="mt-4 space-y-3 border-t border-border-subtle pt-4">
        <p class="text-xs font-semibold uppercase tracking-wider text-text-secondary">{{ t('recruiters.modal.commissionSection') }}</p>

        <div>
          <label class="mb-1.5 block text-sm font-medium text-text-secondary" for="rec-comm-type">{{ t('recruiters.modal.commissionType') }}</label>
          <select id="rec-comm-type" v-model="form.commissionType" :class="inputClass">
            <option value="flat_per_hour">{{ t('recruiters.modal.typeFlat') }}</option>
            <option value="percentage">{{ t('recruiters.modal.typePercentage') }}</option>
            <option value="">{{ t('recruiters.modal.typeNone') }}</option>
          </select>
        </div>

        <div v-if="form.commissionType">
          <label class="mb-1.5 block text-sm font-medium text-text-secondary" for="rec-comm-val">
            {{ form.commissionType === 'flat_per_hour' ? t('recruiters.modal.rateFlatLabel') : t('recruiters.modal.ratePctLabel') }}
          </label>
          <input
            id="rec-comm-val"
            v-model.number="form.commissionValue"
            type="number"
            step="0.01"
            min="0"
            :max="form.commissionType === 'percentage' ? 100 : 10000"
            required
            :placeholder="form.commissionType === 'flat_per_hour' ? '1.00' : '5'"
            class="tabular-nums"
            :class="inputClass"
          />
        </div>

        <div v-if="form.commissionType === 'percentage'">
          <label class="mb-1.5 block text-sm font-medium text-text-secondary" for="rec-comm-basis">{{ t('recruiters.modal.basisLabel') }}</label>
          <select id="rec-comm-basis" v-model="form.commissionBasis" :class="inputClass">
            <option value="gross">{{ t('recruiters.basis.grossFull') }}</option>
            <option value="invoice">{{ t('recruiters.basis.invoiceFull') }}</option>
            <option value="margin">{{ t('recruiters.basis.marginFull') }}</option>
            <option value="payout">{{ t('recruiters.basis.payoutFull') }}</option>
          </select>
          <p class="mt-1 text-xs text-text-muted">{{ t('recruiters.modal.basisHint') }}</p>
        </div>
      </div>

      <p v-if="error" class="text-sm text-danger">{{ error }}</p>
    </form>
  </ModalBase>
</template>

<script setup lang="ts">
import { reactive, ref } from 'vue'
import { adminCreateEmployee } from '../../services/adminService'
import { useNotification } from '../../composables/common/useNotification'
import { translateError } from '../../lib/errors'
import { useI18n } from '../../i18n'
import ModalBase from '../common/ModalBase.vue'
import type { RecruiterCommissionBasis, RecruiterCommissionType } from '../../services/staffing/staffingRecruitersService'

defineProps<{ businessId: string | null }>()
const emit = defineEmits<{ close: []; created: [] }>()

const inputClass =
  'w-full rounded-xl border border-border bg-surface-elevated px-3.5 py-2.5 text-base sm:text-sm text-text outline-none transition-theme focus:border-primary focus:ring-2 focus:ring-primary/20'

const { t } = useI18n()
const { success, error: showError } = useNotification()
const formRef = ref<HTMLFormElement | null>(null)

const form = reactive({
  name: '',
  phone: '',
  email: '',
  password: '',
  commissionType: 'flat_per_hour' as RecruiterCommissionType | '',
  commissionValue: null as number | null,
  commissionBasis: 'gross' as RecruiterCommissionBasis,
})
const saving = ref(false)
const error = ref('')

const submit = async () => {
  error.value = ''
  saving.value = true
  try {
    const type = form.commissionType || null
    await adminCreateEmployee({
      full_name: form.name.trim(),
      email: form.email.trim(),
      password: form.password,
      phone: form.phone.trim() || undefined,
      role: 'empleado',
      job_title: 'Reclutador',
      is_recruiter: true,
      recruiter_commission_type: type,
      recruiter_commission_value: type ? (form.commissionValue ?? 0) : null,
      recruiter_commission_basis: type === 'percentage' ? form.commissionBasis : null,
      disable_agenda: true,
      disable_inventory_edit: true,
      can_create_appointments: false,
      can_create_clients: false,
      can_access_consultorio: false,
      can_access_dental_clinical: false,
      gabinete_mode: false,
    })
    success(t('recruiters.modal.created'))
    emit('created')
    emit('close')
  } catch (err) {
    error.value = translateError(err)
    showError(error.value)
  } finally {
    saving.value = false
  }
}
</script>
