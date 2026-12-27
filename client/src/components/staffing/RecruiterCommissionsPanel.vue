<template>
  <section class="rounded-lg border border-border bg-surface p-4 lg:p-6">
    <!-- Header + filters -->
    <div class="flex flex-wrap items-start justify-between gap-3">
      <div>
        <div class="flex items-center gap-2">
          <NavClientsIcon class="h-4 w-4 shrink-0 text-primary" />
          <h2 class="text-sm font-semibold text-text">{{ t('recruiters.payroll.title') }}</h2>
        </div>
        <p class="mt-0.5 max-w-2xl text-xs text-text-muted">
          {{ t('recruiters.payroll.intro') }}
        </p>
      </div>

      <div class="flex flex-wrap items-center gap-2">
        <router-link to="/admin/crm?tab=reclutadores"
          class="rounded-md border border-border bg-surface px-3 py-2 text-xs font-semibold text-text-secondary transition-theme hover:bg-bg-secondary hover:text-text">
          {{ t('recruiters.payroll.manageCrm') }}
        </router-link>
        <button v-if="summary && summary.totals.totalHours > 0" type="button"
          class="flex items-center gap-1.5 rounded-md border border-border bg-surface px-3 py-2 text-xs font-semibold text-text transition-theme hover:bg-bg-secondary"
          @click="handlePrint">
          <PrinterIcon class="h-4 w-4" />
          {{ t('recruiters.payroll.print') }}
        </button>
      </div>
    </div>

    <div class="mt-4 flex flex-wrap items-end gap-3">
      <div>
        <label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-text-muted" for="rec-comm-week">
          {{ t('recruiters.payroll.weekFrom') }}
        </label>
        <input id="rec-comm-week" v-model="weekStart" type="date"
          class="rounded-md border border-border bg-surface px-3 py-2 text-sm text-text outline-none transition-colors focus:border-primary focus:ring-2 focus:ring-primary/15" />
      </div>

      <div>
        <span class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-text-muted">
          {{ t('recruiters.payroll.company') }}
        </span>
        <div class="w-48">
          <FilterSelect v-model="companyId" :options="companyOptions" :aria-label="t('recruiters.payroll.company')" default-value="" />
        </div>
      </div>

      <div>
        <span class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-text-muted">
          {{ t('recruiters.payroll.recruiter') }}
        </span>
        <div class="w-56">
          <FilterSelect v-model="recruiterId" :options="recruiterOptions" :aria-label="t('recruiters.payroll.recruiter')" default-value="" />
        </div>
      </div>

      <div class="inline-flex divide-x divide-border overflow-hidden rounded-md border border-border text-xs font-medium">
        <button type="button" class="px-3 py-2 transition-colors"
          :class="includeDrafts ? 'bg-[var(--color-nav-active)] font-semibold text-[var(--color-nav-active-text)]' : 'text-text-secondary hover:bg-bg-secondary hover:text-text'"
          @click="includeDrafts = true">
          {{ t('recruiters.payroll.includeDrafts') }}
        </button>
        <button type="button" class="px-3 py-2 transition-colors"
          :class="!includeDrafts ? 'bg-[var(--color-nav-active)] font-semibold text-[var(--color-nav-active-text)]' : 'text-text-secondary hover:bg-bg-secondary hover:text-text'"
          @click="includeDrafts = false">
          {{ t('recruiters.payroll.approvedOnly') }}
        </button>
      </div>
    </div>

    <!-- Summary KPI strip -->
    <div v-if="summary && summary.recruiters.length > 0" class="mt-5 overflow-hidden rounded-lg border border-border-subtle">
      <dl class="grid grid-cols-2 divide-x divide-border-subtle border-b border-border-subtle bg-bg-secondary/20 lg:grid-cols-4 [&>*:nth-child(n+3)]:border-t lg:[&>*:nth-child(n+3)]:border-t-0">
        <div class="px-4 py-3">
          <dt class="text-[11px] font-bold uppercase tracking-wider text-text-muted">{{ t('recruiters.payroll.kpiTotalPay') }}</dt>
          <dd class="text-lg font-bold tabular-nums text-text">{{ formatUSD(summary.totals.totalCommission) }}</dd>
        </div>
        <div class="px-4 py-3">
          <dt class="text-[11px] font-bold uppercase tracking-wider text-text-muted">{{ t('recruiters.payroll.kpiPending') }}</dt>
          <dd class="text-lg font-bold tabular-nums text-warning">{{ formatUSD(summary.totals.pendingCommission) }}</dd>
        </div>
        <div class="px-4 py-3">
          <dt class="text-[11px] font-bold uppercase tracking-wider text-text-muted">{{ t('recruiters.payroll.kpiPaid') }}</dt>
          <dd class="text-lg font-bold tabular-nums text-success">{{ formatUSD(summary.totals.paidCommission) }}</dd>
        </div>
        <div class="px-4 py-3">
          <dt class="text-[11px] font-bold uppercase tracking-wider text-text-muted">{{ t('recruiters.payroll.kpiHours') }}</dt>
          <dd class="text-lg font-bold tabular-nums text-text">
            {{ summary.totals.totalHours.toFixed(2) }} h
            <span class="block text-[11px] font-normal text-text-muted">
              {{ t('recruiters.payroll.kpiEmployees', { n: summary.totals.employeesWorked }) }}
            </span>
          </dd>
        </div>
      </dl>

      <p v-if="summary.hasDraftEntries" class="border-b border-border-subtle bg-warning/5 px-4 py-2 text-xs text-warning">
        {{ t('recruiters.payroll.draftNotice') }}
      </p>

      <!-- Recruiter rows -->
      <div class="scroll-thin overflow-x-auto overflow-y-hidden">
        <table class="w-full text-sm">
          <thead>
            <tr class="border-b border-border-subtle bg-bg-secondary/30 text-left text-[11px] font-bold uppercase tracking-wider text-text-muted">
              <th class="px-4 py-2.5">{{ t('recruiters.payroll.colRecruiter') }}</th>
              <th class="px-3 py-2.5">{{ t('recruiters.payroll.colRate') }}</th>
              <th class="px-3 py-2.5 text-right">{{ t('recruiters.payroll.colWorked') }}</th>
              <th class="px-3 py-2.5 text-right">{{ t('recruiters.payroll.colHours') }}</th>
              <th class="px-3 py-2.5 text-right">{{ t('recruiters.payroll.colCommission') }}</th>
              <th class="px-4 py-2.5 text-right">{{ t('recruiters.payroll.colPayout') }}</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-border-subtle">
            <template v-for="rec in summary.recruiters" :key="rec.recruiterId">
              <tr class="transition-colors hover:bg-bg-secondary/30">
                <td class="px-4 py-3">
                  <button type="button" class="flex items-center gap-2 text-left" @click="toggleExpand(rec.recruiterId)">
                    <svg class="h-4 w-4 shrink-0 text-text-muted transition-transform"
                      :class="{ 'rotate-90': expandedIds.has(rec.recruiterId) }"
                      fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                    </svg>
                    <span>
                      <span class="font-semibold text-text">{{ rec.recruiterName }}</span>
                      <span v-if="rec.phone" class="block text-xs text-text-muted">{{ rec.phone }}</span>
                    </span>
                  </button>
                </td>
                <td class="px-3 py-3 text-text-secondary">
                  <span v-if="rateLabel(rec)" class="font-medium tabular-nums">{{ rateLabel(rec) }}</span>
                  <span v-else class="text-xs text-warning">{{ t('recruiters.rate.notSet') }}</span>
                </td>
                <td class="px-3 py-3 text-right tabular-nums text-text-secondary">
                  {{ rec.employeesWorked }} / {{ rec.linkedRecruitsCount }}
                </td>
                <td class="px-3 py-3 text-right tabular-nums text-text">
                  {{ rec.totalHours.toFixed(2) }} h
                </td>
                <td class="px-3 py-3 text-right font-bold tabular-nums text-text">
                  {{ formatUSD(rec.totalCommission) }}
                </td>
                <td class="px-4 py-3 text-right">
                  <div v-if="rec.payout" class="inline-flex items-center gap-2">
                    <span class="rounded bg-success/10 px-2.5 py-0.5 text-xs font-semibold text-success">
                      {{ t('recruiters.payroll.statusPaid') }} · {{ formatDateShort(rec.payout.paidAt) }}
                    </span>
                    <button type="button" :disabled="undoPayoutMutation.isPending.value"
                      class="rounded-lg border border-border px-2 py-1 text-xs font-medium text-text-muted transition-colors hover:bg-bg-secondary hover:text-danger"
                      @click="handleUndo(rec)">
                      {{ t('recruiters.payroll.undoPaid') }}
                    </button>
                  </div>
                  <button v-else-if="rec.totalHours > 0" type="button"
                    :disabled="markPaidMutation.isPending.value"
                    class="rounded-md bg-primary px-3 py-1.5 text-xs font-semibold text-text-inverse transition-theme hover:bg-primary-hover disabled:cursor-not-allowed disabled:opacity-60"
                    @click="handleMarkPaid(rec)">
                    {{ t('recruiters.payroll.markPaid') }}
                  </button>
                  <span v-else class="text-xs text-text-muted">—</span>
                </td>
              </tr>

              <!-- Expandable per-employee detail breakdown -->
              <tr v-if="expandedIds.has(rec.recruiterId)" class="bg-bg-secondary/20">
                <td colspan="6" class="px-4 py-3">
                  <p v-if="rec.lines.length === 0" class="py-2 text-center text-xs text-text-muted">
                    {{ t('recruiters.payroll.noHoursRecruiter') }}
                  </p>
                  <div v-else class="overflow-hidden rounded-lg border border-border-subtle bg-surface">
                    <table class="w-full text-xs">
                      <thead>
                        <tr class="border-b border-border-subtle bg-bg-secondary/30 text-left text-[10px] font-bold uppercase tracking-wider text-text-muted">
                          <th class="px-3 py-2">{{ t('recruiters.payroll.detailEmployee') }}</th>
                          <th class="px-3 py-2">{{ t('recruiters.payroll.detailCompanyRole') }}</th>
                          <th class="px-3 py-2">{{ t('recruiters.payroll.detailStatus') }}</th>
                          <th class="px-3 py-2 text-right">{{ t('recruiters.payroll.detailHours') }}</th>
                          <th class="px-3 py-2 text-right">{{ t('recruiters.payroll.detailBase') }}</th>
                          <th class="px-3 py-2 text-right">{{ t('recruiters.payroll.detailRate') }}</th>
                          <th class="px-3 py-2 text-right">{{ t('recruiters.payroll.detailCommission') }}</th>
                        </tr>
                      </thead>
                      <tbody class="divide-y divide-border-subtle">
                        <tr v-for="line in rec.lines" :key="line.entryId">
                          <td class="px-3 py-2 font-medium text-text">{{ line.employeeName }}</td>
                          <td class="px-3 py-2 text-text-secondary">
                            {{ line.companyName }}
                            <span v-if="line.projectName" class="text-text-muted"> ({{ line.projectName }})</span>
                            <span v-if="line.role" class="text-text-muted"> · {{ line.role }}</span>
                          </td>
                          <td class="px-3 py-2">
                            <span class="rounded px-2 py-0.5 text-[10px] font-semibold"
                              :class="line.timesheetStatus === 'draft' ? 'bg-warning/10 text-warning' : 'bg-success/10 text-success'">
                              {{ t(`common.status.${line.timesheetStatus}` as MessageKey) }}
                            </span>
                          </td>
                          <td class="px-3 py-2 text-right tabular-nums text-text">
                            {{ line.totalHours.toFixed(2) }} h
                            <span v-if="line.overtimeHours > 0" class="block text-[10px] text-text-muted">
                              {{ line.regularHours.toFixed(1) }} + {{ line.overtimeHours.toFixed(1) }} OT
                            </span>
                          </td>
                          <td class="px-3 py-2 text-right tabular-nums text-text-secondary">
                            {{ line.commissionType === 'percentage' && line.baseAmount != null ? formatUSD(line.baseAmount) : '—' }}
                          </td>
                          <td class="px-3 py-2 text-right tabular-nums text-text-secondary">
                            {{ formatLineRate(line) }}
                          </td>
                          <td class="px-3 py-2 text-right font-semibold tabular-nums text-success">
                            {{ formatUSD(line.commission) }}
                          </td>
                        </tr>
                      </tbody>
                    </table>
                  </div>
                </td>
              </tr>
            </template>
          </tbody>
        </table>
      </div>
    </div>

    <p v-else-if="isLoading" class="mt-5 text-center text-xs text-text-muted">{{ t('crm.loading') }}</p>
    <p v-else class="mt-5 rounded-lg border border-dashed border-border px-4 py-6 text-center text-xs text-text-muted">
      {{ t('recruiters.payroll.noRecruiters') }}
    </p>
  </section>
</template>

<script setup lang="ts">
import { computed, ref, toRef, watch } from 'vue'
import { useRecruiterCommissions, useRecruiters } from '../../composables/staffing/useRecruiters'
import {
  defaultSundayWeekStart,
  formatRateShort,
  type RecruiterCommissionBasis,
  type RecruiterCommissionLine,
  type RecruiterWeeklySummaryRow,
} from '../../services/staffing/staffingRecruitersService'
import { printRecruiterCommissions } from '../../lib/staffingRecruiterCommissionsPrint'
import { useCurrency } from '../../composables/common/useCurrency'
import { useBusinessStore } from '../../store/business'
import FilterSelect from '../common/FilterSelect.vue'
import { useI18n, type MessageKey } from '../../i18n'
import { PrinterIcon } from '@solar-icons/vue/linear'
import { NavClientsIcon } from '../layout/navIcons'

const props = defineProps<{
  businessId: string | null
  companies: { id: string; name: string }[]
  initialWeekStart?: string | null
}>()

const { t } = useI18n()
const { formatUSD } = useCurrency()
const businessStore = useBusinessStore()

const weekStart = ref(props.initialWeekStart || defaultSundayWeekStart())
const companyId = ref('')
const recruiterId = ref('')
const includeDrafts = ref(true)
const expandedIds = ref<Set<string>>(new Set())

watch(() => props.initialWeekStart, (next) => {
  if (next) weekStart.value = next
})

const recruitersCtx = useRecruiters(toRef(props, 'businessId'))

const companyOptions = computed(() => [
  { value: '', label: t('recruiters.payroll.allCompanies') },
  ...props.companies.map(c => ({ value: c.id, label: c.name })),
])

const recruiterOptions = computed(() => [
  { value: '', label: t('recruiters.payroll.allRecruiters') },
  ...recruitersCtx.recruiters.value.map(r => ({ value: r.id, label: r.name })),
])

const { summary, isLoading, markPaidMutation, undoPayoutMutation } = useRecruiterCommissions(
  toRef(props, 'businessId'),
  weekStart,
  companyId,
  recruiterId,
  includeDrafts,
)

const toggleExpand = (id: string) => {
  const next = new Set(expandedIds.value)
  if (next.has(id)) next.delete(id)
  else next.add(id)
  expandedIds.value = next
}

const basisShort = (b: RecruiterCommissionBasis) => t(`recruiters.basis.${b}` as MessageKey)
const rateLabel = (r: RecruiterWeeklySummaryRow) => formatRateShort(r.commissionType, r.commissionValue, r.commissionBasis, basisShort)
const formatLineRate = (l: RecruiterCommissionLine) => formatRateShort(l.commissionType, l.commissionValue, l.commissionBasis, basisShort) || '—'

const formatDateShort = (iso: string) => {
  const [y, m, d] = iso.slice(0, 10).split('-')
  return y && m && d ? `${m}/${d}/${y}` : iso
}

const handleMarkPaid = (rec: RecruiterWeeklySummaryRow) => {
  markPaidMutation.mutate({
    recruiter_id: rec.recruiterId,
    week_start: weekStart.value,
    include_drafts: includeDrafts.value,
  })
}

const handleUndo = (rec: RecruiterWeeklySummaryRow) => {
  if (!rec.payout) return
  if (!window.confirm(t('recruiters.payroll.confirmUndo', { name: rec.recruiterName }))) return
  undoPayoutMutation.mutate(rec.payout.id)
}

const handlePrint = () => {
  if (!summary.value) return
  printRecruiterCommissions(summary.value, businessStore.business?.name || 'Delta Work Force')
}
</script>
