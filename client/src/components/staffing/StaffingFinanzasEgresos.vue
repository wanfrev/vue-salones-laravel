<template>
  <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
    <div class="overflow-hidden rounded-2xl border border-border bg-surface shadow-sm">
      <div class="flex flex-wrap items-center justify-between gap-2 border-b border-border-subtle px-4 py-3">
        <div class="min-w-0">
          <p class="text-sm font-semibold text-text">{{ t('finance.staffing.payrollTitle') }}</p>
          <p class="text-xs text-text-muted">
            {{ t('finance.staffing.total') }}:
            <span class="font-semibold tabular-nums text-danger">{{ formatUSD(ctx.employerCost.value) }}</span>
          </p>
        </div>
        <router-link
          to="/admin/nomina"
          class="shrink-0 rounded-lg border border-border px-2.5 py-1.5 text-xs font-semibold text-text-secondary transition-theme hover:bg-bg-secondary hover:text-text"
        >
          {{ t('finance.staffing.goToPayroll') }}
        </router-link>
      </div>

      <div v-if="ctx.isLoading.value" class="divide-y divide-border-subtle" aria-busy="true">
        <div v-for="n in 3" :key="n" class="flex items-center justify-between gap-4 px-4 py-3">
          <div class="space-y-1.5">
            <span class="block h-3 w-36 animate-pulse rounded bg-bg-secondary" />
            <span class="block h-2.5 w-24 animate-pulse rounded bg-bg-secondary" />
          </div>
          <span class="h-3.5 w-20 animate-pulse rounded bg-bg-secondary" />
        </div>
      </div>

      <p v-else-if="ctx.payrollWeeks.value.length === 0" class="px-4 py-8 text-center text-xs text-text-muted">
        {{ t('finance.staffing.payrollEmpty') }}
      </p>

      <div v-else class="divide-y divide-border-subtle">
        <div
          v-for="row in ctx.payrollWeeks.value"
          :key="row.timesheetId"
          class="flex items-center justify-between gap-3 px-4 py-3 text-sm"
        >
          <div class="min-w-0">
            <p class="truncate font-medium text-text">{{ row.companyName }}</p>
            <p class="text-xs text-text-muted">
              {{ t('finance.staffing.payrollWeek', { date: formatDateUS(row.weekStart) }) }}
              · {{ t('finance.staffing.payrollWorkers', { n: row.workerCount }) }}
            </p>
          </div>
          <span class="shrink-0 font-semibold tabular-nums text-danger">{{ formatUSD(row.employerCost) }}</span>
        </div>
      </div>
    </div>

    <div class="overflow-hidden rounded-2xl border border-border bg-surface shadow-sm">
      <div class="flex flex-wrap items-center justify-between gap-2 border-b border-border-subtle px-4 py-3">
        <p class="text-sm font-semibold text-text">{{ t('finance.staffing.weeklyExpensesTitle') }}</p>
        <div class="flex items-center gap-2 text-xs text-text-muted">
          <span>{{ t('finance.staffing.total') }}:</span>
          <span class="text-sm font-bold tabular-nums text-danger">{{ formatUSD(ctx.otherExpenses.value) }}</span>
        </div>
      </div>

      <div v-if="ctx.isLoading.value" class="divide-y divide-border-subtle" aria-busy="true">
        <div v-for="n in 3" :key="n" class="flex items-center justify-between gap-4 px-4 py-3">
          <div class="space-y-1.5">
            <span class="block h-3 w-36 animate-pulse rounded bg-bg-secondary" />
            <span class="block h-2.5 w-24 animate-pulse rounded bg-bg-secondary" />
          </div>
          <span class="h-3.5 w-20 animate-pulse rounded bg-bg-secondary" />
        </div>
      </div>

      <p v-else-if="ctx.weeklyExpenses.value.length === 0" class="px-4 py-8 text-center text-xs text-text-muted">
        {{ t('finance.staffing.weeklyExpensesEmpty') }}
      </p>

      <div v-else class="divide-y divide-border-subtle">
        <div
          v-for="row in ctx.weeklyExpenses.value"
          :key="row.id"
          class="flex items-center justify-between gap-3 px-4 py-3 text-sm"
        >
          <div class="min-w-0">
            <p class="truncate font-medium text-text">{{ row.companyName }}</p>
            <p class="text-xs text-text-muted">
              {{ t('finance.staffing.payrollWeek', { date: formatDateUS(row.weekStart) }) }}
              <span v-if="row.notes"> · {{ row.notes }}</span>
            </p>
          </div>
          <span class="shrink-0 font-semibold tabular-nums text-danger">{{ formatUSD(row.amount) }}</span>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { useCurrency } from '../../composables/common/useCurrency'
import { formatDateUS } from '../../lib/formatters'
import { useI18n } from '../../i18n'
import type { useStaffingFinance } from '../../composables/staffing/useStaffingFinance'

defineProps<{ ctx: ReturnType<typeof useStaffingFinance> }>()

const { formatUSD } = useCurrency()
const { t } = useI18n()
</script>
