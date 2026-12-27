<template>
  <div ref="rootRef" class="relative">
    <button
      type="button"
      class="flex items-center gap-1.5 rounded-md border border-border bg-surface px-2.5 py-2 text-xs font-semibold text-text-secondary transition-theme hover:bg-bg-secondary hover:text-text"
      title="Cargar pedido del catálogo online"
      @click="open = !open"
    >
      <NavOrdersIcon class="h-4 w-4 text-primary" />
      <span class="hidden sm:inline">Pedidos</span>
      <span
        v-if="activeOrders.length > 0"
        class="rounded bg-warning-light px-1.5 py-0.5 text-[10px] font-semibold text-warning tabular-nums"
      >
        {{ activeOrders.length }}
      </span>
    </button>

    <div
      v-if="open"
      class="fixed left-2 right-2 top-20 z-50 rounded-lg border border-border bg-surface shadow-lg sm:absolute sm:left-auto sm:right-0 sm:top-full sm:mt-2 sm:w-80"
    >
      <div class="flex items-center justify-between border-b border-border px-3.5 py-2.5">
        <span class="text-xs font-bold uppercase tracking-wider text-text-muted">Pedidos por cobrar</span>
        <router-link
          to="/admin/pedidos"
          class="text-xs font-semibold text-primary hover:underline"
          @click="open = false"
        >
          Ver todos
        </router-link>
      </div>

      <div class="max-h-80 overflow-y-auto divide-y divide-border-subtle">
        <div v-if="isLoading" class="p-4 text-center text-xs text-text-muted">Cargando pedidos...</div>
        <div v-else-if="activeOrders.length === 0" class="p-5 text-center text-xs text-text-muted">
          No hay pedidos online pendientes de cobro.
        </div>
        <button
          v-for="order in activeOrders"
          :key="order.id"
          type="button"
          class="flex w-full items-start justify-between gap-2 px-3.5 py-3 text-left transition-colors hover:bg-bg-secondary/60"
          @click="selectOrder(order)"
        >
          <div class="min-w-0 flex-1">
            <div class="flex items-center gap-1.5">
              <span class="font-mono text-xs font-bold text-text">{{ order.order_code }}</span>
              <span class="rounded bg-[var(--color-nav-active)] px-1.5 py-0.5 text-[10px] font-semibold text-[var(--color-nav-active-text)]">
                {{ statusLabel(order.status) }}
              </span>
            </div>
            <p class="mt-0.5 truncate text-xs font-medium text-text">{{ order.customer_name }}</p>
            <p class="text-[11px] text-text-muted">
              {{ order.items.length }} {{ order.items.length === 1 ? 'producto' : 'productos' }}
            </p>
          </div>
          <span class="shrink-0 text-xs font-bold tabular-nums text-text">
            ${{ Number(order.total_amount).toFixed(2) }}
          </span>
        </button>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { useQuery } from '@tanstack/vue-query'
import { NavOrdersIcon } from '../layout/navIcons'
import { useAuthStore } from '../../store/auth'
import { useBusinessStore } from '../../store/business'
import { listCatalogOrders, type CatalogOrderRecord } from '../../services/catalogService'

const emit = defineEmits<{
  select: [order: CatalogOrderRecord]
}>()

const authStore = useAuthStore()
const businessStore = useBusinessStore()
const open = ref(false)
const rootRef = ref<HTMLElement | null>(null)

const { data, isLoading } = useQuery({
  queryKey: computed(() => ['catalog-orders', authStore.businessId, businessStore.currentBranchId, 'pos-active']),
  queryFn: () => listCatalogOrders({ branchId: businessStore.currentBranchId, status: 'all' }),
  enabled: computed(() => Boolean(authStore.businessId) && businessStore.hasCapability('commerce.catalog')),
  staleTime: 0,
})

const activeOrders = computed(() =>
  (data.value ?? []).filter(o => o.status === 'pending' || o.status === 'confirmed' || o.status === 'ready'),
)

const statusLabel = (s: string) =>
  s === 'pending' ? 'Pendiente' : s === 'confirmed' ? 'Confirmado' : 'Listo'

const selectOrder = (order: CatalogOrderRecord) => {
  open.value = false
  emit('select', order)
}

const onDocClick = (e: MouseEvent) => {
  if (rootRef.value && !rootRef.value.contains(e.target as Node)) {
    open.value = false
  }
}
onMounted(() => document.addEventListener('click', onDocClick))
onBeforeUnmount(() => document.removeEventListener('click', onDocClick))
</script>
