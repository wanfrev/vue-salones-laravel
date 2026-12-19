<template>
  <Teleport to="body">
    <div
      v-if="isOpen"
      class="fixed inset-0 z-50 flex justify-end bg-black/50 backdrop-blur-xs"
      @click.self="$emit('close')"
    >
      <div class="flex h-full w-full max-w-md flex-col bg-surface shadow-2xl border-l border-border">
        <!-- Header -->
        <div class="flex items-center justify-between border-b border-border px-4 py-3.5">
          <div>
            <h2 class="text-base font-bold text-text">
              {{ completedOrder ? 'Pedido enviado' : step === 'checkout' ? 'Datos de tu pedido' : 'Tu carrito' }}
            </h2>
            <p v-if="!completedOrder && totals.itemCount > 0" class="text-xs text-text-muted">
              {{ totals.itemCount }} {{ totals.itemCount === 1 ? 'producto' : 'productos' }}
            </p>
          </div>
          <button
            type="button"
            class="rounded-lg p-1.5 text-text-muted hover:bg-bg-secondary hover:text-text"
            aria-label="Cerrar carrito"
            @click="$emit('close')"
          >
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
          </button>
        </div>

        <!-- Estado 3: Confirmación exitosa -->
        <div v-if="completedOrder" class="flex-1 overflow-y-auto p-5 text-center space-y-5">
          <div
            class="mx-auto flex h-14 w-14 items-center justify-center rounded-full text-white"
            :style="{ backgroundColor: primaryColor }"
          >
            <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
              <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
            </svg>
          </div>

          <div class="space-y-1">
            <p class="text-xs font-semibold uppercase tracking-wider text-text-muted">Código de pedido</p>
            <p class="text-2xl font-bold tracking-tight text-text">{{ completedOrder.order_code }}</p>
            <p class="text-sm text-text-secondary">
              La tienda ya recibió tu solicitud y te contactará para confirmar y coordinar el pago.
            </p>
          </div>

          <div class="rounded-xl border border-border bg-bg-secondary/40 p-3.5 text-left text-xs space-y-2">
            <div v-for="item in completedOrder.items" :key="item.id" class="flex justify-between gap-2">
              <span class="text-text">
                {{ item.quantity }}x {{ item.product_name }}<template v-if="item.variant_name"> ({{ item.variant_name }})</template>
              </span>
              <span class="font-semibold tabular-nums text-text">${{ Number(item.line_subtotal).toFixed(2) }}</span>
            </div>
            <div class="border-t border-border pt-2 flex justify-between text-sm font-bold text-text">
              <span>Total estimado</span>
              <span class="tabular-nums">${{ Number(completedOrder.total_amount).toFixed(2) }}</span>
            </div>
          </div>

          <div class="space-y-2.5 pt-1">
            <a
              v-if="whatsappUrl"
              :href="whatsappUrl"
              target="_blank"
              rel="noopener"
              class="flex w-full items-center justify-center gap-2 rounded-xl bg-success px-4 py-3 text-sm font-semibold text-white transition-opacity hover:opacity-90"
            >
              Enviar resumen por WhatsApp
            </a>
            <button
              type="button"
              class="w-full rounded-xl border border-border bg-surface px-4 py-2.5 text-sm font-semibold text-text hover:bg-bg-secondary"
              @click="resetAfterSuccess"
            >
              Seguir viendo el catálogo
            </button>
          </div>
        </div>

        <!-- Estado 1: Carrito -->
        <template v-else-if="step === 'cart'">
          <div v-if="items.length === 0" class="flex flex-1 flex-col items-center justify-center p-6 text-center">
            <p class="text-sm font-semibold text-text">Tu carrito está vacío</p>
            <p class="mt-1 text-xs text-text-muted">Agrega productos del catálogo para armar tu pedido.</p>
          </div>

          <div v-else class="flex-1 overflow-y-auto divide-y divide-border-subtle px-4">
            <div v-for="item in items" :key="`${item.productId}:${item.variantId ?? ''}`" class="flex gap-3 py-3.5">
              <img
                v-if="resolveApiUrl(item.imageUrl)"
                :src="resolveApiUrl(item.imageUrl) || ''"
                :alt="item.name"
                class="h-14 w-14 shrink-0 rounded-xl border border-border object-cover bg-bg-secondary"
              />
              <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-semibold text-text">{{ item.name }}</p>
                <p v-if="item.variantName" class="text-xs text-text-muted">{{ item.variantName }}</p>
                <p class="mt-0.5 text-xs font-medium tabular-nums text-text-secondary">
                  ${{ item.unitPrice.toFixed(2) }} c/u
                </p>
              </div>
              <div class="flex flex-col items-end justify-between">
                <span class="text-sm font-bold tabular-nums text-text">
                  ${{ (item.unitPrice * item.quantity).toFixed(2) }}
                </span>
                <div class="flex items-center rounded-lg border border-border bg-bg-secondary/40">
                  <button
                    type="button"
                    class="px-2 py-0.5 text-sm font-bold text-text-secondary hover:text-text"
                    @click="$emit('setQty', item.productId, item.variantId, item.quantity - 1)"
                  >
                    −
                  </button>
                  <span class="w-6 text-center text-xs font-semibold tabular-nums text-text">{{ item.quantity }}</span>
                  <button
                    type="button"
                    class="px-2 py-0.5 text-sm font-bold text-text-secondary hover:text-text disabled:opacity-30"
                    :disabled="item.quantity >= item.maxQty"
                    @click="$emit('setQty', item.productId, item.variantId, item.quantity + 1)"
                  >
                    +
                  </button>
                </div>
              </div>
            </div>
          </div>

          <div v-if="items.length > 0" class="border-t border-border bg-bg-secondary/30 p-4 space-y-3">
            <div class="space-y-1 text-xs">
              <div class="flex justify-between text-text-secondary">
                <span>Subtotal</span>
                <span class="tabular-nums">${{ totals.subtotal.toFixed(2) }}</span>
              </div>
              <div v-if="totals.taxAmount > 0" class="flex justify-between text-text-secondary">
                <span>IVA ({{ totals.taxRate }}%)</span>
                <span class="tabular-nums">${{ totals.taxAmount.toFixed(2) }}</span>
              </div>
              <div class="flex justify-between pt-1 text-base font-bold text-text">
                <span>Total estimado</span>
                <span class="tabular-nums">${{ totals.total.toFixed(2) }}</span>
              </div>
              <p v-if="showVes && vesRate > 0" class="text-right text-xs tabular-nums text-text-muted">
                ≈ {{ formatVes(totals.total * vesRate) }} Bs
              </p>
            </div>
            <button
              type="button"
              class="w-full rounded-xl px-4 py-3 text-sm font-semibold text-white transition-all active:scale-[0.98]"
              :style="{ backgroundColor: primaryColor }"
              @click="step = 'checkout'"
            >
              Continuar con el pedido
            </button>
          </div>
        </template>

        <!-- Estado 2: Formulario Checkout -->
        <template v-else>
          <form class="flex-1 overflow-y-auto p-4 space-y-3.5" @submit.prevent="submitOrder">
            <button
              type="button"
              class="inline-flex items-center gap-1 text-xs font-medium text-text-muted hover:text-text"
              @click="step = 'cart'"
            >
              ← Volver al carrito
            </button>

            <div class="space-y-1">
              <label class="text-xs font-semibold text-text-secondary">Tu nombre *</label>
              <input
                v-model="form.customerName"
                type="text"
                required
                placeholder="Ej: María Pérez"
                class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm text-text outline-none focus:border-primary"
              />
            </div>

            <div class="space-y-1">
              <label class="text-xs font-semibold text-text-secondary">Teléfono / WhatsApp *</label>
              <input
                v-model="form.customerPhone"
                type="tel"
                required
                placeholder="Ej: 0414-1234567"
                class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm text-text outline-none focus:border-primary"
              />
            </div>

            <div v-if="allowPickup && allowDelivery" class="space-y-1.5">
              <label class="text-xs font-semibold text-text-secondary">¿Cómo deseas recibirlo?</label>
              <div class="grid grid-cols-2 gap-2">
                <button
                  type="button"
                  class="rounded-xl border px-3 py-2.5 text-xs font-semibold transition-all"
                  :class="form.deliveryType === 'pickup' ? 'border-transparent text-white' : 'border-border bg-surface text-text-secondary'"
                  :style="form.deliveryType === 'pickup' ? { backgroundColor: primaryColor } : {}"
                  @click="form.deliveryType = 'pickup'"
                >
                  Retiro en tienda
                </button>
                <button
                  type="button"
                  class="rounded-xl border px-3 py-2.5 text-xs font-semibold transition-all"
                  :class="form.deliveryType === 'delivery' ? 'border-transparent text-white' : 'border-border bg-surface text-text-secondary'"
                  :style="form.deliveryType === 'delivery' ? { backgroundColor: primaryColor } : {}"
                  @click="form.deliveryType = 'delivery'"
                >
                  Delivery / Envío
                </button>
              </div>
            </div>

            <div v-if="form.deliveryType === 'delivery'" class="space-y-1">
              <label class="text-xs font-semibold text-text-secondary">Dirección de entrega *</label>
              <textarea
                v-model="form.deliveryAddress"
                rows="2"
                required
                placeholder="Zona, calle, referencia..."
                class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm text-text outline-none focus:border-primary"
              />
            </div>

            <div class="space-y-1">
              <label class="text-xs font-semibold text-text-secondary">¿Cómo planeas pagar? (referencial)</label>
              <select
                v-model="form.paymentMethodHint"
                class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm text-text outline-none focus:border-primary"
              >
                <option value="">A convenir con la tienda</option>
                <option value="pago_movil">Pago Móvil (Bs)</option>
                <option value="cash">Efectivo ($)</option>
                <option value="zelle">Zelle</option>
                <option value="binance">Binance</option>
                <option value="cashea">Cashea</option>
                <option value="card">Punto de Venta / Tarjeta</option>
                <option value="transfer">Transferencia</option>
              </select>
            </div>

            <div class="space-y-1">
              <label class="text-xs font-semibold text-text-secondary">Notas adicionales (opcional)</label>
              <textarea
                v-model="form.notes"
                rows="2"
                placeholder="Alguna indicación para tu pedido..."
                class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm text-text outline-none focus:border-primary"
              />
            </div>

            <p v-if="submitError" class="rounded-xl border border-danger/30 bg-danger/10 p-2.5 text-xs text-danger">
              {{ submitError }}
            </p>
          </form>

          <div class="border-t border-border bg-bg-secondary/30 p-4 space-y-2.5">
            <div class="flex justify-between text-sm font-bold text-text">
              <span>Total del pedido</span>
              <span class="tabular-nums">${{ totals.total.toFixed(2) }}</span>
            </div>
            <button
              type="button"
              :disabled="submitting || !canSubmit"
              class="w-full rounded-xl px-4 py-3 text-sm font-semibold text-white transition-all active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-50"
              :style="{ backgroundColor: primaryColor }"
              @click="submitOrder"
            >
              {{ submitting ? 'Enviando pedido...' : 'Enviar pedido a la tienda' }}
            </button>
          </div>
        </template>
      </div>
    </div>
  </Teleport>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { resolveApiUrl } from '../../lib/api'
import {
  buildCatalogWhatsAppUrl,
  type CatalogTotals,
  type PublicCartItem,
} from '../../business/catalogCart'
import { submitPublicOrder, type CatalogOrderRecord } from '../../services/catalogService'

const props = defineProps<{
  isOpen: boolean
  slug: string
  businessName: string
  storePhone: string | null
  branchId: string | null
  items: PublicCartItem[]
  totals: CatalogTotals
  vesRate: number
  showVes: boolean
  allowPickup: boolean
  allowDelivery: boolean
  primaryColor: string
}>()

const emit = defineEmits<{
  close: []
  setQty: [productId: string, variantId: string | null, qty: number]
  orderCreated: [order: CatalogOrderRecord]
}>()

const step = ref<'cart' | 'checkout'>('cart')
const submitting = ref(false)
const submitError = ref<string | null>(null)
const completedOrder = ref<CatalogOrderRecord | null>(null)

const form = ref({
  customerName: '',
  customerPhone: '',
  deliveryType: (props.allowPickup ? 'pickup' : 'delivery') as 'pickup' | 'delivery',
  deliveryAddress: '',
  paymentMethodHint: '',
  notes: '',
})

watch(() => props.isOpen, (open) => {
  if (open && !completedOrder.value) {
    submitError.value = null
    if (!props.allowPickup && props.allowDelivery) form.value.deliveryType = 'delivery'
    if (props.allowPickup && !props.allowDelivery) form.value.deliveryType = 'pickup'
  }
})

const canSubmit = computed(() => {
  if (!form.value.customerName.trim() || !form.value.customerPhone.trim()) return false
  if (form.value.deliveryType === 'delivery' && !form.value.deliveryAddress.trim()) return false
  return props.items.length > 0
})

const PAYMENT_LABELS: Record<string, string> = {
  pago_movil: 'Pago Móvil (Bs)',
  cash: 'Efectivo ($)',
  zelle: 'Zelle',
  binance: 'Binance',
  cashea: 'Cashea',
  card: 'Punto de Venta / Tarjeta',
  transfer: 'Transferencia',
}

const whatsappUrl = computed(() => {
  if (!completedOrder.value) return null
  return buildCatalogWhatsAppUrl({
    storePhone: props.storePhone,
    businessName: props.businessName,
    orderCode: completedOrder.value.order_code,
    customerName: completedOrder.value.customer_name,
    deliveryType: completedOrder.value.delivery_type,
    deliveryAddress: completedOrder.value.delivery_address,
    paymentMethodLabel: completedOrder.value.payment_method_hint
      ? (PAYMENT_LABELS[completedOrder.value.payment_method_hint] ?? completedOrder.value.payment_method_hint)
      : null,
    items: completedOrder.value.items,
    subtotal: Number(completedOrder.value.subtotal_amount),
    taxAmount: Number(completedOrder.value.tax_amount),
    total: Number(completedOrder.value.total_amount),
    vesRate: props.vesRate,
    showVes: props.showVes,
  })
})

const submitOrder = async () => {
  if (!canSubmit.value || submitting.value) return
  submitting.value = true
  submitError.value = null

  try {
    const order = await submitPublicOrder(props.slug, {
      branch_id: props.branchId,
      customer_name: form.value.customerName.trim(),
      customer_phone: form.value.customerPhone.trim(),
      delivery_type: form.value.deliveryType,
      delivery_address: form.value.deliveryType === 'delivery' ? form.value.deliveryAddress.trim() : null,
      payment_method_hint: form.value.paymentMethodHint || null,
      notes: form.value.notes.trim() || null,
      items: props.items.map(i => ({
        product_id: i.productId,
        variant_id: i.variantId,
        quantity: i.quantity,
      })),
    })
    completedOrder.value = order
    emit('orderCreated', order)
  } catch (err: any) {
    submitError.value = err?.message ?? 'No se pudo enviar tu pedido. Intenta nuevamente.'
  } finally {
    submitting.value = false
  }
}

const resetAfterSuccess = () => {
  completedOrder.value = null
  step.value = 'cart'
  emit('close')
}

const formatVes = (val: number) =>
  val.toLocaleString('es-VE', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
</script>
