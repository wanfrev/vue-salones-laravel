<template>
  <Teleport to="body">
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 px-4 py-6" @click.self="emit('close')">
      <form class="flex w-full max-w-md max-h-[90vh] flex-col overflow-hidden rounded-2xl border border-border bg-surface shadow-xl" @submit.prevent="submit">
        <div class="shrink-0 border-b border-border-subtle px-6 py-4">
          <h2 class="text-lg font-semibold text-text">{{ t('recruiters.modal.newTitle') }}</h2>
          <p class="text-sm text-text-muted">{{ t('recruiters.modal.newIntro') }}</p>
        </div>

        <div class="scroll-thin flex-1 space-y-3 overflow-y-auto px-6 py-4">
          <div>
            <label class="mb-1 block text-sm font-medium text-text" for="rec-name">{{ t('crm.seller.name') }}</label>
            <input id="rec-name" v-model="form.name" type="text" required :class="inputClass" />
          </div>
          <div>
            <label class="mb-1 block text-sm font-medium text-text" for="rec-phone">{{ t('crm.seller.phone') }}</label>
            <input id="rec-phone" v-model="form.phone" type="text" :class="inputClass" />
          </div>
          <div>
            <label class="mb-1 block text-sm font-medium text-text" for="rec-email">{{ t('crm.seller.email') }}</label>
            <input id="rec-email" v-model="form.email" type="email" required :class="inputClass" />
          </div>
          <div>
            <label class="mb-1 block text-sm font-medium text-text" for="rec-password">{{ t('crm.seller.password') }}</label>
            <input id="rec-password" v-model="form.password" type="password" required minlength="6" :class="inputClass" />
          </div>

          <div class="mt-4 space-y-3 border-t border-border pt-4">
            <p class="text-xs font-bold uppercase tracking-wider text-primary">{{ t('recruiters.modal.commissionSection') }}</p>

            <div>
              <label class="mb-1 block text-sm font-medium text-text" for="rec-comm-type">{{ t('recruiters.modal.commissionType') }}</label>
              <select id="rec-comm-type" v-model="form.commissionType" :class="inputClass">
                <option value="flat_per_hour">{{ t('recruiters.modal.typeFlat') }}</option>
                <option value="percentage">{{ t('recruiters.modal.typePercentage') }}</option>
                <option value="">{{ t('recruiters.modal.typeNone') }}</option>
              </select>
            </div>

            <div v-if="form.commissionType">
              <label class="mb-1 block text-sm font-medium text-text" for="rec-comm-val">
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
                :class="inputClass"
              />
            </div>

            <div v-if="form.commissionType === 'percentage'">
              <label class="mb-1 block text-sm font-medium text-text" for="rec-comm-basis">{{ t('recruiters.modal.basisLabel') }}</label>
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
        </div>

        <div class="flex shrink-0 items-center justify-end gap-3 border-t border-border-subtle bg-surface px-6 py-4">
          <button type="button"
            class="rounded-lg border border-border px-4 py-2 text-sm font-semibold text-text-secondary transition-theme hover:bg-bg-secondary"
            @click="emit('close')">
            {{ t('common.cancel') }}
          </button>
          <button type="submit" :disabled="saving"
            class="inline-flex items-center justify-center rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-text-inverse shadow-sm transition-theme hover:bg-primary-hover disabled:cursor-not-allowed disabled:opacity-60">
            {{ saving ? t('common.saving') : t('common.save') }}
          </button>
        </div>
      </form>
    </div>
  </Teleport>
</template>

<script setup lang="ts">
import { reactive, ref } from 'vue'
import { adminCreateEmployee } from '../../services/adminService'
import { useNotification } from '../../composables/common/useNotification'
import { translateError } from '../../lib/errors'
import { useI18n } from '../../i18n'
import type { RecruiterCommissionBasis, RecruiterCommissionType } from '../../services/staffing/staffingRecruitersService'

defineProps<{ businessId: string | null }>()
const emit = defineEmits<{ close: []; created: [] }>()

const inputClass =
  'w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text outline-none transition-theme focus:border-primary focus:ring-2 focus:ring-primary/30'

const { t } = useI18n()
const { success, error: showError } = useNotification()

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
