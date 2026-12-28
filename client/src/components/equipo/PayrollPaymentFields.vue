<template>
  <div v-if="form.paymentMethod === 'mixed'" class="space-y-3">
    <div class="flex items-end justify-between gap-3">
      <div class="flex-1">
        <label class="mb-1.5 block text-sm font-medium text-text-secondary">Método</label>
        <select
          v-model="form.paymentMethod"
          class="w-full rounded-xl border border-border bg-surface-elevated px-3.5 py-2.5 text-base sm:text-sm text-text outline-none transition-theme focus:border-primary focus:ring-2 focus:ring-primary/20"
        >
          <option v-for="m in PAYROLL_PAYMENT_METHODS" :key="m.value" :value="m.value">{{ m.label }}</option>
        </select>
      </div>
      <button
        type="button"
        @click="addSplit"
        class="shrink-0 rounded-xl border border-primary/30 bg-primary/5 px-3 py-2.5 text-xs font-semibold text-primary transition-theme hover:bg-primary/10"
      >
        + Agregar parte
      </button>
    </div>

    <div class="space-y-2 rounded-xl border border-border bg-bg-secondary/40 p-3">
      <div class="flex items-center justify-between">
        <span class="text-xs font-semibold text-text">Desglose del pago mixto</span>
        <span v-if="rateLabel" class="text-[11px] text-text-muted">{{ rateLabel }}</span>
      </div>

      <div
        v-for="(split, idx) in form.mixedSplits"
        :key="idx"
        class="grid grid-cols-12 items-center gap-2"
      >
        <div class="col-span-5">
          <select
            v-model="split.method"
            :aria-label="`Método parte ${idx + 1}`"
            class="w-full rounded-xl border border-border bg-surface-elevated px-2.5 py-2 text-xs text-text outline-none transition-theme focus:border-primary"
          >
            <option v-for="m in PAYROLL_SINGLE_METHODS" :key="m.value" :value="m.value">{{ m.label }}</option>
          </select>
        </div>
        <div class="col-span-3">
          <select
            v-model="split.currency"
            :aria-label="`Moneda parte ${idx + 1}`"
            class="w-full rounded-xl border border-border bg-surface-elevated px-2 py-2 text-xs text-text outline-none transition-theme focus:border-primary"
          >
            <option value="USD">USD $</option>
            <option value="VES">Bs</option>
          </select>
        </div>
        <div :class="form.mixedSplits.length > 2 ? 'col-span-3' : 'col-span-4'">
          <input
            v-model.number="split.amount"
            :aria-label="`Monto parte ${idx + 1}`"
            type="number"
            min="0.01"
            step="0.01"
            placeholder="0.00"
            class="w-full rounded-xl border border-border bg-surface-elevated px-2.5 py-2 text-xs tabular-nums text-text outline-none transition-theme focus:border-primary"
          />
        </div>
        <div v-if="form.mixedSplits.length > 2" class="col-span-1 flex justify-end">
          <button
            type="button"
            @click="removeSplit(idx)"
            title="Quitar parte"
            aria-label="Quitar parte"
            class="rounded-lg p-1 text-text-muted transition-colors hover:bg-danger/10 hover:text-danger"
          >
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
          </button>
        </div>
      </div>

      <div class="mt-2 space-y-1 border-t border-border-subtle pt-2 text-xs">
        <div class="flex items-center justify-between">
          <span class="text-text-muted">Total a pagar (USD equiv.)</span>
          <span class="font-semibold tabular-nums text-text">{{ formatUSD(breakdown.totalUsd) }}</span>
        </div>
        <div v-if="breakdown.usdPart > 0 && breakdown.vesPart > 0" class="flex items-center justify-between text-[11px] text-text-muted">
          <span>En divisas / bolívares</span>
          <span class="tabular-nums">{{ formatUSD(breakdown.usdPart) }} + {{ formatVESEs(breakdown.vesPart) }}</span>
        </div>
        <div v-else-if="breakdown.vesPart > 0" class="flex items-center justify-between text-[11px] text-text-muted">
          <span>Total en bolívares</span>
          <span class="tabular-nums">{{ formatVESEs(breakdown.vesPart) }}</span>
        </div>
        <div v-if="pendingBalance && pendingBalance > 0" class="flex items-center justify-between border-t border-border-subtle pt-1">
          <span class="text-text-muted">Restante vs pendiente</span>
          <div class="flex items-center gap-2">
            <span class="font-semibold tabular-nums" :class="remainingUsd > 0.01 ? 'text-primary' : 'text-success'">
              {{ formatUSD(Math.max(0, remainingUsd)) }}
            </span>
            <button
              v-if="remainingUsd > 0.01"
              type="button"
              @click="fillRemaining"
              class="rounded-md border border-primary/30 bg-primary/5 px-2 py-0.5 text-[11px] font-medium text-primary transition-theme hover:bg-primary/10"
            >
              Completar
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div v-else class="grid grid-cols-2 gap-3 sm:grid-cols-3">
    <div class="col-span-2 sm:col-span-1">
      <label class="mb-1.5 block text-sm font-medium text-text-secondary">Monto</label>
      <input
        v-model.number="form.amount"
        type="number"
        min="0.01"
        step="0.01"
        placeholder="0.00"
        required
        class="w-full rounded-xl border border-border bg-surface-elevated px-3.5 py-2.5 text-base sm:text-sm tabular-nums text-text outline-none transition-theme focus:border-primary focus:ring-2 focus:ring-primary/20"
      />
      <p v-if="convertedAmount" class="mt-1 text-xs text-text-muted tabular-nums">
        {{ form.currency === 'USD' ? '≈' : '=' }} {{ convertedAmount }}
        <span v-if="rateLabel" class="text-text-muted/60">({{ rateLabel }})</span>
      </p>
    </div>
    <div>
      <label class="mb-1.5 block text-sm font-medium text-text-secondary">Moneda</label>
      <select
        v-model="form.currency"
        class="w-full rounded-xl border border-border bg-surface-elevated px-3.5 py-2.5 text-base sm:text-sm text-text outline-none transition-theme focus:border-primary focus:ring-2 focus:ring-primary/20"
      >
        <option value="USD">USD $</option>
        <option value="VES">Bs</option>
      </select>
    </div>
    <div>
      <label class="mb-1.5 block text-sm font-medium text-text-secondary">Método</label>
      <select
        v-model="form.paymentMethod"
        class="w-full rounded-xl border border-border bg-surface-elevated px-3.5 py-2.5 text-base sm:text-sm text-text outline-none transition-theme focus:border-primary focus:ring-2 focus:ring-primary/20"
      >
        <option v-for="m in PAYROLL_PAYMENT_METHODS" :key="m.value" :value="m.value">{{ m.label }}</option>
      </select>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, watch } from 'vue'
import { useCurrency } from '../../composables/common/useCurrency'
import {
  PAYROLL_PAYMENT_METHODS,
  PAYROLL_SINGLE_METHODS,
  buildPayrollMixedBreakdown,
  defaultPayrollMixedSplits,
  type PayrollPaymentSplitInput,
} from '../../business/payrollMixedPayment'

const props = defineProps<{
  form: {
    amount: number
    currency: 'USD' | 'VES'
    paymentMethod: string
    mixedSplits: PayrollPaymentSplitInput[]
  }
  effectiveRate: number
  rateLabel?: string
  pendingBalance?: number
}>()

const { formatUSD, formatSecondary, formatVESEs } = useCurrency()

watch(() => props.form.paymentMethod, (method) => {
  if (method === 'mixed' && (!Array.isArray(props.form.mixedSplits) || props.form.mixedSplits.length < 2)) {
    props.form.mixedSplits = defaultPayrollMixedSplits()
  }
})

const breakdown = computed(() => buildPayrollMixedBreakdown(props.form.mixedSplits ?? [], props.effectiveRate))

const remainingUsd = computed(() => {
  const pending = props.pendingBalance ?? 0
  return Math.round((pending - breakdown.value.totalUsd) * 100) / 100
})

const convertedAmount = computed(() => {
  const amount = props.form.amount
  if (!amount || amount <= 0 || !props.effectiveRate) return ''
  if (props.form.currency === 'USD') {
    return formatSecondary(amount, props.effectiveRate)
  }
  return formatUSD(amount / props.effectiveRate)
})

const addSplit = () => {
  props.form.mixedSplits.push({ method: 'binance', currency: 'USD', amount: 0 })
}

const removeSplit = (idx: number) => {
  if (props.form.mixedSplits.length > 2) {
    props.form.mixedSplits.splice(idx, 1)
  }
}

const fillRemaining = () => {
  if (remainingUsd.value <= 0) return
  const splits = props.form.mixedSplits
  if (!splits.length) return
  const target = splits.find(s => !s.amount || s.amount <= 0) ?? splits[splits.length - 1]
  const addVal = target.currency === 'VES'
    ? Math.round(remainingUsd.value * props.effectiveRate * 100) / 100
    : remainingUsd.value
  target.amount = Math.round(((Number(target.amount) || 0) + addVal) * 100) / 100
}
</script>
