<template>
  <div class="space-y-4">
    <header class="flex flex-wrap items-end justify-between gap-3">
      <div>
        <h1 class="text-xl font-bold tracking-tight text-text sm:text-2xl">{{ t('recruiters.payroll.selfTitle') }}</h1>
        <p class="mt-0.5 text-sm text-text-muted">{{ t('recruiters.payroll.selfIntro') }}</p>
      </div>

      <div class="flex flex-wrap items-end gap-3">
        <div>
          <label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-text-muted" for="my-rec-week">
            {{ t('recruiters.payroll.weekFrom') }}
          </label>
          <input id="my-rec-week" v-model="weekStart" type="date"
            class="rounded-xl border border-border bg-surface px-3 py-2 text-sm text-text outline-none transition-colors focus:border-primary focus:ring-2 focus:ring-primary/15" />
        </div>

        <label class="flex items-center gap-2 pb-2 text-xs text-text-secondary cursor-pointer">
          <input v-model="includeDrafts" type="checkbox" class="h-3.5 w-3.5 rounded border-border" />
          {{ t('recruiters.payroll.includeDrafts') }}
        </label>
      </div>
    </header>

    <div class="overflow-hidden rounded-2xl border border-border bg-surface shadow-sm">
      <dl v-if="myRow" class="grid grid-cols-2 divide-x divide-border-subtle border-b border-border-subtle lg:grid-cols-4 [&>*:nth-child(n+3)]:border-t lg:[&>*:nth-child(n+3)]:border-t-0">
        <div class="px-4 py-3">
          <dt class="text-[11px] font-bold uppercase tracking-wider text-text-muted">{{ t('recruiters.payroll.colCommission') }}</dt>
          <dd class="text-lg font-bold tabular-nums text-success">{{ formatUSD(myRow.totalCommission) }}</dd>
        </div>
        <div class="px-4 py-3">
          <dt class="text-[11px] font-bold uppercase tracking-wider text-text-muted">{{ t('recruiters.payroll.kpiHours') }}</dt>
          <dd class="text-lg font-bold tabular-nums text-text">{{ myRow.totalHours.toFixed(2) }} h</dd>
        </div>
        <div class="px-4 py-3">
          <dt class="text-[11px] font-bold uppercase tracking-wider text-text-muted">{{ t('recruiters.payroll.colWorked') }}</dt>
          <dd class="text-lg font-bold tabular-nums text-text">{{ myRow.employeesWorked }}</dd>
        </div>
        <div class="px-4 py-3">
          <dt class="text-[11px] font-bold uppercase tracking-wider text-text-muted">{{ t('recruiters.payroll.colPayout') }}</dt>
          <dd class="mt-0.5">
            <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-semibold"
              :class="myRow.payout ? 'bg-success/10 text-success' : 'bg-warning/10 text-warning'">
              {{ myRow.payout ? t('recruiters.payroll.statusPaid') : t('recruiters.payroll.statusPending') }}
            </span>
          </dd>
        </div>
      </dl>

      <p v-if="summary?.hasDraftEntries" class="border-b border-border-subtle bg-warning/5 px-4 py-2 text-xs text-warning">
        {{ t('recruiters.payroll.draftNotice') }}
      </p>

      <div v-if="isLoading" class="px-4 py-10 text-center text-sm text-text-muted">
        {{ t('crm.loading') }}
      </div>

      <div v-else-if="!myRow || myRow.lines.length === 0" class="px-4 py-12 text-center text-sm text-text-muted">
        {{ t('recruiters.payroll.noHoursRecruiter') }}
      </div>

      <div v-else class="scroll-thin overflow-x-auto overflow-y-hidden">
        <table class="w-full text-sm">
          <thead>
            <tr class="border-b border-border-subtle bg-bg-secondary/30 text-left text-[11px] font-bold uppercase tracking-wider text-text-muted">
              <th class="px-4 py-2.5">{{ t('recruiters.payroll.detailEmployee') }}</th>
              <th class="px-3 py-2.5">{{ t('recruiters.payroll.detailCompanyRole') }}</th>
              <th class="px-3 py-2.5">{{ t('recruiters.payroll.detailStatus') }}</th>
              <th class="px-3 py-2.5 text-right">{{ t('recruiters.payroll.detailHours') }}</th>
              <th class="px-3 py-2.5 text-right">{{ t('recruiters.payroll.detailCommission') }}</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-border-subtle">
            <tr v-for="line in myRow.lines" :key="line.entryId">
              <td class="px-4 py-2.5 font-medium text-text">{{ line.employeeName }}</td>
              <td class="px-3 py-2.5 text-text-secondary">
                {{ line.companyName }}
                <span v-if="line.role" class="text-xs text-text-muted"> · {{ line.role }}</span>
              </td>
              <td class="px-3 py-2.5">
                <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold"
                  :class="line.timesheetStatus === 'draft' ? 'bg-warning/10 text-warning' : 'bg-success/10 text-success'">
                  {{ t(`common.status.${line.timesheetStatus}` as MessageKey) }}
                </span>
              </td>
              <td class="px-3 py-2.5 text-right tabular-nums text-text">
                {{ line.totalHours.toFixed(2) }} h
                <span v-if="line.overtimeHours > 0" class="block text-[11px] text-text-muted">
                  {{ line.regularHours.toFixed(1) }} + {{ line.overtimeHours.toFixed(1) }} OT
                </span>
              </td>
              <td class="px-3 py-2.5 text-right font-semibold tabular-nums text-success">
                {{ formatUSD(line.commission) }}
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, ref, toRef } from 'vue'
import { useMyRecruiterCommissions } from '../../composables/staffing/useRecruiters'
import { defaultSundayWeekStart } from '../../services/staffing/staffingRecruitersService'
import { useCurrency } from '../../composables/common/useCurrency'
import { useI18n, type MessageKey } from '../../i18n'

const props = defineProps<{ businessId: string | null }>()

const { t } = useI18n()
const { formatUSD } = useCurrency()

const weekStart = ref(defaultSundayWeekStart())
const includeDrafts = ref(true)

const { summary, isLoading } = useMyRecruiterCommissions(toRef(props, 'businessId'), weekStart, includeDrafts)
const myRow = computed(() => summary.value?.recruiters[0] ?? null)
</script>
