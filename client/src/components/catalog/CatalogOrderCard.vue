<template>
  <article class="rounded-lg border border-border bg-surface p-4 transition-theme hover:border-border-strong">
    <!-- Cabecera -->
    <div class="flex flex-wrap items-start justify-between gap-2 border-b border-border-subtle pb-3">
      <div class="min-w-0 space-y-1">
        <div class="flex flex-wrap items-center gap-2">
          <span class="font-mono text-sm font-bold text-text">{{ order.order_code }}</span>
          <span :class="['rounded-md px-2 py-0.5 text-[11px] font-semibold', statusMeta.badge]">
            {{ statusMeta.label }}
          </span>
          <span
            v-if="order.stock_reserved"
            class="rounded-md bg-[var(--color-nav-active)] px-2 py-0.5 text-[11px] font-semibold text-[var(--color-nav-active-text)]"
          >
            Stock apartado
          </span>
          <span
            v-if="order.branch?.name"
            class="rounded-md bg-bg-secondary px-2 py-0.5 text-[11px] font-medium text-text-muted"
          >
            {{ order.branch.name }}
          </span>
        </div>
        <p class="text-xs text-text-muted">{{ formattedDate }}</p>
      </div>

      <div class="text-right">
        <p class="text-base font-bold tabular-nums text-text">{{ formatUSD(order.total_amount) }}</p>
        <p v-if="order.exchange_rate_used > 1" class="text-[11px] tabular-nums text-text-muted">
          {{ formatSecondary(order.total_amount, order.exchange_rate_used) }}
        </p>
      </div>
    </div>

    <!-- Cliente y entrega -->
    <div class="mt-3 grid grid-cols-1 gap-2 text-xs sm:grid-cols-2">
      <div class="space-y-0.5">
        <p class="font-semibold text-text">{{ order.customer_name }}</p>
        <p class="text-text-secondary">{{ order.customer_phone }}</p>
      </div>
      <div class="space-y-0.5 sm:text-right">
        <p class="font-medium text-text">
          {{ order.delivery_type === 'delivery' ? 'Delivery / Envío' : 'Retiro en tienda' }}
        </p>
        <p v-if="order.delivery_address" class="text-text-secondary">{{ order.delivery_address }}</p>
        <p v-if="order.payment_method_hint" class="text-text-muted">
          Pago preferido: <span class="font-medium text-text-secondary">{{ formatMethod(order.payment_method_hint) }}</span>
        </p>
      </div>
    </div>

    <!-- Ítems -->
    <div class="mt-3 rounded-md border border-border-subtle bg-bg-secondary/35 p-3 space-y-1.5">
      <div
        v-for="item in order.items"
        :key="item.id"
        class="flex items-center justify-between gap-2 text-xs"
      >
        <span class="min-w-0 truncate text-text">
          <strong class="tabular-nums">{{ item.quantity }}x</strong>
          {{ item.product_name }}
          <span v-if="item.variant_name" class="text-text-muted">({{ item.variant_name }})</span>
        </span>
        <span class="shrink-0 font-medium tabular-nums text-text-secondary">
          {{ formatUSD(item.line_subtotal) }}
        </span>
      </div>
      <div v-if="order.tax_amount > 0" class="flex justify-between border-t border-border-subtle pt-1.5 text-[11px] text-text-muted">
        <span>IVA ({{ order.tax_rate }}%)</span>
        <span class="tabular-nums">{{ formatUSD(order.tax_amount) }}</span>
      </div>
    </div>

    <p v-if="order.notes" class="mt-2.5 rounded-md bg-bg-secondary/50 px-3 py-2 text-xs text-text-secondary">
      <strong class="text-text">Nota:</strong> {{ order.notes }}
    </p>
    <p v-if="order.cancel_reason" class="mt-2 rounded-md bg-danger/10 px-3 py-2 text-xs text-danger">
      <strong>Motivo de cancelación:</strong> {{ order.cancel_reason }}
    </p>

    <!-- Acciones -->
    <div class="mt-3.5 flex flex-wrap items-center gap-2 pt-1">
      <button
        v-if="order.status === 'pending'"
        type="button"
        :disabled="busy"
        class="rounded-md bg-primary px-3.5 py-2 text-xs font-semibold text-text-inverse transition-colors hover:bg-primary-hover disabled:opacity-50"
        @click="$emit('confirm', order)"
      >
        Confirmar y apartar stock
      </button>

      <button
        v-if="order.status === 'confirmed'"
        type="button"
        :disabled="busy"
        class="rounded-md border border-primary/35 bg-[var(--color-nav-active)] px-3.5 py-2 text-xs font-semibold text-[var(--color-nav-active-text)] transition-colors hover:bg-primary/20 disabled:opacity-50"
        @click="$emit('ready', order)"
      >
        Marcar listo
      </button>

      <button
        v-if="order.status === 'pending' || order.status === 'confirmed' || order.status === 'ready'"
        type="button"
        :disabled="busy"
        class="rounded-md px-3.5 py-2 text-xs font-semibold transition-colors disabled:opacity-50"
        :class="order.status === 'pending'
          ? 'border border-border bg-surface text-text hover:bg-bg-secondary'
          : 'bg-success text-white hover:opacity-90'"
        @click="$emit('chargePos', order)"
      >
        Cobrar en POS
      </button>

      <a
        v-if="whatsappHref"
        :href="whatsappHref"
        target="_blank"
        rel="noopener"
        class="rounded-md border border-border bg-surface px-3 py-2 text-xs font-semibold text-success transition-colors hover:bg-success/10"
      >
        WhatsApp
      </a>

      <button
        v-if="order.status !== 'completed' && order.status !== 'cancelled'"
        type="button"
        :disabled="busy"
        class="ml-auto rounded-md px-3 py-2 text-xs font-medium text-danger transition-colors hover:bg-danger/10 disabled:opacity-50"
        @click="$emit('cancel', order)"
      >
        Cancelar
      </button>
    </div>
  </article>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { useCurrency } from '../../composables/common/useCurrency'
import { formatMethod, sanitizePhone } from '../../lib/formatters'
import type { CatalogOrderRecord, CatalogOrderStatus } from '../../services/catalogService'

const props = defineProps<{
  order: CatalogOrderRecord
  busy?: boolean
}>()

defineEmits<{
  confirm: [order: CatalogOrderRecord]
  ready: [order: CatalogOrderRecord]
  chargePos: [order: CatalogOrderRecord]
  cancel: [order: CatalogOrderRecord]
}>()

const { formatUSD, formatSecondary } = useCurrency()

const STATUS_MAP: Record<CatalogOrderStatus, { label: string; badge: string }> = {
  pending: { label: 'Pendiente', badge: 'bg-warning/15 text-warning' },
  confirmed: { label: 'Confirmado', badge: 'bg-primary/15 text-primary' },
  ready: { label: 'Listo', badge: 'bg-info/15 text-info' },
  completed: { label: 'Cobrado', badge: 'bg-success/15 text-success' },
  cancelled: { label: 'Cancelado', badge: 'bg-danger/15 text-danger' },
}

const statusMeta = computed(() => STATUS_MAP[props.order.status] ?? STATUS_MAP.pending)

const formattedDate = computed(() => {
  const d = new Date(props.order.created_at)
  if (Number.isNaN(d.getTime())) return ''
  return d.toLocaleString('es-VE', { day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit' })
})

const whatsappHref = computed(() => {
  const clean = sanitizePhone(props.order.customer_phone)
  if (!clean) return null
  const text = `Hola ${props.order.customer_name}, te escribimos por tu pedido ${props.order.order_code}.`
  return `https://wa.me/${clean}?text=${encodeURIComponent(text)}`
})
</script>
