<template>
  <div class="space-y-2 rounded-lg border border-border-subtle bg-bg-secondary/40 p-2.5 text-xs">
    <div class="flex items-center justify-between gap-2">
      <span class="font-medium text-text-secondary">Descuento</span>
      <div class="flex items-center gap-1.5">
        <div class="inline-flex rounded-md border border-border bg-surface p-0.5">
          <button
            type="button"
            class="rounded-[5px] px-2 py-0.5 text-[11px] font-semibold transition-colors"
            :class="discountType === 'percent' ? 'bg-[var(--color-nav-active)] text-[var(--color-nav-active-text)]' : 'text-text-muted hover:text-text'"
            @click="emit('update:discount-type', 'percent')"
          >%</button>
          <button
            type="button"
            class="rounded-[5px] px-2 py-0.5 text-[11px] font-semibold transition-colors"
            :class="discountType === 'fixed' ? 'bg-[var(--color-nav-active)] text-[var(--color-nav-active-text)]' : 'text-text-muted hover:text-text'"
            @click="emit('update:discount-type', 'fixed')"
          >$</button>
        </div>
        <input
          :value="discountValue || ''"
          type="number"
          min="0"
          :max="discountType === 'percent' ? 100 : undefined"
          step="0.01"
          placeholder="0"
          aria-label="Descuento de tienda"
          class="w-20 rounded-md border border-border bg-surface px-2 py-1 text-right text-xs font-medium tabular-nums text-text outline-none focus:border-primary"
          @input="onInput(($event.target as HTMLInputElement).value)"
        />
      </div>
    </div>

    <div v-if="checkout.discountAmount > 0" class="flex items-center justify-between text-warning">
      <span>Descuento aplicado</span>
      <span class="font-semibold tabular-nums">−{{ formatUSD(checkout.discountAmount) }}</span>
    </div>

    <div v-if="checkout.taxRate > 0" class="flex items-center justify-between text-text-secondary">
      <span>
        IVA ({{ checkout.taxRate }}%)
        <span v-if="checkout.hasExemptItems" class="text-[10px] text-text-muted">(productos gravados)</span>
      </span>
      <span class="font-semibold tabular-nums text-text">+{{ formatUSD(checkout.taxAmount) }}</span>
    </div>
  </div>
</template>

<script setup lang="ts">
import { useCurrency } from '../../composables/common/useCurrency'
import type { RetailCheckoutResult, RetailDiscountType } from '../../business/retailCheckout'

defineProps<{
  discountType: RetailDiscountType
  discountValue: number
  checkout: RetailCheckoutResult
}>()

const emit = defineEmits<{
  'update:discount-type': [value: RetailDiscountType]
  'update:discount-value': [value: number]
}>()

const { formatUSD } = useCurrency()

const onInput = (raw: string) => {
  const n = Number(raw)
  emit('update:discount-value', Number.isFinite(n) && n > 0 ? n : 0)
}
</script>
