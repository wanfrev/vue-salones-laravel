<template>
  <ModalBase
    :is-open="!!transactionId"
    title="Cambio de mercancía"
    :subtitle="subtitle"
    size="xl"
    :is-loading="createMutation.isPending.value"
    :confirm-text="confirmLabel"
    loading-text="Procesando..."
    :is-confirm-disabled="!canSubmit"
    @close="emit('close')"
    @cancel="emit('close')"
    @confirm="handleSubmit"
  >
    <div v-if="isLoading" class="py-8 text-center text-sm text-text-muted">Cargando detalle de la factura...</div>
    <div v-else-if="isError" class="rounded-xl border border-danger/30 bg-danger/10 p-4 text-sm text-danger">
      No se pudo cargar el detalle de esta factura para cambio.
    </div>

    <div v-else-if="data" class="space-y-5">
      <!-- PASO 1: Qué devuelve el cliente -->
      <div class="space-y-2">
        <p class="text-xs font-semibold uppercase tracking-wider text-text-muted">1. Qué devuelve el cliente</p>
        <div v-if="returnedLines.length === 0" class="rounded-xl border border-border bg-bg-secondary/40 p-4 text-center text-xs text-text-muted">
          No hay líneas disponibles para cambiar.
        </div>

        <div
          v-for="(line, idx) in returnedLines"
          :key="`${line.productId}:${line.variantId ?? ''}`"
          class="rounded-xl border border-border bg-bg-secondary/30 p-3 text-xs space-y-2"
        >
          <div class="flex flex-wrap items-start justify-between gap-2">
            <div class="min-w-0 flex-1">
              <p class="font-semibold text-sm text-text">
                {{ line.productName }}
                <span v-if="line.variantName" class="font-normal text-text-muted">({{ line.variantName }})</span>
              </p>
              <p class="text-text-muted tabular-nums">
                Vendidos: <strong class="text-text">{{ line.quantitySold }}</strong>
                <template v-if="line.quantityRefunded > 0"> · Ya dev./cambiados: <strong class="text-warning">{{ line.quantityRefunded }}</strong></template>
                · Disponibles: <strong class="text-primary">{{ line.maxQuantity }}</strong>
                · Unit: {{ formatUSD(line.unitPrice) }}
              </p>
            </div>
            <div class="flex items-center gap-2 shrink-0">
              <label class="text-text-secondary" :for="`ex-qty-${idx}`">Cambiar:</label>
              <input
                :id="`ex-qty-${idx}`"
                v-model.number="line.quantity"
                type="number"
                min="0"
                :max="line.maxQuantity"
                step="1"
                :disabled="line.maxQuantity <= 0"
                class="w-20 rounded-lg border border-border bg-surface px-2.5 py-1.5 text-right text-sm font-semibold tabular-nums text-text outline-none focus:border-primary disabled:opacity-50"
              />
            </div>
          </div>

          <label v-if="line.maxQuantity > 0 && line.quantity > 0" class="inline-flex items-center gap-2 cursor-pointer text-text-secondary">
            <input type="checkbox" v-model="line.restock" class="rounded border-border text-primary focus:ring-primary" />
            <span>Reingresar al inventario (stock)</span>
          </label>
        </div>
      </div>

      <!-- PASO 2: Qué se lleva a cambio -->
      <div class="border-t border-border-subtle pt-4">
        <ExchangeNewItemsPicker
          v-model="newLines"
          :returned-product-ids="returnedProductIds"
          :returned-variant-keys="returnedVariantKeys"
          :enabled="!!transactionId"
        />
      </div>

      <!-- PASO 3: Resumen y diferencia -->
      <div class="border-t border-border-subtle pt-4 space-y-3">
        <p class="text-xs font-semibold uppercase tracking-wider text-text-muted">3. Resumen de diferencia</p>

        <div class="rounded-xl border border-border bg-bg-secondary/50 p-3 space-y-1.5 text-xs">
          <div class="flex justify-between text-text-secondary">
            <span>Crédito por devolución</span>
            <span class="tabular-nums font-medium text-text">{{ formatUSD(summary.returnedTotal) }}</span>
          </div>
          <div v-if="summary.returnedDiscountReversed > 0" class="flex justify-between text-[11px] text-warning pl-3">
            <span>Descuento proporcional reversado</span>
            <span class="tabular-nums">−{{ formatUSD(summary.returnedDiscountReversed) }}</span>
          </div>
          <div v-if="summary.returnedTaxReversed > 0" class="flex justify-between text-[11px] text-text-muted pl-3">
            <span>IVA proporcional reversado</span>
            <span class="tabular-nums">+{{ formatUSD(summary.returnedTaxReversed) }}</span>
          </div>

          <div class="flex justify-between text-text-secondary pt-1">
            <span>Total nuevos productos</span>
            <span class="tabular-nums font-medium text-text">{{ formatUSD(summary.newTotal) }}</span>
          </div>
          <div v-if="summary.newTaxAmount > 0" class="flex justify-between text-[11px] text-text-muted pl-3">
            <span>Incluye IVA ({{ summary.newTaxRate }}%)</span>
            <span class="tabular-nums">+{{ formatUSD(summary.newTaxAmount) }}</span>
          </div>

          <div
            v-if="summary.canProceed"
            class="mt-2 flex items-center justify-between rounded-lg border px-3 py-2 text-sm font-bold"
            :class="bannerClass"
          >
            <span>{{ bannerTitle }}</span>
            <div class="text-right tabular-nums">
              <span>{{ summary.direction === 'even' ? '$0.00' : formatUSD(summary.differenceAmount) }}</span>
              <span v-if="summary.direction !== 'even' && currency === 'VES'" class="ml-1.5 text-xs font-normal opacity-80">
                ({{ formatVESEs(summary.differenceAmount * rate) }})
              </span>
            </div>
          </div>
        </div>

        <div v-if="summary.canProceed && summary.direction !== 'even'" class="grid grid-cols-1 gap-3 sm:grid-cols-3">
          <div>
            <label class="mb-1 block text-xs font-semibold text-text-secondary" for="ex-method">
              {{ summary.direction === 'customer_pays' ? 'Método de cobro' : 'Método de reembolso' }}
            </label>
            <select id="ex-method" v-model="paymentMethod"
              class="w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text outline-none focus:border-primary">
              <option value="cash">Efectivo ($)</option>
              <option value="cash_ves">Efectivo (Bs)</option>
              <option value="pago_movil">Pago Móvil</option>
              <option value="transfer">Transferencia</option>
              <option value="zelle">Zelle</option>
              <option value="binance">Binance</option>
              <option value="card">Tarjeta</option>
              <option value="punto_venta">Punto de Venta (Bs)</option>
              <option value="other">Otro</option>
            </select>
          </div>
          <div>
            <label class="mb-1 block text-xs font-semibold text-text-secondary" for="ex-currency">Moneda</label>
            <select id="ex-currency" v-model="currency"
              class="w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text outline-none focus:border-primary">
              <option value="USD">USD $</option>
              <option value="VES">Bs</option>
            </select>
          </div>
          <div v-if="currency === 'VES'">
            <label class="mb-1 block text-xs font-semibold text-text-secondary" for="ex-rate">Tasa (Bs/$)</label>
            <input id="ex-rate" v-model.number="rate" type="number" min="0.01" step="0.01"
              class="w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm tabular-nums text-text outline-none focus:border-primary" />
          </div>
        </div>

        <div>
          <label class="mb-1 block text-xs font-semibold text-text-secondary" for="ex-reason">Motivo (opcional)</label>
          <input id="ex-reason" v-model="reason" type="text" placeholder="Ej: Cambio de talla M por L, color..."
            class="w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text outline-none focus:border-primary" />
        </div>
      </div>

      <!-- Historial de cambios anteriores -->
      <div v-if="data.exchanges.length > 0" class="space-y-1.5 border-t border-border-subtle pt-3">
        <p class="text-xs font-semibold uppercase tracking-wider text-text-muted">Cambios anteriores</p>
        <div v-for="ex in data.exchanges" :key="ex.id" class="rounded-lg border border-border-subtle bg-bg-secondary/20 px-3 py-2 text-xs space-y-0.5">
          <div class="flex items-center justify-between gap-2">
            <span class="font-medium text-text">
              {{ formatDate(ex.created_at) }}
              <template v-if="ex.payment_method"> · {{ formatMethod(ex.payment_method) }}</template>
            </span>
            <span class="font-semibold tabular-nums"
              :class="ex.direction === 'customer_pays' ? 'text-success' : ex.direction === 'store_refunds' ? 'text-danger' : 'text-info'">
              {{ ex.direction === 'even' ? 'Cambio parejo' : ex.direction === 'customer_pays' ? `+${formatUSD(ex.difference_amount)}` : `−${formatUSD(ex.difference_amount)}` }}
            </span>
          </div>
          <p class="text-text-muted">
            Entró:
            <span v-for="(it, i) in ex.items.filter(x => x.direction === 'returned')" :key="it.id">
              {{ it.quantity }}× {{ it.product?.name ?? 'Producto' }}{{ it.variant?.name ? ` (${it.variant.name})` : '' }}<span v-if="i < ex.items.filter(x => x.direction === 'returned').length - 1">, </span>
            </span>
            · Salió:
            <span v-for="(it, i) in ex.items.filter(x => x.direction === 'new')" :key="it.id">
              {{ it.quantity }}× {{ it.product?.name ?? 'Producto' }}{{ it.variant?.name ? ` (${it.variant.name})` : '' }}<span v-if="i < ex.items.filter(x => x.direction === 'new').length - 1">, </span>
            </span>
          </p>
          <p v-if="ex.reason" class="italic text-text-muted">"{{ ex.reason }}"</p>
        </div>
      </div>
    </div>
  </ModalBase>
</template>

<script setup lang="ts">
import { computed, ref, toRef, watch } from 'vue'
import ModalBase from '../common/ModalBase.vue'
import ExchangeNewItemsPicker from './ExchangeNewItemsPicker.vue'
import { useCurrency } from '../../composables/common/useCurrency'
import { useCreateExchange, useTransactionExchanges } from '../../composables/finanzas/useExchanges'
import { calculateExchangeSummary, type ExchangeNewLine } from '../../business/exchangeCalc'
import { formatDate, formatMethod } from '../../lib/formatters'

interface ReturnedDraftLine {
  productId: string
  variantId: string | null
  productName: string
  variantName: string | null
  quantitySold: number
  quantityRefunded: number
  maxQuantity: number
  unitPrice: number
  quantity: number
  restock: boolean
}

const props = defineProps<{
  transactionId: string | null
  invoiceLabel?: string
}>()

const emit = defineEmits<{ close: []; exchanged: [] }>()

const { formatUSD, formatVESEs, exchangeRate } = useCurrency()
const txIdRef = toRef(props, 'transactionId')
const { data, isLoading, isError } = useTransactionExchanges(txIdRef)
const createMutation = useCreateExchange()

const returnedLines = ref<ReturnedDraftLine[]>([])
const newLines = ref<ExchangeNewLine[]>([])
const paymentMethod = ref('cash')
const currency = ref<'USD' | 'VES'>('USD')
const rate = ref(exchangeRate.value || 1)
const reason = ref('')

watch(data, (res) => {
  if (!res) return
  returnedLines.value = res.items.map(it => ({
    productId: it.product_id,
    variantId: it.variant_id,
    productName: it.product_name,
    variantName: it.variant_name,
    quantitySold: Number(it.quantity_sold),
    quantityRefunded: Number(it.quantity_refunded),
    maxQuantity: Number(it.quantity_available),
    unitPrice: Number(it.unit_price),
    quantity: 0,
    restock: true,
  }))
  newLines.value = []
  const origMethod = res.transaction.method
  paymentMethod.value = origMethod && origMethod !== 'mixed' && origMethod !== 'credito' ? origMethod : 'cash'
  currency.value = ['cash_ves', 'pago_movil', 'transfer', 'punto_venta'].includes(paymentMethod.value) ? 'VES' : 'USD'
  rate.value = exchangeRate.value || res.transaction.exchange_rate_used || 1
  reason.value = ''
}, { immediate: true })

watch(paymentMethod, (m) => {
  currency.value = ['cash_ves', 'pago_movil', 'transfer', 'punto_venta'].includes(m) ? 'VES' : 'USD'
})

const subtitle = computed(() => {
  if (props.invoiceLabel) return props.invoiceLabel
  const code = data.value?.transaction.receipt_code
  return code ? `Factura ${code}` : 'Reingresa el producto anterior y entrega el nuevo en 1 paso'
})

const returnedProductIds = computed(() =>
  returnedLines.value.filter(l => l.quantity > 0).map(l => l.productId),
)
const returnedVariantKeys = computed(() =>
  new Set(returnedLines.value.filter(l => l.quantity > 0 && l.variantId).map(l => `${l.productId}:${l.variantId}`)),
)

const summary = computed(() => {
  if (!data.value) {
    return calculateExchangeSummary({
      returnedLines: [], newLines: [], originalSubtotal: 0, originalDiscountAmount: 0,
      originalTaxAmount: 0, originalTotalAmount: 0, alreadyRefundedAmount: 0, taxEnabled: false, taxRate: 0,
    })
  }
  return calculateExchangeSummary({
    returnedLines: returnedLines.value,
    newLines: newLines.value,
    originalSubtotal: data.value.transaction.subtotal_amount,
    originalDiscountAmount: data.value.transaction.discount_amount,
    originalTaxAmount: data.value.transaction.tax_amount,
    originalTotalAmount: data.value.transaction.total_amount,
    alreadyRefundedAmount: data.value.transaction.already_refunded_amount,
    taxEnabled: data.value.tax_config.tax_enabled,
    taxRate: data.value.tax_config.tax_rate,
  })
})

const bannerTitle = computed(() => {
  if (summary.value.direction === 'customer_pays') return 'Cliente paga diferencia'
  if (summary.value.direction === 'store_refunds') return 'Tienda devuelve diferencia'
  return 'Cambio parejo (sin diferencia)'
})

const bannerClass = computed(() => {
  if (summary.value.direction === 'customer_pays') return 'border-success/30 bg-success/10 text-success'
  if (summary.value.direction === 'store_refunds') return 'border-warning/30 bg-warning/10 text-warning'
  return 'border-info/30 bg-info/10 text-info'
})

const confirmLabel = computed(() => {
  if (!summary.value.canProceed) return 'Registrar cambio'
  if (summary.value.direction === 'customer_pays') return `Registrar y cobrar ${formatUSD(summary.value.differenceAmount)}`
  if (summary.value.direction === 'store_refunds') return `Registrar y devolver ${formatUSD(summary.value.differenceAmount)}`
  return 'Registrar cambio parejo'
})

const canSubmit = computed(() =>
  !!props.transactionId &&
  summary.value.canProceed &&
  !createMutation.isPending.value &&
  (summary.value.direction === 'even' || (!!paymentMethod.value && (currency.value !== 'VES' || rate.value > 0))),
)

const handleSubmit = async () => {
  if (!props.transactionId || !canSubmit.value) return
  const returned_items = returnedLines.value
    .filter(l => l.quantity > 0 && l.quantity <= l.maxQuantity)
    .map(l => ({ product_id: l.productId, variant_id: l.variantId, quantity: l.quantity, restock: l.restock }))
  const new_items = newLines.value
    .filter(l => l.quantity > 0)
    .map(l => ({ product_id: l.productId, variant_id: l.variantId, quantity: l.quantity }))
  if (returned_items.length === 0 || new_items.length === 0) return

  try {
    await createMutation.mutateAsync({
      transactionId: props.transactionId,
      returned_items,
      new_items,
      payment_method: summary.value.direction === 'even' ? null : paymentMethod.value,
      currency: currency.value,
      exchange_rate_used: currency.value === 'VES' ? rate.value : (exchangeRate.value || 1),
      reason: reason.value.trim() || null,
    })
    emit('exchanged')
    emit('close')
  } catch { /* toast handled in useCreateExchange */ }
}
</script>
