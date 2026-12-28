<script setup lang="ts">
import { reactive, ref } from 'vue'
import { useCurrency } from '../../composables/common/useCurrency'
import ModalBase from '../common/ModalBase.vue'

const { formatUSD, isSingleCurrency } = useCurrency()

const props = defineProps<{
  show: boolean
  summaryCtx: any
}>()

const emit = defineEmits<{ close: [] }>()

const formRef = ref<HTMLFormElement | null>(null)
const ctx = reactive(props.summaryCtx)
</script>

<template>
  <ModalBase
    :is-open="show"
    title="Editar cobro"
    :subtitle="ctx.editingTransaction ? `${ctx.editingTransaction.client} · ${ctx.editingTransaction.service} · ${ctx.editingTransaction.date}` : undefined"
    size="lg"
    :is-loading="ctx.editTransactionMutation.isPending"
    confirm-text="Guardar cambios"
    @close="emit('close')"
    @confirm="formRef?.requestSubmit()"
  >
    <form ref="formRef" class="space-y-4" @submit.prevent="ctx.saveEdit">
      <div>
        <label class="mb-1.5 block text-sm font-medium text-text-secondary">Método de pago</label>
        <select
          :value="ctx.editingMethod"
          @change="ctx.setEditingMethod(($event.target as HTMLSelectElement).value as any)"
          class="w-full rounded-xl border border-border bg-surface-elevated px-3.5 py-2.5 text-base sm:text-sm text-text outline-none transition-theme focus:border-primary focus:ring-2 focus:ring-primary/20"
        >
          <option v-for="opt in ctx.paymentMethodOptions" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
        </select>
      </div>
      <div v-if="!ctx.isEditingMixed && ctx.isBankMethod(ctx.editingMethod) && ctx.banks.length > 0">
        <label class="mb-1.5 block text-sm font-medium text-text-secondary">Banco</label>
        <select
          :value="ctx.editingBankId"
          @change="ctx.setEditingBankId(($event.target as HTMLSelectElement).value || null)"
          class="w-full rounded-xl border border-border bg-surface-elevated px-3.5 py-2.5 text-base sm:text-sm text-text outline-none transition-theme focus:border-primary focus:ring-2 focus:ring-primary/20"
        >
          <option :value="null">Sin especificar</option>
          <option v-for="bank in ctx.banks" :key="bank.id" :value="bank.id">{{ bank.name }}</option>
        </select>
      </div>
      <div>
        <label class="mb-1.5 block text-sm font-medium text-text-secondary">Moneda</label>
        <select
          :value="ctx.editingCurrency"
          @change="ctx.setEditingCurrency(($event.target as HTMLSelectElement).value as 'USD' | 'VES')"
          class="w-full rounded-xl border border-border bg-surface-elevated px-3.5 py-2.5 text-base sm:text-sm text-text outline-none transition-theme focus:border-primary focus:ring-2 focus:ring-primary/20"
        >
          <option value="USD">USD $</option>
          <option v-if="!isSingleCurrency" value="VES">Bs</option>
        </select>
      </div>
      <div v-if="ctx.isEditingMixed" class="space-y-3 rounded-xl border border-border bg-bg/60 p-3.5">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <label class="text-sm font-medium text-text">Desglose de pagos</label>
          <button
            type="button"
            @click="ctx.addBreakdownItem()"
            class="rounded-xl border border-primary/30 bg-primary/5 px-3 py-1.5 text-xs font-semibold text-primary transition-theme hover:bg-primary/10"
          >
            + Agregar método
          </button>
        </div>
        <div v-for="(breakItem, bidx) in ctx.editingBreakdown" :key="bidx" class="space-y-2 rounded-xl border border-border-subtle bg-surface p-2.5">
          <div class="flex items-center gap-2">
            <select
              :value="breakItem.method"
              @change="ctx.updateBreakdownItem(bidx, 'method', ($event.target as HTMLSelectElement).value as any)"
              class="rounded-xl border border-border bg-surface-elevated px-2.5 py-2 text-base sm:text-sm text-text outline-none transition-theme focus:border-primary focus:ring-2 focus:ring-primary/20 flex-1 min-w-0"
            >
              <option v-for="opt in ctx.paymentMethodOptions.filter((o: any) => o.value !== 'mixed')" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
            </select>
            <input
              type="number"
              :value="breakItem.amount"
              @input="ctx.updateBreakdownItem(bidx, 'amount', Number(($event.target as HTMLInputElement).value))"
              class="w-28 rounded-xl border border-border bg-surface-elevated px-2.5 py-2 text-right text-base sm:text-sm tabular-nums text-text outline-none transition-theme focus:border-primary focus:ring-2 focus:ring-primary/20"
              min="0"
              step="0.01"
              placeholder="0.00"
            />
            <span class="text-xs font-medium text-text-muted w-8 text-center">{{ ctx.editingCurrency }}</span>
            <button
              v-if="ctx.editingBreakdown.length > 1"
              type="button"
              aria-label="Quitar método"
              @click="ctx.removeBreakdownItem(bidx)"
              class="rounded-xl p-1.5 text-text-muted transition-theme hover:bg-danger/10 hover:text-danger shrink-0"
            >
              <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
              </svg>
            </button>
          </div>
          <select
            v-if="ctx.isBankMethod(breakItem.method) && ctx.banks.length > 0"
            :value="breakItem.bank_id ?? null"
            @change="ctx.updateBreakdownItem(bidx, 'bank_id', ($event.target as HTMLSelectElement).value || null); ctx.updateBreakdownItem(bidx, 'bank_name', ctx.banks.find((b: any) => b.id === ($event.target as HTMLSelectElement).value)?.name ?? null)"
            class="w-full rounded-xl border border-border bg-surface-elevated px-2.5 py-2 text-base sm:text-sm text-text outline-none transition-theme focus:border-primary focus:ring-2 focus:ring-primary/20"
          >
            <option :value="null">Banco: sin especificar</option>
            <option v-for="bank in ctx.banks" :key="bank.id" :value="bank.id">{{ bank.name }}</option>
          </select>
        </div>
      </div>
      <div v-if="!ctx.isEditingStandaloneTip">
        <label class="mb-1.5 block text-sm font-medium text-text-secondary">{{ ctx.isEditingMixed ? 'Total (calculado)' : 'Monto' }}</label>
        <input
          v-if="!ctx.isEditingMixed"
          v-model.number="ctx.editingAmount"
          type="number"
          min="0.01"
          step="0.01"
          class="w-full rounded-xl border border-border bg-surface-elevated px-3.5 py-2.5 text-base sm:text-sm tabular-nums text-text outline-none transition-theme focus:border-primary focus:ring-2 focus:ring-primary/20"
          placeholder="0.00"
          required
        />
        <div v-else class="rounded-xl border border-border bg-bg/60 px-3.5 py-2.5 text-lg font-bold tabular-nums text-text">{{ formatUSD(ctx.editingTotalAmount) }}</div>
      </div>
      <div>
        <label class="mb-1.5 block text-sm font-medium text-text-secondary">{{ ctx.isEditingStandaloneTip ? 'Monto de la propina' : 'Propina (opcional)' }}</label>
        <div class="relative">
          <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-sm text-text-muted">{{ ctx.editingCurrency === 'VES' ? 'Bs' : '$' }}</span>
          <input
            v-model.number="ctx.editingTipAmount"
            type="number"
            min="0"
            step="0.01"
            :class="[
              'w-full rounded-xl border border-border bg-surface-elevated py-2.5 pr-3.5 text-base sm:text-sm tabular-nums text-text outline-none transition-theme focus:border-primary focus:ring-2 focus:ring-primary/20',
              ctx.editingCurrency === 'VES' ? 'pl-9' : 'pl-7',
            ]"
            placeholder="0.00"
            :required="ctx.isEditingStandaloneTip"
          />
        </div>
        <p v-if="ctx.isEditingStandaloneTip" class="mt-1 text-xs text-text-muted">
          Es 100% del empleado — no se cuenta como ingreso del negocio.
        </p>
      </div>
      <div v-if="ctx.canEditEmployeePercentage">
        <label class="mb-1.5 block text-sm font-medium text-text-secondary">% de comisión de {{ ctx.editingTransaction.employee }}</label>
        <div class="relative">
          <input
            v-model.number="ctx.editingEmployeePercentage"
            type="number"
            min="0"
            max="100"
            step="0.5"
            class="w-full rounded-xl border border-border bg-surface-elevated px-3.5 py-2.5 pr-8 text-base sm:text-sm tabular-nums text-text outline-none transition-theme focus:border-primary focus:ring-2 focus:ring-primary/20"
            placeholder="0"
          />
          <span class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-sm text-text-muted">%</span>
        </div>
        <p class="mt-1 text-xs text-text-muted">
          Recalcula la comisión ya pagada sobre este cobro — úsalo para corregir un % equivocado.
        </p>
      </div>
      <div>
        <label class="mb-1.5 block text-sm font-medium text-text-secondary">Notas</label>
        <textarea
          v-model="ctx.editingNotes"
          placeholder="Notas del cobro (opcional)"
          rows="2"
          class="w-full resize-none rounded-xl border border-border bg-surface-elevated px-3.5 py-2.5 text-base sm:text-sm text-text outline-none transition-theme placeholder:text-text-muted focus:border-primary focus:ring-2 focus:ring-primary/20"
        ></textarea>
      </div>
    </form>
  </ModalBase>
</template>
