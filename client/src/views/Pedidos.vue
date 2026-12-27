<template>
  <div>
    <header class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
      <div class="flex min-w-0 items-center gap-2.5">
        <NavOrdersIcon class="h-5 w-5 shrink-0 text-primary" />
        <div class="min-w-0">
          <h1 class="truncate text-xl font-bold tracking-tight text-text sm:text-2xl">Pedidos online</h1>
          <p class="text-xs text-text-muted">Solicitudes recibidas desde tu catálogo público</p>
        </div>
      </div>

      <div class="flex flex-wrap gap-2">
        <button
          v-if="businessStore.business?.catalog_enabled"
          type="button"
          class="flex flex-1 items-center justify-center gap-2 rounded-md border border-border bg-surface px-3.5 py-2 text-sm font-semibold text-text transition-theme hover:bg-bg-secondary sm:flex-none"
          @click="copyPublicLink"
        >
          <span>Copiar link</span>
        </button>
        <button
          type="button"
          class="flex flex-1 items-center justify-center gap-2 rounded-md bg-primary px-4 py-2 text-sm font-semibold text-text-inverse transition-theme hover:bg-primary-hover sm:flex-none"
          @click="catalogSettingsRef?.open()"
        >
          <span>Configurar catálogo</span>
        </button>
      </div>
    </header>

    <!-- Aviso si catálogo público está desactivado -->
    <div
      v-if="!businessStore.business?.catalog_enabled"
      class="mb-4 flex flex-col items-start justify-between gap-3 rounded-lg border border-primary/30 bg-primary/5 p-4 sm:flex-row sm:items-center"
    >
      <div>
        <p class="text-sm font-semibold text-text">Tu catálogo público aún está desactivado</p>
        <p class="mt-0.5 text-xs text-text-secondary">
          Actívalo en Configuración del catálogo y marca en Inventario qué productos quieres mostrar a tus clientes.
        </p>
      </div>
      <button
        type="button"
        class="shrink-0 rounded-md bg-primary px-3.5 py-2 text-xs font-semibold text-text-inverse hover:bg-primary-hover"
        @click="catalogSettingsRef?.open()"
      >
        Activar ahora
      </button>
    </div>

    <!-- Buscador y filtros -->
    <section class="mb-5 overflow-hidden rounded-lg border border-border bg-surface">
      <div class="border-b border-border-subtle px-3.5 py-3">
        <input
          v-model="search"
          type="search"
          placeholder="Buscar por código (PED-0001), cliente o teléfono..."
          class="w-full rounded-md border border-border bg-bg-secondary/40 px-3.5 py-2 text-sm text-text outline-none transition-theme placeholder:text-text-muted focus:border-primary focus:bg-surface"
        />
      </div>

      <div class="scroll-thin flex gap-1 overflow-x-auto overflow-y-hidden px-2 sm:px-3">
        <button
          v-for="tab in statusTabs"
          :key="tab.value"
          type="button"
          class="relative shrink-0 whitespace-nowrap px-3 py-2.5 text-sm font-medium transition-colors"
          :class="activeStatus === tab.value ? 'text-primary' : 'text-text-secondary hover:text-text'"
          @click="activeStatus = tab.value"
        >
          {{ tab.label }}
          <span
            v-if="tab.value === 'pending' && pendingCount > 0"
            class="ml-1.5 rounded bg-warning-light px-1.5 py-0.5 text-[10px] font-semibold text-warning tabular-nums"
          >
            {{ pendingCount }}
          </span>
          <span v-if="activeStatus === tab.value" class="absolute inset-x-2 bottom-0 h-0.5 rounded-full bg-primary" />
        </button>
      </div>
    </section>

    <!-- Lista -->
    <div v-if="isLoading" class="grid grid-cols-1 gap-3.5 lg:grid-cols-2">
      <div v-for="n in 4" :key="n" class="h-48 animate-pulse rounded-lg border border-border bg-surface" />
    </div>

    <div v-else-if="orders.length === 0" class="rounded-lg border border-border bg-surface px-4 py-14 text-center">
      <p class="text-sm font-semibold text-text">No hay pedidos en esta vista</p>
      <p class="mt-1 text-xs text-text-muted">
        Cuando un cliente arme un carrito en tu catálogo público, su pedido aparecerá aquí al instante.
      </p>
    </div>

    <div v-else class="grid grid-cols-1 gap-3.5 lg:grid-cols-2">
      <CatalogOrderCard
        v-for="order in orders"
        :key="order.id"
        :order="order"
        :busy="isMutating"
        @confirm="handleConfirm"
        @ready="handleReady"
        @charge-pos="handleChargeInPos"
        @cancel="openCancelModal"
      />
    </div>

    <CatalogSettingsModal ref="catalogSettingsRef" />

    <ModalBase
      :is-open="Boolean(orderToCancel)"
      title="Cancelar pedido"
      :subtitle="orderToCancel ? `Pedido ${orderToCancel.order_code} · ${orderToCancel.customer_name}` : ''"
      variant="danger"
      size="sm"
      confirm-text="Cancelar pedido"
      :is-loading="cancelMutation.isPending.value"
      @close="orderToCancel = null"
      @cancel="orderToCancel = null"
      @confirm="confirmCancel"
    >
      <div class="space-y-3">
        <p class="text-xs text-text-secondary">
          <template v-if="orderToCancel?.stock_reserved">
            El stock apartado de este pedido se liberará automáticamente para volver a venderse.
          </template>
          <template v-else>
            El pedido quedará marcado como cancelado.
          </template>
        </p>
        <input
          v-model="cancelReason"
          type="text"
          placeholder="Motivo de cancelación (opcional)"
          class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm text-text outline-none focus:border-primary"
        />
      </div>
    </ModalBase>
  </div>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue'
import { useRouter } from 'vue-router'
import { NavOrdersIcon } from '../components/layout/navIcons'
import { useBusinessStore } from '../store/business'
import { useNotification } from '../composables/common/useNotification'
import { useCatalogOrders, usePendingCatalogOrdersCount } from '../composables/catalog/useCatalogOrders'
import type { CatalogOrderRecord } from '../services/catalogService'
import CatalogOrderCard from '../components/catalog/CatalogOrderCard.vue'
import CatalogSettingsModal from '../components/catalog/CatalogSettingsModal.vue'
import { ModalBase } from '../components/common'

const router = useRouter()
const businessStore = useBusinessStore()
const { success, error: showError } = useNotification()

const activeStatus = ref('pending')
const search = ref('')
const catalogSettingsRef = ref<InstanceType<typeof CatalogSettingsModal> | null>(null)
const orderToCancel = ref<CatalogOrderRecord | null>(null)
const cancelReason = ref('')

const { pendingCount } = usePendingCatalogOrdersCount()
const { orders, isLoading, confirmMutation, readyMutation, cancelMutation } = useCatalogOrders(activeStatus, search)

const isMutating = computed(() =>
  confirmMutation.isPending.value || readyMutation.isPending.value || cancelMutation.isPending.value,
)

const statusTabs = [
  { label: 'Pendientes', value: 'pending' },
  { label: 'Confirmados', value: 'confirmed' },
  { label: 'Listos', value: 'ready' },
  { label: 'Cobrados', value: 'completed' },
  { label: 'Cancelados', value: 'cancelled' },
  { label: 'Todos', value: 'all' },
]

const copyPublicLink = async () => {
  const slug = businessStore.business?.slug || ''
  const branchId = businessStore.currentBranchId
  const base = `${window.location.origin}/catalogo/${slug}`
  const url = businessStore.isMultiBranch && branchId ? `${base}?sucursal=${branchId}` : base
  try {
    await navigator.clipboard.writeText(url)
    success('Link del catálogo copiado')
  } catch {
    showError('No se pudo copiar el link')
  }
}

const handleConfirm = (order: CatalogOrderRecord) => {
  confirmMutation.mutate(order.id)
}

const handleReady = (order: CatalogOrderRecord) => {
  readyMutation.mutate(order.id)
}

const handleChargeInPos = (order: CatalogOrderRecord) => {
  router.push({ path: '/admin/pos', query: { order: order.id } })
}

const openCancelModal = (order: CatalogOrderRecord) => {
  orderToCancel.value = order
  cancelReason.value = ''
}

const confirmCancel = async () => {
  if (!orderToCancel.value) return
  await cancelMutation.mutateAsync({ orderId: orderToCancel.value.id, reason: cancelReason.value.trim() || null })
  orderToCancel.value = null
  cancelReason.value = ''
}
</script>
