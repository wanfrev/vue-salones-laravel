<template>
  <ModalBase
    :is-open="ctx.showModal.value"
    title="Registrar abono"
    subtitle="Registra un pago a un proveedor"
    size="md"
    :is-loading="ctx.createMutation.isPending.value"
    confirm-text="Registrar abono"
    loading-text="Registrando..."
    @close="ctx.closeModal"
    @confirm="formRef?.requestSubmit()"
  >
    <form ref="formRef" class="space-y-4" @submit.prevent="handleSave">
      <div>
        <label class="mb-1.5 block text-sm font-medium text-text-secondary" for="sp-supplier">Proveedor</label>
        <select
          id="sp-supplier"
          v-model="ctx.form.value.supplierId"
          class="w-full rounded-xl border border-border bg-surface-elevated px-3.5 py-2.5 text-base sm:text-sm text-text outline-none transition-theme focus:border-primary focus:ring-2 focus:ring-primary/20"
          required
        >
          <option value="" disabled>Selecciona un proveedor</option>
          <option v-for="s in ctx.supplierOptions.value" :key="s.id" :value="s.id">{{ s.name }}</option>
        </select>
        <p
          v-if="ctx.form.value.supplierId && ctx.supplierMap.value[ctx.form.value.supplierId]"
          class="mt-1.5 text-xs text-text-muted tabular-nums"
        >
          Deuda total: <span class="font-medium text-text">{{
            formatUSD(ctx.supplierMap.value[ctx.form.value.supplierId].totalDebt)
          }}</span>
          <span class="mx-1">|</span>
          Pendiente: <span
            class="font-medium"
            :class="ctx.selectedSupplierPendingBalance.value > 0 ? 'text-warning' : 'text-success'"
          >{{ formatUSD(ctx.selectedSupplierPendingBalance.value) }}</span>
          <template v-if="ctx.selectedSupplierPendingAfter.value > 0 && ctx.form.value.amount > 0">
            <span class="mx-1">|</span>
            Restaría: <span class="font-medium text-text-muted">{{
              formatUSD(ctx.selectedSupplierPendingAfter.value)
            }}</span>
          </template>
        </p>
      </div>
      <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
        <div>
          <label class="mb-1.5 block text-sm font-medium text-text-secondary" for="sp-amount">Monto</label>
          <input
            id="sp-amount"
            v-model.number="ctx.form.value.amount"
            type="number"
            min="0.01"
            step="0.01"
            class="w-full rounded-xl border border-border bg-surface-elevated px-3.5 py-2.5 text-base sm:text-sm tabular-nums text-text outline-none transition-theme focus:border-primary focus:ring-2 focus:ring-primary/20"
            placeholder="0.00"
            required
          />
        </div>
        <div>
          <label class="mb-1.5 block text-sm font-medium text-text-secondary" for="sp-currency">Moneda</label>
          <select
            id="sp-currency"
            v-model="ctx.form.value.currency"
            class="w-full rounded-xl border border-border bg-surface-elevated px-3.5 py-2.5 text-base sm:text-sm text-text outline-none transition-theme focus:border-primary focus:ring-2 focus:ring-primary/20"
          >
            <option value="USD">USD $</option>
            <option v-if="!isSingleCurrency" value="VES">Bs</option>
          </select>
        </div>
      </div>
      <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
        <div>
          <label class="mb-1.5 block text-sm font-medium text-text-secondary" for="sp-method">Método de pago</label>
          <select
            id="sp-method"
            v-model="ctx.form.value.paymentMethod"
            class="w-full rounded-xl border border-border bg-surface-elevated px-3.5 py-2.5 text-base sm:text-sm text-text outline-none transition-theme focus:border-primary focus:ring-2 focus:ring-primary/20"
          >
            <option value="cash">Efectivo</option>
            <option value="card">Tarjeta</option>
            <option value="transfer">Transferencia</option>
            <option value="zelle">Zelle</option>
            <option value="pago_movil">Pago Móvil</option>
            <option value="other">Otro</option>
          </select>
        </div>
        <div>
          <label class="mb-1.5 block text-sm font-medium text-text-secondary" for="sp-date">Fecha</label>
          <input
            id="sp-date"
            v-model="ctx.form.value.paymentDate"
            type="date"
            class="w-full rounded-xl border border-border bg-surface-elevated px-3.5 py-2.5 text-base sm:text-sm text-text outline-none transition-theme focus:border-primary focus:ring-2 focus:ring-primary/20"
            required
          />
        </div>
      </div>
      <div>
        <label class="mb-1.5 block text-sm font-medium text-text-secondary" for="sp-notes">Notas</label>
        <input
          id="sp-notes"
          v-model="ctx.form.value.notes"
          type="text"
          class="w-full rounded-xl border border-border bg-surface-elevated px-3.5 py-2.5 text-base sm:text-sm text-text outline-none transition-theme focus:border-primary focus:ring-2 focus:ring-primary/20"
          placeholder="Opcional"
        />
      </div>
      <p v-if="ctx.saveError.value" class="text-sm text-danger">{{ ctx.saveError.value }}</p>
    </form>
  </ModalBase>
</template>

<script setup lang="ts">
import { ref } from 'vue'
import { useCurrency } from '../../composables/common/useCurrency'
import ModalBase from '../common/ModalBase.vue'

const props = defineProps<{
  ctx: ReturnType<typeof import('../../composables/suppliers/useSuppliers').useSupplierPayments>
}>()

const formRef = ref<HTMLFormElement | null>(null)
const { formatUSD, isSingleCurrency } = useCurrency()

const handleSave = async () => {
  try {
    await props.ctx.handleSave()
  } catch {
    /* handled by composable */
  }
}
</script>
