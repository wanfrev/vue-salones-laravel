<template>
  <div class="space-y-4">
    <div class="overflow-hidden rounded-2xl border border-border bg-surface shadow-sm">
      <div class="flex flex-wrap items-center justify-between gap-2 border-b border-border-subtle px-4 py-3">
        <p class="text-sm font-semibold text-text">{{ t('finance.staffing.paidInvoicesTitle') }}</p>
        <div class="flex items-center gap-2 text-xs text-text-muted">
          <span>{{ t('finance.staffing.total') }}:</span>
          <span class="text-sm font-bold tabular-nums text-success">{{ formatUSD(ctx.invoiceTotal.value) }}</span>
        </div>
      </div>

      <div v-if="ctx.isLoading.value" class="divide-y divide-border-subtle" aria-busy="true">
        <div v-for="n in 3" :key="n" class="flex items-center justify-between gap-4 px-4 py-3">
          <div class="space-y-1.5">
            <span class="block h-3 w-40 animate-pulse rounded bg-bg-secondary" />
            <span class="block h-2.5 w-28 animate-pulse rounded bg-bg-secondary" />
          </div>
          <span class="h-3.5 w-20 animate-pulse rounded bg-bg-secondary" />
        </div>
      </div>

      <p v-else-if="ctx.paidInvoices.value.length === 0" class="px-4 py-8 text-center text-xs text-text-muted">
        {{ t('finance.staffing.paidInvoicesEmpty') }}
      </p>

      <div v-else class="divide-y divide-border-subtle">
        <div
          v-for="row in ctx.paidInvoices.value"
          :key="row.id"
          class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 text-sm"
        >
          <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
              <span class="font-semibold text-text">{{ row.companyName }}</span>
              <span class="text-xs text-text-muted">#{{ row.invoiceNumber }}</span>
              <span
                class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[11px] font-semibold"
                :class="row.status === 'paid' ? 'bg-success/10 text-success' : 'bg-warning/10 text-warning'"
              >
                {{ row.status === 'paid' ? t('finance.staffing.invoiceStatus.paid') : t('finance.staffing.invoiceStatus.partial') }}
              </span>
            </div>
            <p class="mt-0.5 text-xs text-text-muted">{{ formatDateUS(row.issueDate) }}</p>
          </div>
          <div class="text-right">
            <p class="font-semibold tabular-nums text-success">{{ formatUSD(row.collectedAmount) }}</p>
            <p v-if="row.status === 'partial'" class="text-[11px] tabular-nums text-text-muted">
              {{ t('finance.staffing.ofTotal', { total: formatUSD(row.total) }) }}
            </p>
          </div>
        </div>
      </div>
    </div>

    <StaffingManualIncomeSection :ctx="ctx" />
  </div>
</template>

<script setup lang="ts">
import { useCurrency } from '../../composables/common/useCurrency'
import { formatDateUS } from '../../lib/formatters'
import { useI18n } from '../../i18n'
import type { useStaffingFinance } from '../../composables/staffing/useStaffingFinance'
import StaffingManualIncomeSection from './StaffingManualIncomeSection.vue'

defineProps<{ ctx: ReturnType<typeof useStaffingFinance> }>()

const { formatUSD } = useCurrency()
const { t } = useI18n()
</script>
