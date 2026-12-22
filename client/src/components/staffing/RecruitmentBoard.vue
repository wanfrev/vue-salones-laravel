<template>
  <div>
    <header class="mb-4 flex items-center justify-between gap-3">
      <div class="flex min-w-0 items-center gap-2">
        <UsersGroupRoundedIcon class="h-4 w-4 shrink-0 text-primary" />
        <h1 class="truncate text-xl font-bold tracking-tight text-text sm:text-2xl">
          {{ isAdmin ? t('recruiters.title') : t('recruiters.myTitle') }}
        </h1>
      </div>
      <button type="button"
        class="flex shrink-0 items-center gap-2 rounded-xl bg-primary px-3.5 py-2.5 text-sm font-semibold text-text-inverse shadow-sm shadow-primary/20 transition-theme hover:bg-primary-hover"
        @click="openNew">
        <AddCircleIcon class="h-4 w-4" />
        <span>{{ t('recruiters.newRecruitment') }}</span>
      </button>
    </header>

    <!-- Single card container (design.md §2) -->
    <div class="overflow-hidden rounded-2xl border border-border bg-surface shadow-sm">
      <!-- Stats strip -->
      <dl class="grid grid-cols-2 divide-x divide-border-subtle border-b border-border-subtle lg:grid-cols-4 [&>*:nth-child(n+3)]:border-t lg:[&>*:nth-child(n+3)]:border-t-0">
        <div class="px-4 py-3">
          <dt class="text-[11px] font-bold uppercase tracking-wider text-text-muted">{{ t('recruiters.stat.total') }}</dt>
          <dd class="text-lg font-bold tabular-nums text-text">{{ ownerFiltered.length }}</dd>
        </div>
        <div class="px-4 py-3">
          <dt class="text-[11px] font-bold uppercase tracking-wider text-text-muted">{{ t('recruiters.stat.active') }}</dt>
          <dd class="text-lg font-bold tabular-nums text-success">{{ counts.active }}</dd>
        </div>
        <div class="px-4 py-3">
          <dt class="text-[11px] font-bold uppercase tracking-wider text-text-muted">{{ t('recruiters.stat.pending') }}</dt>
          <dd class="text-lg font-bold tabular-nums text-warning">{{ counts.pending }}</dd>
        </div>
        <div class="px-4 py-3">
          <dt class="text-[11px] font-bold uppercase tracking-wider text-text-muted">{{ t('recruiters.stat.inactive') }}</dt>
          <dd class="text-lg font-bold tabular-nums text-text-muted">{{ counts.inactive }}</dd>
        </div>
      </dl>

      <!-- Search + status filter -->
      <div class="flex flex-wrap items-center justify-between gap-3 border-b border-border-subtle px-3 py-2.5 sm:px-4">
        <div class="relative min-w-0 flex-1 sm:max-w-sm">
          <MagnifierIcon class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-text-muted" />
          <input v-model="search" type="text" :placeholder="t('recruiters.search')" :aria-label="t('recruiters.search')"
            class="w-full rounded-xl border border-border bg-bg-secondary/40 py-2 pl-9 pr-3 text-sm text-text outline-none transition-colors placeholder:text-text-muted focus:border-primary focus:bg-surface focus:ring-2 focus:ring-primary/15" />
        </div>

        <div class="inline-flex divide-x divide-border overflow-hidden rounded-xl border border-border text-xs font-medium">
          <button v-for="opt in statusTabs" :key="opt.value" type="button"
            class="px-3 py-1.5 transition-colors"
            :class="statusFilter === opt.value ? 'bg-primary/10 font-semibold text-primary' : 'text-text-secondary hover:bg-bg-secondary hover:text-text'"
            @click="statusFilter = opt.value">
            {{ opt.label }} ({{ opt.count }})
          </button>
        </div>
      </div>

      <!-- Loading -->
      <div v-if="ctx.isLoading.value" class="divide-y divide-border-subtle" aria-busy="true">
        <div v-for="n in 4" :key="n" class="flex items-center gap-4 px-4 py-3.5">
          <span class="h-3 w-36 animate-pulse rounded bg-bg-secondary" />
          <span class="h-3 flex-1 animate-pulse rounded bg-bg-secondary" />
          <span class="h-3 w-20 animate-pulse rounded bg-bg-secondary" />
        </div>
      </div>

      <!-- Empty -->
      <div v-else-if="ownerFiltered.length === 0" class="flex flex-col items-center justify-center px-4 py-14 text-center">
        <div class="mb-3 flex h-12 w-12 items-center justify-center rounded-2xl bg-bg-secondary">
          <UsersGroupRoundedIcon class="h-6 w-6 text-text-muted" />
        </div>
        <p class="text-base font-semibold text-text">{{ t('recruiters.empty') }}</p>
        <p class="mt-1 max-w-md text-sm text-text-muted">{{ t('recruiters.emptyHint') }}</p>
      </div>

      <div v-else-if="filtered.length === 0" class="py-12 text-center text-sm text-text-muted">
        {{ t('recruiters.emptyFilter') }}
      </div>

      <!-- Table -->
      <div v-else class="scroll-thin overflow-x-auto overflow-y-hidden">
        <table class="w-full text-sm">
          <thead>
            <tr class="border-b border-border-subtle bg-bg-secondary/30 text-left text-[11px] font-bold uppercase tracking-wider text-text-muted">
              <th class="px-4 py-2.5">{{ t('recruiters.col.employee') }}</th>
              <th v-if="isAdmin && !ownerId" class="px-3 py-2.5">{{ t('recruiters.col.recruiter') }}</th>
              <th class="px-3 py-2.5">{{ t('recruiters.col.company') }}</th>
              <th class="px-3 py-2.5">{{ t('recruiters.col.recruitedAt') }}</th>
              <th class="px-3 py-2.5">{{ t('recruiters.col.rate') }}</th>
              <th class="px-3 py-2.5">{{ t('recruiters.col.status') }}</th>
              <th class="w-24 px-3 py-2.5"></th>
            </tr>
          </thead>
          <tbody class="divide-y divide-border-subtle">
            <tr v-for="row in filtered" :key="row.id" class="transition-colors hover:bg-bg-secondary/30">
              <td class="px-4 py-2.5">
                <div class="flex flex-wrap items-center gap-1.5">
                  <p class="font-medium text-text">{{ row.employeeName || row.candidateName }}</p>
                  <span v-if="row.employeeId && row.employeeActive === false"
                    class="rounded-full bg-bg-secondary px-1.5 py-0.5 text-[10px] font-semibold text-text-muted">
                    {{ t('recruiters.workerInactiveBadge') }}
                  </span>
                </div>
                <p v-if="!row.employeeId" class="text-xs text-warning">{{ t('recruiters.unlinkedHint') }}</p>
                <p v-else-if="row.candidatePhone" class="text-xs text-text-muted">{{ row.candidatePhone }}</p>
                <p v-if="row.notes" class="mt-0.5 line-clamp-1 text-xs text-text-muted">{{ row.notes }}</p>
              </td>
              <td v-if="isAdmin && !ownerId" class="px-3 py-2.5 text-text-secondary">
                {{ row.recruiterName }}
              </td>
              <td class="px-3 py-2.5 text-text-secondary">
                <span v-if="row.assignedCompanies.length > 0">{{ row.assignedCompanies.join(', ') }}</span>
                <span v-else-if="row.companyName" class="text-text-muted">{{ row.companyName }}</span>
                <span v-else class="text-text-muted">—</span>
              </td>
              <td class="px-3 py-2.5 tabular-nums text-text-secondary">
                {{ formatDateShort(row.recruitedAt) }}
              </td>
              <td class="px-3 py-2.5">
                <span v-if="effectiveRate(row)" class="font-semibold tabular-nums text-text">
                  {{ effectiveRate(row) }}
                </span>
                <span v-else class="text-xs text-warning">{{ t('recruiters.rate.notSet') }}</span>
                <span v-if="row.isCommissionOverride" class="ml-1.5 rounded-full bg-primary/10 px-1.5 py-0.5 text-[10px] font-semibold text-primary">
                  {{ t('recruiters.rate.overrideBadge') }}
                </span>
              </td>
              <td class="px-3 py-2.5">
                <span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold" :class="statusClass(row.status)">
                  {{ t(`recruiters.status.${row.status}` as MessageKey) }}
                </span>
              </td>
              <td class="px-3 py-2.5 text-right">
                <div class="inline-flex items-center gap-1">
                  <button v-if="!row.employeeId" type="button"
                    class="rounded-lg px-2 py-1 text-xs font-semibold text-primary transition-colors hover:bg-primary/10"
                    :title="t('recruiters.action.linkWorker')" @click="openLink(row)">
                    {{ t('recruiters.action.linkWorker') }}
                  </button>
                  <button type="button"
                    class="rounded-lg p-1.5 text-text-muted transition-colors hover:bg-bg-secondary hover:text-primary"
                    :title="t('recruiters.action.edit')" :aria-label="t('recruiters.action.edit')" @click="openEdit(row)">
                    <PenIcon class="h-4 w-4" />
                  </button>
                  <button type="button"
                    class="rounded-lg p-1.5 text-text-muted transition-colors hover:bg-danger/10 hover:text-danger"
                    :title="t('recruiters.action.delete')" :aria-label="t('recruiters.action.delete')" @click="confirmDelete(row)">
                    <TrashBin2Icon class="h-4 w-4" />
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <RecruitmentFormModal
      v-if="showModal"
      :is-admin="isAdmin"
      :editing="editingRow"
      :prefer-link-mode="preferLinkMode"
      :default-recruiter-id="ownerId ?? null"
      :recruiters="recruiters"
      :workers="ctx.workers.value"
      :companies="ctx.companies.value"
      :is-saving="ctx.createMutation.isPending.value || ctx.updateMutation.isPending.value"
      @close="closeModal"
      @save="handleSave"
    />
  </div>
</template>

<script setup lang="ts">
import { computed, ref, toRef } from 'vue'
import { useRecruitments } from '../../composables/staffing/useRecruiters'
import {
  formatRateShort,
  type RecruiterCommissionBasis,
  type RecruiterRow,
  type RecruitmentInput,
  type RecruitmentRow,
  type RecruitmentStatus,
} from '../../services/staffing/staffingRecruitersService'
import RecruitmentFormModal from './RecruitmentFormModal.vue'
import { useI18n, type MessageKey } from '../../i18n'
import { AddCircleIcon, MagnifierIcon, PenIcon, TrashBin2Icon, UsersGroupRoundedIcon } from '@solar-icons/vue/linear'

const props = withDefaults(defineProps<{
  businessId: string | null
  ownerId?: string | null
  isAdmin?: boolean
  recruiters?: RecruiterRow[]
}>(), {
  ownerId: null,
  isAdmin: false,
  recruiters: () => [],
})

const { t } = useI18n()
const ctx = useRecruitments(toRef(props, 'businessId'))

const search = ref('')
const statusFilter = ref<'all' | RecruitmentStatus>('all')

const ownerFiltered = computed(() => {
  if (!props.ownerId) return ctx.recruitments.value
  return ctx.recruitments.value.filter(r => r.recruiterId === props.ownerId)
})

const counts = computed(() => {
  let active = 0
  let pending = 0
  let inactive = 0
  for (const r of ownerFiltered.value) {
    if (r.status === 'active') active++
    else if (r.status === 'pending') pending++
    else inactive++
  }
  return { active, pending, inactive }
})

const statusTabs = computed(() => [
  { value: 'all' as const, label: t('crm.filterAll', { n: ownerFiltered.value.length }).replace(/\s*\(\d+\)$/, ''), count: ownerFiltered.value.length },
  { value: 'active' as const, label: t('recruiters.status.active'), count: counts.value.active },
  { value: 'pending' as const, label: t('recruiters.status.pending'), count: counts.value.pending },
  { value: 'inactive' as const, label: t('recruiters.status.inactive'), count: counts.value.inactive },
])

const filtered = computed(() => {
  const q = search.value.trim().toLowerCase()
  const st = statusFilter.value
  return ownerFiltered.value.filter((r) => {
    if (st !== 'all' && r.status !== st) return false
    if (!q) return true
    const haystack = [
      r.employeeName,
      r.candidateName,
      r.candidatePhone,
      r.recruiterName,
      r.companyName,
      ...r.assignedCompanies,
      r.notes,
    ].filter(Boolean).join(' ').toLowerCase()
    return haystack.includes(q)
  })
})

const basisShort = (b: RecruiterCommissionBasis) => t(`recruiters.basis.${b}` as MessageKey)
const effectiveRate = (row: RecruitmentRow) =>
  formatRateShort(row.effectiveCommissionType, row.effectiveCommissionValue, row.effectiveCommissionBasis, basisShort)

const statusClass = (status: RecruitmentStatus) => {
  if (status === 'active') return 'bg-success/10 text-success'
  if (status === 'pending') return 'bg-warning/10 text-warning'
  return 'bg-bg-secondary text-text-muted'
}

const formatDateShort = (iso: string) => {
  if (!iso) return '—'
  const [y, m, d] = iso.slice(0, 10).split('-')
  return y && m && d ? `${m}/${d}/${y}` : iso
}

const showModal = ref(false)
const editingRow = ref<RecruitmentRow | null>(null)
const preferLinkMode = ref(false)

const openNew = () => {
  editingRow.value = null
  preferLinkMode.value = false
  showModal.value = true
}

const openEdit = (row: RecruitmentRow) => {
  editingRow.value = row
  preferLinkMode.value = false
  showModal.value = true
}

const openLink = (row: RecruitmentRow) => {
  editingRow.value = row
  preferLinkMode.value = true
  showModal.value = true
}

const closeModal = () => {
  showModal.value = false
  editingRow.value = null
  preferLinkMode.value = false
}

const handleSave = (payload: RecruitmentInput, editingId?: string) => {
  if (editingId) {
    ctx.updateMutation.mutate({ id: editingId, payload }, { onSuccess: closeModal })
  } else {
    ctx.createMutation.mutate(payload, { onSuccess: closeModal })
  }
}

const confirmDelete = (row: RecruitmentRow) => {
  const name = row.employeeName || row.candidateName
  const msg = row.employeeId
    ? t('recruiters.confirmDeleteLinked', { name })
    : t('recruiters.confirmDeleteRow', { name })
  if (!window.confirm(msg)) return
  ctx.deleteMutation.mutate(row.id)
}
</script>
