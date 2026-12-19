<template>
  <Teleport to="body">
    <div
      v-if="isOpen"
      class="fixed inset-0 z-50 flex justify-end bg-black/50 backdrop-blur-xs"
      :style="themeStyle"
      @click.self="$emit('close')"
    >
      <div class="flex h-full w-full max-w-md flex-col border-l border-[var(--sf-border)] bg-[var(--sf-surface)] text-[var(--sf-text)] shadow-2xl">
        <!-- Header -->
        <div class="flex items-center justify-between border-b border-[var(--sf-border)] px-4 py-3.5">
          <div>
            <h2 class="text-base font-bold text-[var(--sf-text)]">
              {{ completedOrder ? 'Pedido enviado' : step === 'checkout' ? 'Datos de tu pedido' : 'Tu carrito' }}
            </h2>
            <p v-if="!completedOrder && totals.itemCount > 0" class="text-xs text-[var(--sf-text-muted)]">
              {{ totals.itemCount }} {{ totals.itemCount === 1 ? 'producto' : 'productos' }}
            </p>
          </div>
          <button
            type="button"
            class="rounded-lg p-1.5 text-[var(--sf-text-muted)] hover:bg-[var(--sf-surface-muted)] hover:text-[var(--sf-text)]"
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
            class="mx-auto flex h-14 w-14 items-center justify-center rounded-full"
            :style="{ backgroundColor: brandColor, color: brandContrast }"
          >
            <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
              <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
            </svg>
          </div>

          <div class="space-y-1">
            <p class="text-xs font-semibold uppercase tracking-wider text-[var(--sf-text-muted)]">Código de pedido</p>
            <p class="text-2xl font-bold tracking-tight text-[var(--sf-text)]">{{ completedOrder.order_code }}</p>
            <p class="text-sm text-[var(--sf-text-secondary)]">
              {{ businessName }} ya recibió tu solicitud y te contactará para confirmar y coordinar el pago.
            </p>
          </div>

          <div class="space-y-2 rounded-xl border border-[var(--sf-border)] bg-[var(--sf-surface-muted)] p-3.5 text-left text-xs">
            <div v-for="item in completedOrder.items" :key="item.id" class="flex justify-between gap-2">
              <span class="text-[var(--sf-text)]">
                {{ item.quantity }}x {{ item.product_name }}<template v-if="item.variant_name"> ({{ item.variant_name }})</template>
              </span>
              <span class="font-semibold tabular-nums text-[var(--sf-text)]">${{ Number(item.line_subtotal).toFixed(2) }}</span>
            </div>
            <div class="flex justify-between border-t border-[var(--sf-border)] pt-2 text-sm font-bold text-[var(--sf-text)]">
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
              class="flex w-full items-center justify-center gap-2 rounded-xl bg-[#25D366] px-4 py-3 text-sm font-semibold text-zinc-950 transition-opacity hover:opacity-90"
            >
              Enviar resumen por WhatsApp
            </a>
            <button
              type="button"
              class="w-full rounded-xl border border-[var(--sf-border)] bg-[var(--sf-surface)] px-4 py-2.5 text-sm font-semibold text-[var(--sf-text)] hover:bg-[var(--sf-surface-muted)]"
              @click="resetAfterSuccess"
            >
              Seguir viendo el catálogo
            </button>
          </div>
        </div>

        <!-- Estado 1: Carrito -->
        <template v-else-if="step === 'cart'">
          <div v-if="items.length === 0" class="flex flex-1 flex-col items-center justify-center p-6 text-center">
            <p class="text-sm font-semibold text-[var(--sf-text)]">Tu carrito está vacío</p>
            <p class="mt-1 text-xs text-[var(--sf-text-muted)]">Agrega productos del catálogo para armar tu pedido.</p>
          </div>

          <div v-else class="flex-1 divide-y divide-[var(--sf-border)] overflow-y-auto px-4">
            <div v-for="item in items" :key="`${item.productId}:${item.variantId ?? ''}`" class="flex gap-3 py-3.5">
              <img
                v-if="resolveApiUrl(item.imageUrl)"
                :src="resolveApiUrl(item.imageUrl) || ''"
                :alt="item.name"
                class="h-14 w-14 shrink-0 rounded-xl border border-[var(--sf-border)] bg-[var(--sf-surface-muted)] object-cover"
              />
              <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-semibold text-[var(--sf-text)]">{{ item.name }}</p>
                <p v-if="item.variantName" class="text-xs text-[var(--sf-text-muted)]">{{ item.variantName }}</p>
                <p class="mt-0.5 text-xs font-medium tabular-nums text-[var(--sf-text-secondary)]">
                  ${{ item.unitPrice.toFixed(2) }} c/u
                </p>
              </div>
              <div class="flex flex-col items-end justify-between">
                <span class="text-sm font-bold tabular-nums text-[var(--sf-text)]">
                  ${{ (item.unitPrice * item.quantity).toFixed(2) }}
                </span>
                <div class="flex items-center rounded-lg border border-[var(--sf-border)] bg-[var(--sf-surface-muted)]">
                  <button
                    type="button"
                    class="px-2 py-0.5 text-sm font-bold text-[var(--sf-text-secondary)]"
                    @click="$emit('setQty', item.productId, item.variantId, item.quantity - 1)"
                  >
                    −
                  </button>
                  <span class="w-6 text-center text-xs font-semibold tabular-nums text-[var(--sf-text)]">{{ item.quantity }}</span>
                  <button
                    type="button"
                    class="px-2 py-0.5 text-sm font-bold text-[var(--sf-text-secondary)] disabled:opacity-30"
                    :disabled="item.quantity >= item.maxQty"
                    @click="$emit('setQty', item.productId, item.variantId, item.quantity + 1)"
                  >
                    +
                  </button>
                </div>
              </div>
            </div>
          </div>

          <div v-if="items.length > 0" class="space-y-3 border-t border-[var(--sf-border)] bg-[var(--sf-surface-muted)] p-4">
            <div class="space-y-1 text-xs">
              <div class="flex justify-between text-[var(--sf-text-secondary)]">
                <span>Subtotal</span>
                <span class="tabular-nums">${{ totals.subtotal.toFixed(2) }}</span>
              </div>
              <div v-if="totals.taxAmount > 0" class="flex justify-between text-[var(--sf-text-secondary)]">
                <span>IVA ({{ totals.taxRate }}%)</span>
                <span class="tabular-nums">${{ totals.taxAmount.toFixed(2) }}</span>
              </div>
              <div class="flex justify-between pt-1 text-base font-bold text-[var(--sf-text)]">
                <span>Total estimado</span>
                <span class="tabular-nums">${{ totals.total.toFixed(2) }}</span>
              </div>
              <p v-if="showVes && vesRate > 0" class="text-right text-xs tabular-nums text-[var(--sf-text-muted)]">
                ≈ {{ formatVes(totals.total * vesRate) }} Bs
              </p>
            </div>
            <button
              type="button"
              class="w-full rounded-xl px-4 py-3 text-sm font-semibold transition-all active:scale-[0.98]"
              :style="{ backgroundColor: brandColor, color: brandContrast }"
              @click="step = 'checkout'"
            >
              Continuar con el pedido
            </button>
          </div>
        </template>

        <!-- Estado 2: Formulario Checkout -->
        <template v-else>
          <form class="flex-1 space-y-3.5 overflow-y-auto p-4" @submit.prevent="submitOrder">
            <button
              type="button"
              class="inline-flex items-center gap-1 text-xs font-medium text-[var(--sf-text-muted)] hover:text-[var(--sf-text)]"
              @click="step = 'cart'"
            >
              ← Volver al carrito
            </button>

            <div class="space-y-1">
              <label class="text-xs font-semibold text-[var(--sf-text-secondary)]">Tu nombre *</label>
              <input
                v-model="form.customerName"
                type="text"
                required
                placeholder="Ej: María Pérez"
                class="w-full rounded-xl border border-[var(--sf-border)] bg-[var(--sf-surface-muted)] px-3 py-2.5 text-sm text-[var(--sf-text)] outline-none"
              />
            </div>

            <div class="space-y-1">
              <label class="text-xs font-semibold text-[var(--sf-text-secondary)]">Teléfono / WhatsApp *</label>
              <input
                v-model="form.customerPhone"
                type="tel"
                required
                placeholder="Ej: 0414-1234567"
                class="w-full rounded-xl border border-[var(--sf-border)] bg-[var(--sf-surface-muted)] px-3 py-2.5 text-sm text-[var(--sf-text)] outline-none"
              />
            </div>

            <div v-if="allowPickup && allowDelivery" class="space-y-1.5">
              <label class="text-xs font-semibold text-[var(--sf-text-secondary)]">¿Cómo deseas recibirlo?</label>
              <div class="grid grid-cols-2 gap-2">
                <button
                  type="button"
                  class="rounded-xl border px-3 py-2.5 text-xs font-semibold transition-all"
                  :class="form.deliveryType === 'pickup' ? 'border-transparent' : 'border-[var(--sf-border)] bg-[var(--sf-surface-muted)] text-[var(--sf-text-secondary)]'"
                  :style="form.deliveryType === 'pickup' ? { backgroundColor: brandColor, color: brandContrast } : {}"
                  @click="form.deliveryType = 'pickup'"
                >
                  Retiro en tienda
                </button>
                <button
                  type="button"
                  class="rounded-xl border px-3 py-2.5 text-xs font-semibold transition-all"
                  :class="form.deliveryType === 'delivery' ? 'border-transparent' : 'border-[var(--sf-border)] bg-[var(--sf-surface-muted)] text-[var(--sf-text-secondary)]'"
                  :style="form.deliveryType === 'delivery' ? { backgroundColor: brandColor, color: brandContrast } : {}"
                  @click="form.deliveryType = 'delivery'"
                >
                  Delivery / Envío
                </button>
              </div>
            </div>

            <div v-if="form.deliveryType === 'delivery'" class="space-y-1">
              <label class="text-xs font-semibold text-[var(--sf-text-secondary)]">Dirección de entrega *</label>
              <textarea
                v-model="form.deliveryAddress"
                rows="2"
                required
                placeholder="Zona, calle, referencia..."
                class="w-full rounded-xl border border-[var(--sf-border)] bg-[var(--sf-surface-muted)] px-3 py-2 text-sm text-[var(--sf-text)] outline-none"
              />
            </div>

            <div class="space-y-1">
              <label class="text-xs font-semibold text-[var(--sf-text-secondary)]">¿Cómo planeas pagar? (referencial)</label>
              <select
                v-model="form.paymentMethodHint"
                class="w-full rounded-xl border border-[var(--sf-border)] bg-[var(--sf-surface-muted)] px-3 py-2.5 text-sm text-[var(--sf-text)] outline-none"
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
              <label class="text-xs font-semibold text-[var(--sf-text-secondary)]">Notas adicionales (opcional)</label>
              <textarea
                v-model="form.notes"
                rows="2"
                placeholder="Alguna indicación para tu pedido..."
                class="w-full rounded-xl border border-[var(--sf-border)] bg-[var(--sf-surface-muted)] px-3 py-2 text-sm text-[var(--sf-text)] outline-none"
              />
            </div>

            <p v-if="submitError" class="rounded-xl border border-danger/30 bg-danger/10 p-2.5 text-xs text-danger">
              {{ submitError }}
            </p>
          </form>

          <div class="space-y-2.5 border-t border-[var(--sf-border)] bg-[var(--sf-surface-muted)] p-4">
            <div class="flex justify-between text-sm font-bold text-[var(--sf-text)]">
              <span>Total del pedido</span>
              <span class="tabular-nums">${{ totals.total.toFixed(2) }}</span>
            </div>
            <button
              type="button"
              :disabled="submitting || !canSubmit"
              class="w-full rounded-xl px-4 py-3 text-sm font-semibold transition-all active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-50"
              :style="{ backgroundColor: brandColor, color: brandContrast }"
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
  brandColor: string
  brandContrast: string
  themeStyle: Record<string, string>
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
