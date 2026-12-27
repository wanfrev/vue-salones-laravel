<template>
  <Teleport to="body">
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 px-4 py-6" @click.self="emit('close')">
      <form class="flex w-full max-w-lg max-h-[90vh] flex-col overflow-hidden rounded-lg border border-border bg-surface shadow-lg" @submit.prevent="handleSubmit">
        <div class="shrink-0 border-b border-border-subtle px-6 py-4">
          <h2 class="text-lg font-semibold text-text">
            {{ editing ? t('recruiters.form.editTitle') : t('recruiters.form.newTitle') }}
          </h2>
        </div>

        <div class="scroll-thin flex-1 space-y-4 overflow-y-auto px-6 py-4">
          <!-- Admin-only recruiter selector -->
          <div v-if="isAdmin">
            <label class="mb-1 block text-sm font-medium text-text" for="rec-owner">{{ t('recruiters.form.recruiter') }}</label>
            <select id="rec-owner" v-model="form.recruiterId" required :class="inputClass">
              <option value="" disabled>{{ t('recruiters.form.selectRecruiter') }}</option>
              <option v-for="r in recruiters" :key="r.id" :value="r.id">{{ r.name }}</option>
            </select>
          </div>

          <!-- Mode switcher: existing Team worker vs new candidate to link later -->
          <div>
            <div class="inline-flex w-full divide-x divide-border overflow-hidden rounded-md border border-border text-xs font-medium">
              <button type="button" class="flex-1 px-3 py-2 transition-colors"
                :class="mode === 'existing' ? 'bg-[var(--color-nav-active)] font-semibold text-[var(--color-nav-active-text)]' : 'text-text-secondary hover:bg-bg-secondary hover:text-text'"
                @click="switchMode('existing')">
                {{ t('recruiters.form.modeExisting') }}
              </button>
              <button type="button" class="flex-1 px-3 py-2 transition-colors"
                :class="mode === 'candidate' ? 'bg-[var(--color-nav-active)] font-semibold text-[var(--color-nav-active-text)]' : 'text-text-secondary hover:bg-bg-secondary hover:text-text'"
                @click="switchMode('candidate')">
                {{ t('recruiters.form.modeCandidate') }}
              </button>
            </div>
          </div>

          <div v-if="mode === 'existing'" class="space-y-2">
            <FormSearchSelect
              v-model="form.employeeId"
              :options="workerOptions"
              :label="t('recruiters.form.worker')"
              :placeholder="t('recruiters.form.selectWorker')"
              :search-placeholder="t('recruiters.form.searchWorker')"
              required
            />

            <div v-if="selectedWorker" class="rounded-md border border-border-subtle bg-bg-secondary/40 px-3 py-2.5 text-xs">
              <div class="flex flex-wrap items-center justify-between gap-2">
                <span class="font-semibold text-text">{{ selectedWorker.name }}</span>
                <span class="rounded px-2 py-0.5 text-[10px] font-semibold"
                  :class="selectedWorker.active ? 'bg-success/10 text-success' : 'bg-warning/10 text-warning'">
                  {{ selectedWorker.active ? t('recruiters.form.workerActive') : t('recruiters.workerInactiveBadge') }}
                </span>
              </div>
              <p class="mt-1 text-text-secondary">
                <span>{{ selectedWorker.companies.length > 0 ? selectedWorker.companies.join(', ') : t('recruiters.form.workerNoCompany') }}</span>
                <span v-if="selectedWorker.phone"> · {{ selectedWorker.phone }}</span>
              </p>
              <p class="mt-1 text-[11px] text-text-muted">{{ t('recruiters.form.homonymHint') }}</p>
              <button v-if="editing && editing.employeeId" type="button"
                class="mt-1.5 text-[11px] font-semibold text-primary hover:underline"
                @click="unlinkToCandidate">
                {{ t('recruiters.form.unlinkToCandidate') }}
              </button>
            </div>
          </div>

          <div v-else class="space-y-3">
            <div>
              <label class="mb-1 block text-sm font-medium text-text" for="cand-name">{{ t('recruiters.form.candidateName') }}</label>
              <input id="cand-name" v-model="form.candidateName" type="text" required
                :placeholder="t('recruiters.form.candidateNamePlaceholder')" :class="inputClass" />
            </div>
            <div>
              <label class="mb-1 block text-sm font-medium text-text" for="cand-phone">{{ t('recruiters.form.candidatePhone') }}</label>
              <input id="cand-phone" v-model="form.candidatePhone" type="text" :class="inputClass" />
            </div>
          </div>

          <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <div>
              <label class="mb-1 block text-sm font-medium text-text" for="rec-date">{{ t('recruiters.form.recruitedAt') }}</label>
              <input id="rec-date" v-model="form.recruitedAt" type="date" required :class="inputClass" />
              <p class="mt-1 text-[11px] text-text-muted">{{ t('recruiters.form.recruitedAtHint') }}</p>
            </div>

            <div>
              <label class="mb-1 block text-sm font-medium text-text" for="rec-company">{{ t('recruiters.form.company') }}</label>
              <select id="rec-company" v-model="form.companyId" :class="inputClass">
                <option value="">{{ t('recruiters.form.selectCompany') }}</option>
                <option v-for="c in companies" :key="c.id" :value="c.id">{{ c.name }}</option>
              </select>
            </div>
          </div>

          <div v-if="isAdmin && editing">
            <label class="mb-1 block text-sm font-medium text-text" for="rec-status">{{ t('recruiters.form.status') }}</label>
            <select id="rec-status" v-model="form.status" :class="inputClass">
              <option value="active" :disabled="!form.employeeId">{{ t('recruiters.status.active') }}</option>
              <option value="pending">{{ t('recruiters.status.pending') }}</option>
              <option value="inactive">{{ t('recruiters.status.inactive') }}</option>
            </select>
          </div>

          <!-- Admin-only optional per-recruitment commission override -->
          <div v-if="isAdmin" class="rounded-lg border border-border bg-bg-secondary/30 p-3 space-y-3">
            <label class="flex items-start gap-2 cursor-pointer">
              <input v-model="form.useCustomRate" type="checkbox" class="mt-0.5 h-4 w-4 rounded border-border" />
              <span>
                <span class="block text-sm font-medium text-text">{{ t('recruiters.form.customRateToggle') }}</span>
                <span class="block text-xs text-text-muted">{{ t('recruiters.form.customRateHint') }}</span>
              </span>
            </label>

            <div v-if="form.useCustomRate" class="grid grid-cols-1 gap-3 sm:grid-cols-2">
              <div>
                <label class="mb-1 block text-xs font-medium text-text-muted" for="ov-type">{{ t('recruiters.modal.commissionType') }}</label>
                <select id="ov-type" v-model="form.commissionType" :class="inputClass">
                  <option value="flat_per_hour">{{ t('recruiters.modal.typeFlat') }}</option>
                  <option value="percentage">{{ t('recruiters.modal.typePercentage') }}</option>
                </select>
              </div>
              <div>
                <label class="mb-1 block text-xs font-medium text-text-muted" for="ov-val">
                  {{ form.commissionType === 'flat_per_hour' ? t('recruiters.modal.rateFlatLabel') : t('recruiters.modal.ratePctLabel') }}
                </label>
                <input id="ov-val" v-model.number="form.commissionValue" type="number" step="0.01" min="0"
                  :max="form.commissionType === 'percentage' ? 100 : 10000" required :class="inputClass" />
              </div>
              <div v-if="form.commissionType === 'percentage'" class="sm:col-span-2">
                <label class="mb-1 block text-xs font-medium text-text-muted" for="ov-basis">{{ t('recruiters.modal.basisLabel') }}</label>
                <select id="ov-basis" v-model="form.commissionBasis" :class="inputClass">
                  <option value="gross">{{ t('recruiters.basis.grossFull') }}</option>
                  <option value="invoice">{{ t('recruiters.basis.invoiceFull') }}</option>
                  <option value="margin">{{ t('recruiters.basis.marginFull') }}</option>
                  <option value="payout">{{ t('recruiters.basis.payoutFull') }}</option>
                </select>
              </div>
            </div>
          </div>

          <div>
            <label class="mb-1 block text-sm font-medium text-text" for="rec-notes">{{ t('recruiters.form.notes') }}</label>
            <textarea id="rec-notes" v-model="form.notes" rows="2" :placeholder="t('recruiters.form.notesPlaceholder')" :class="inputClass" />
          </div>
        </div>

        <div class="flex shrink-0 items-center justify-end gap-3 border-t border-border-subtle bg-surface px-6 py-4">
          <button type="button"
            class="rounded-lg border border-border px-4 py-2 text-sm font-semibold text-text-secondary transition-theme hover:bg-bg-secondary"
            @click="emit('close')">
            {{ t('common.cancel') }}
          </button>
          <button type="submit" :disabled="isSaving || !canSubmit"
            class="inline-flex items-center justify-center rounded-md bg-primary px-4 py-2 text-sm font-semibold text-text-inverse transition-theme hover:bg-primary-hover disabled:cursor-not-allowed disabled:opacity-60">
            {{ isSaving ? t('common.saving') : t('common.save') }}
          </button>
        </div>
      </form>
    </div>
  </Teleport>
</template>

<script setup lang="ts">
import { computed, reactive, ref } from 'vue'
import { FormSearchSelect } from '../forms'
import { useI18n } from '../../i18n'
import type {
  RecruiterCommissionBasis,
  RecruiterCommissionType,
  RecruiterRow,
  RecruitmentCompanyOption,
  RecruitmentInput,
  RecruitmentRow,
  RecruitmentStatus,
  RecruitmentWorkerOption,
} from '../../services/staffing/staffingRecruitersService'

const props = defineProps<{
  isAdmin: boolean
  editing: RecruitmentRow | null
  defaultRecruiterId: string | null
  recruiters: RecruiterRow[]
  workers: RecruitmentWorkerOption[]
  companies: RecruitmentCompanyOption[]
  isSaving: boolean
  preferLinkMode?: boolean
}>()

const emit = defineEmits<{
  close: []
  save: [payload: RecruitmentInput, editingId?: string]
}>()

const { t } = useI18n()
const inputClass =
  'w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text outline-none transition-theme focus:border-primary focus:ring-2 focus:ring-primary/30'

const todayISO = () => {
  const d = new Date()
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`
}

const initialMode: 'existing' | 'candidate' = props.preferLinkMode
  ? 'existing'
  : props.editing
    ? (props.editing.employeeId ? 'existing' : 'candidate')
    : 'existing'

const mode = ref<'existing' | 'candidate'>(initialMode)

const form = reactive({
  recruiterId: props.editing?.recruiterId ?? props.defaultRecruiterId ?? props.recruiters[0]?.id ?? '',
  employeeId: props.editing?.employeeId ?? '',
  candidateName: props.editing?.candidateName ?? '',
  candidatePhone: props.editing?.candidatePhone ?? '',
  companyId: props.editing?.companyId ?? '',
  recruitedAt: props.editing?.recruitedAt || todayISO(),
  status: (props.editing?.status ?? 'active') as RecruitmentStatus,
  useCustomRate: Boolean(props.editing?.isCommissionOverride),
  commissionType: (props.editing?.commissionType ?? 'flat_per_hour') as RecruiterCommissionType,
  commissionValue: props.editing?.commissionValue ?? 1,
  commissionBasis: (props.editing?.commissionBasis ?? 'gross') as RecruiterCommissionBasis,
  notes: props.editing?.notes ?? '',
})

const switchMode = (next: 'existing' | 'candidate') => {
  mode.value = next
  if (next === 'candidate') {
    form.employeeId = ''
  }
}

const unlinkToCandidate = () => {
  const prevPhone = selectedWorker.value?.phone ?? null
  mode.value = 'candidate'
  form.employeeId = ''
  if (prevPhone && form.candidatePhone === prevPhone) {
    form.candidatePhone = ''
  }
}

const workerOptions = computed(() =>
  props.workers.map((w) => {
    const isCurrentRow = props.editing?.employeeId === w.id
    const disabled = w.alreadyClaimed && !isCurrentRow
    const parts: string[] = [w.name]
    if (!w.active) parts[0] = `${w.name} (${t('recruiters.form.workerInactive')})`
    if (w.companies.length > 0) parts.push(w.companies.join(', '))
    if (w.phone) parts.push(w.phone)
    const claimedTag = disabled ? ` (${t('recruiters.form.alreadyClaimed')})` : ''
    return {
      value: w.id,
      label: `${parts.join(' · ')}${claimedTag}`,
      disabled,
    }
  }),
)

const selectedWorker = computed(() =>
  form.employeeId ? props.workers.find(w => w.id === form.employeeId) ?? null : null,
)

const canSubmit = computed(() => {
  if (props.isAdmin && !form.recruiterId) return false
  if (mode.value === 'existing') return !!form.employeeId
  return form.candidateName.trim().length > 0
})

const handleSubmit = () => {
  if (!canSubmit.value) return
  const payload: RecruitmentInput = {
    ...(props.isAdmin ? { recruiter_id: form.recruiterId } : {}),
    employee_id: mode.value === 'existing' ? form.employeeId : null,
    candidate_name: mode.value === 'candidate' ? form.candidateName.trim() : undefined,
    candidate_phone: mode.value === 'candidate' ? (form.candidatePhone.trim() || null) : undefined,
    company_id: form.companyId || null,
    recruited_at: form.recruitedAt,
    notes: form.notes.trim() || null,
  }

  if (props.isAdmin) {
    if (props.editing) {
      payload.status = mode.value === 'candidate' && form.status === 'active' ? 'pending' : form.status
    }
    if (form.useCustomRate) {
      payload.commission_type = form.commissionType
      payload.commission_value = Number(form.commissionValue ?? 0)
      payload.commission_basis = form.commissionType === 'percentage' ? form.commissionBasis : null
    } else {
      payload.commission_type = null
      payload.commission_value = null
      payload.commission_basis = null
    }
  }

  emit('save', payload, props.editing?.id)
}
</script>
