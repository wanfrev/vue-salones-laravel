<template>
  <div class="overflow-hidden rounded-2xl border border-border bg-surface shadow-sm">
    <!-- Celdas separadas por líneas finas: una tarjeta, no una por indicador -->
    <div class="-mb-px -mr-px grid grid-cols-1 sm:grid-cols-2 lg:grid-flow-col lg:auto-cols-fr lg:grid-cols-none">

      <!-- Ingresos -->
      <button type="button" :class="[cellClass, activeCard === 'income' ? 'bg-success/5 shadow-[inset_0_-2px_0] shadow-success' : '']" @click="$emit('click-income')">
        <div class="min-w-0">
          <p class="flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wider text-success">
            <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-success"></span>
            {{ t('finance.kpi.income') }}
          </p>
          <p class="mt-1.5 text-xl font-extrabold leading-none tabular-nums text-text sm:text-2xl 2xl:text-3xl">{{ formatUSD(incomeTotal) }}</p>
          <div v-if="!isStaffing" class="mt-2 flex flex-wrap items-center gap-x-2 gap-y-0.5">
            <span v-if="isLoading" class="h-3.5 w-24 rounded bg-bg-secondary animate-pulse" />
            <span v-else class="text-sm font-semibold tabular-nums text-text-secondary">{{ formatVESEs(vesIncomeTotal) }}</span>
          </div>
          <!-- span, no button: ya estamos dentro del <button> de la tarjeta "Ingresos" -- anidar
          otro <button> es HTML invalido y el navegador lo saca del DOM, rompiendo el click. -->
          <span v-if="!isStaffing && !hideTips" role="button" tabindex="0" class="mt-1 inline-block text-xs font-semibold text-primary underline decoration-dotted underline-offset-2 hover:text-primary-hover cursor-pointer"
            @click.stop="$emit('click-tips')" @keydown.enter.stop="$emit('click-tips')">
            {{ tipsTotal && tipsTotal > 0 ? t('finance.kpi.tips', { amount: formatUSD(tipsTotal) }) : t('finance.kpi.viewTips') }}
          </span>
        </div>
        <svg :class="[chevron, 'group-hover:text-success', activeCard === 'income' && 'rotate-180 text-success']" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" /></svg>
      </button>

      <!-- Gastos -->
      <button type="button" :class="[cellClass, activeCard === 'expense' ? 'bg-warning/5 shadow-[inset_0_-2px_0] shadow-warning' : '']" @click="$emit('click-expense')">
        <div class="min-w-0">
          <p class="flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wider text-warning">
            <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-warning"></span>
            {{ t('finance.kpi.expenses') }}
          </p>
          <p v-if="isLoading" class="mt-1.5 h-6 w-28 rounded bg-bg-secondary animate-pulse sm:h-7" />
          <p v-else class="mt-1.5 text-xl font-extrabold leading-none tabular-nums text-text sm:text-2xl 2xl:text-3xl">{{ formatUSD(expenseTotal) }}</p>
        </div>
        <svg :class="[chevron, 'group-hover:text-warning', activeCard === 'expense' && 'rotate-180 text-warning']" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" /></svg>
      </button>

      <!-- Ganancia bruta — Tienda y Staffing (para staffing, es la única "ganancia": el margen de la nómina) -->
      <button v-if="isTienda || isStaffing" type="button" :class="[cellClass, activeCard === 'profit' ? 'bg-indigo-500/5 shadow-[inset_0_-2px_0] shadow-indigo-500' : '']" @click="$emit('click-profit')">
        <div class="min-w-0">
          <p class="flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wider text-indigo-500">
            <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-indigo-500"></span>
            {{ t('finance.kpi.profit') }}
          </p>
          <p v-if="isLoading" class="mt-1.5 h-6 w-28 rounded bg-bg-secondary animate-pulse sm:h-7" />
          <p v-else class="mt-1.5 text-xl font-extrabold leading-none tabular-nums text-text sm:text-2xl 2xl:text-3xl">{{ formatUSD(profitTotal ?? 0) }}</p>
        </div>
        <svg :class="[chevron, 'group-hover:text-indigo-500', activeCard === 'profit' && 'rotate-180 text-indigo-500']" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" /></svg>
      </button>

      <!-- "Ganancia Neta" no existe para Staffing — la ganancia bruta de la nómina ya es la cifra que importa. -->
      <button v-if="!isStaffing" type="button" :class="[cellClass, activeCard === 'net' ? 'bg-info/5 shadow-[inset_0_-2px_0] shadow-info' : '']" @click="$emit('click-net')">
        <div class="min-w-0">
          <p class="flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wider text-info">
            <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-info"></span>
            {{ t('finance.kpi.net') }}
          </p>
          <p v-if="isLoading" class="mt-1.5 h-6 w-28 rounded bg-bg-secondary animate-pulse sm:h-7" />
          <p v-else class="mt-1.5 text-xl font-extrabold leading-none tabular-nums text-text sm:text-2xl 2xl:text-3xl">{{ formatUSD(netTotal) }}</p>
        </div>
        <svg :class="[chevron, 'group-hover:text-info', activeCard === 'net' && 'rotate-180 text-info']" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" /></svg>
      </button>

      <!-- Margen — sin clic, mismo peso visual -->
      <div class="flex items-start gap-2.5 border-b border-r border-border-subtle p-4 sm:p-5">
        <div class="min-w-0">
          <p class="flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wider text-primary">
            <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-primary"></span>
            {{ t('finance.kpi.margin') }}
          </p>
          <p class="mt-1.5 text-xl font-extrabold leading-none tabular-nums text-text sm:text-2xl 2xl:text-3xl">{{ formatPercentage(margin) }}</p>
        </div>
      </div>

      <slot name="exchange-rate" />
    </div>
  </div>
</template>

<script setup lang="ts">
import { useI18n } from '../../i18n'
import { useCurrency } from '../../composables/common/useCurrency'

defineProps<{
  incomeTotal: number
  vesIncomeTotal: number
  tipsTotal?: number
  expenseTotal: number
  netTotal: number
  profitTotal?: number
  margin: number
  isTienda?: boolean
  isStaffing?: boolean
  hideTips?: boolean
  activeCard?: 'income' | 'expense' | 'net' | 'profit' | null
  isLoading?: boolean
}>()

defineEmits<{
  'click-income': []
  'click-expense': []
  'click-net': []
  'click-profit': []
  'click-tips': []
}>()

const { formatUSD, formatVESEs } = useCurrency()
const { t } = useI18n()

const formatPercentage = (value: number) => `${value.toFixed(1)}%`

// Cada indicador clicable es una celda con líneas finas; el activo lleva fondo suave y una línea de color abajo.
const cellClass = 'group flex items-start justify-between gap-2.5 border-b border-r border-border-subtle p-4 text-left transition-colors hover:bg-bg-secondary/50 sm:p-5'
const chevron = 'mt-1 h-4 w-4 shrink-0 text-text-muted/50 transition-transform duration-300'
</script>
