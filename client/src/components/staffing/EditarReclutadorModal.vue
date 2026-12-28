<template>
  <ModalBase
    :is-open="true"
    :title="t('recruiters.modal.editTitle')"
    size="lg"
    :show-footer="true"
    @close="emit('close')"
  >
    <form ref="formRef" class="space-y-3.5" @submit.prevent="submit">
      <div>
        <label class="mb-1.5 block text-sm font-medium text-text-secondary" for="edit-rec-name">{{ t('crm.seller.name') }}</label>
        <input id="edit-rec-name" v-model="form.name" type="text" required :class="inputClass" />
      </div>
      <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
        <div>
          <label class="mb-1.5 block text-sm font-medium text-text-secondary" for="edit-rec-phone">{{ t('crm.seller.phone') }}</label>
          <input id="edit-rec-phone" v-model="form.phone" type="tel" :class="inputClass" />
        </div>
        <div>
          <label class="mb-1.5 block text-sm font-medium text-text-secondary" for="edit-rec-email">{{ t('crm.seller.email') }}</label>
          <input id="edit-rec-email" v-model="form.email" type="email" :class="inputClass" />
        </div>
      </div>
      <div>
        <label class="mb-1.5 block text-sm font-medium text-text-secondary" for="edit-rec-password">{{ t('crm.seller.newPassword') }}</label>
        <input id="edit-rec-password" v-model="form.password" type="password" minlength="6"
          :placeholder="t('crm.seller.keepPassword')" :class="inputClass" />
      </div>

      <div class="mt-4 space-y-3 border-t border-border-subtle pt-4">
        <p class="text-xs font-semibold uppercase tracking-wider text-text-secondary">{{ t('recruiters.modal.commissionSection') }}</p>

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
          <div>
            <label class="mb-1.5 block text-sm font-medium text-text-secondary" for="edit-rec-comm-type">{{ t('recruiters.modal.commissionType') }}</label>
            <select id="edit-rec-comm-type" v-model="form.commissionType" :class="inputClass">
              <option value="flat_per_hour">{{ t('recruiters.modal.typeFlat') }}</option>
              <option value="percentage">{{ t('recruiters.modal.typePercentage') }}</option>
              <option value="">{{ t('recruiters.modal.typeNone') }}</option>
            </select>
          </div>
          <div v-if="form.commissionType">
            <label class="mb-1.5 block text-sm font-medium text-text-secondary" for="edit-rec-comm-val">
              {{ form.commissionType === 'flat_per_hour' ? t('recruiters.modal.rateFlatLabel') : t('recruiters.modal.ratePctLabel') }}
            </label>
            <input
              id="edit-rec-comm-val"
              v-model.number="form.commissionValue"
              type="number"
              step="0.01"
              min="0"
              :max="form.commissionType === 'percentage' ? 100 : 10000"
              required
              class="tabular-nums"
              :class="inputClass"
            />
          </div>
        </div>

        <div v-if="form.commissionType === 'percentage'">
          <label class="mb-1.5 block text-sm font-medium text-text-secondary" for="edit-rec-comm-basis">{{ t('recruiters.modal.basisLabel') }}</label>
          <select id="edit-rec-comm-basis" v-model="form.commissionBasis" :class="inputClass">
            <option value="gross">{{ t('recruiters.basis.grossFull') }}</option>
            <option value="invoice">{{ t('recruiters.basis.invoiceFull') }}</option>
            <option value="margin">{{ t('recruiters.basis.marginFull') }}</option>
            <option value="payout">{{ t('recruiters.basis.payoutFull') }}</option>
          </select>
        </div>
      </div>

      <p v-if="error" class="text-sm text-danger">{{ error }}</p>
    </form>

    <!-- Assigned company assets (same pattern as EditarVendedorModal) -->
    <div class="mt-6 border-t border-border-subtle pt-4">
      <h3 class="mb-3 text-sm font-semibold text-text">{{ t('crm.seller.assets') }}</h3>

      <p v-if="!assetsCtx.isLoading.value && assetsCtx.assets.value.length === 0" class="rounded-xl bg-bg/60 p-3 text-center text-xs text-text-muted border border-dashed border-border">
        {{ t('crm.seller.noAssets') }}
      </p>

      <ul v-else class="mb-3 space-y-1.5">
        <li v-for="a in assetsCtx.assets.value" :key="a.id"
          class="flex items-center gap-2 rounded-xl bg-bg/60 border border-border-subtle px-3 py-2">
          <span class="shrink-0 rounded-lg bg-[var(--color-nav-active)] px-2 py-0.5 text-xs font-semibold text-[var(--color-nav-active-text)]">
            {{ assetTypeLabel(a.assetType) }}
          </span>
          <span class="min-w-0 flex-1 truncate text-sm text-text">{{ a.description }}</span>
          <button type="button" class="shrink-0 rounded-xl p-1.5 text-text-muted transition-theme hover:bg-danger/10 hover:text-danger"
            :title="t('crm.seller.removeAsset')" :aria-label="t('crm.seller.removeAsset')" @click="assetsCtx.deleteMutation.mutate(a.id)">
            <TrashBin2Icon class="h-4 w-4" />
          </button>
        </li>
      </ul>

      <form class="flex flex-wrap sm:flex-nowrap items-end gap-2" @submit.prevent="addAsset">
        <div class="w-full sm:w-36 shrink-0">
          <label class="mb-1 block text-xs font-medium text-text-muted" for="rec-asset-type">{{ t('crm.seller.assetType') }}</label>
          <select id="rec-asset-type" v-model="newAsset.assetType" :class="inputClass">
            <option v-for="opt in ASSET_TYPE_OPTIONS" :key="opt.value" :value="opt.value">{{ assetTypeLabel(opt.value) }}</option>
          </select>
        </div>
        <div class="min-w-0 flex-1">
          <label class="mb-1 block text-xs font-medium text-text-muted" for="rec-asset-desc">{{ t('crm.seller.assetDetail') }}</label>
          <input id="rec-asset-desc" v-model="newAsset.description" type="text" :placeholder="t('crm.seller.assetPlaceholder')" :class="inputClass" />
        </div>
        <button type="submit" :disabled="!newAsset.description.trim() || assetsCtx.createMutation.isPending.value"
          class="shrink-0 rounded-xl border border-border px-3.5 py-2.5 text-sm font-semibold text-text-secondary transition-theme hover:bg-bg-secondary disabled:cursor-not-allowed disabled:opacity-60">
          {{ t('crm.seller.add') }}
        </button>
      </form>
    </div>

    <template #footer>
      <div class="flex w-full items-center justify-between gap-2">
        <button type="button"
          class="rounded-xl border border-danger/30 px-4 py-2.5 text-sm font-semibold text-danger transition-theme hover:bg-danger/10"
          @click="confirmDelete">
          {{ t('recruiters.modal.deleteBtn') }}
        </button>
        <div class="flex items-center gap-2">
          <button type="button"
            class="rounded-xl border border-border px-4 py-2.5 text-sm font-medium text-text-secondary transition-theme hover:bg-bg-secondary"
            @click="emit('close')">
            {{ t('crm.seller.close') }}
          </button>
          <button type="button" :disabled="saving"
            class="inline-flex items-center justify-center rounded-xl bg-primary px-4 py-2.5 text-sm font-semibold text-text-inverse transition-theme hover:bg-primary-hover disabled:cursor-not-allowed disabled:opacity-60"
            @click="formRef?.requestSubmit()">
            {{ saving ? t('common.saving') : t('crm.seller.saveChanges') }}
          </button>
        </div>
      </div>
    </template>
  </ModalBase>
</template>

<script setup lang="ts">
import { reactive, ref, toRef } from 'vue'
import { useQueryClient } from '@tanstack/vue-query'
import { adminUpdateEmployee } from '../../services/adminService'
import { deleteEmpleado } from '../../services/equipoService'
import { useNotification } from '../../composables/common/useNotification'
import { useEmployeeAssets } from '../../composables/staffing/useEmployeeAssets'
import { ASSET_TYPE_OPTIONS, type AssetType } from '../../services/staffing/employeeAssetsService'
import type { RecruiterCommissionBasis, RecruiterCommissionType, RecruiterRow } from '../../services/staffing/staffingRecruitersService'
import { translateError } from '../../lib/errors'
import { confirmAction } from '../../lib/confirmDialog'
import { TrashBin2Icon } from '@solar-icons/vue/linear'
import ModalBase from '../common/ModalBase.vue'
import { useI18n, type MessageKey } from '../../i18n'

const { t } = useI18n()
const props = defineProps<{ recruiter: RecruiterRow }>()
const emit = defineEmits<{ close: []; updated: []; deleted: [] }>()

const inputClass =
  'w-full rounded-xl border border-border bg-surface-elevated px-3.5 py-2.5 text-base sm:text-sm text-text outline-none transition-theme focus:border-primary focus:ring-2 focus:ring-primary/20'

const queryClient = useQueryClient()
const { success, error: showError } = useNotification()
const formRef = ref<HTMLFormElement | null>(null)

const form = reactive({
  name: props.recruiter.name,
  phone: props.recruiter.phone ?? '',
  email: props.recruiter.email ?? '',
  password: '',
  commissionType: (props.recruiter.commissionType ?? '') as RecruiterCommissionType | '',
  commissionValue: props.recruiter.commissionValue ?? null,
  commissionBasis: (props.recruiter.commissionBasis ?? 'gross') as RecruiterCommissionBasis,
})
const saving = ref(false)
const error = ref('')

const submit = async () => {
  error.value = ''
  saving.value = true
  try {
    const type = form.commissionType || null
    await adminUpdateEmployee(props.recruiter.id, {
      full_name: form.name.trim(),
      email: form.email.trim(),
      phone: form.phone.trim() || null,
      is_recruiter: true,
      recruiter_commission_type: type,
      recruiter_commission_value: type ? (form.commissionValue ?? 0) : null,
      recruiter_commission_basis: type === 'percentage' ? form.commissionBasis : null,
      ...(form.password.trim() ? { password: form.password.trim() } : {}),
    })
    queryClient.invalidateQueries({ queryKey: ['staffing-recruiter-commissions'], exact: false })
    queryClient.invalidateQueries({ queryKey: ['staffing-recruitments'], exact: false })
    success(t('recruiters.modal.updated'))
    form.password = ''
    emit('updated')
  } catch (err) {
    error.value = translateError(err)
    showError(error.value)
  } finally {
    saving.value = false
  }
}

const assetsCtx = useEmployeeAssets(toRef(() => props.recruiter.id))
const newAsset = reactive({ assetType: 'telefono' as AssetType, description: '' })
const assetTypeLabel = (type: AssetType) => t(`crm.asset.${type}` as MessageKey)

const addAsset = () => {
  if (!newAsset.description.trim()) return
  assetsCtx.createMutation.mutate(
    { assetType: newAsset.assetType, description: newAsset.description.trim() },
    { onSuccess: () => { newAsset.description = '' } },
  )
}

const confirmDelete = async () => {
  const msg = t('recruiters.modal.confirmDelete', { name: props.recruiter.name })
  if (!(await confirmAction(msg))) return
  deleteEmpleado(props.recruiter.id)
    .then(({ deleted }) => {
      success(deleted ? t('recruiters.modal.deleted') : t('recruiters.modal.deletedInactive'))
      emit('deleted')
      emit('close')
    })
    .catch((err) => showError(translateError(err)))
}
</script>
