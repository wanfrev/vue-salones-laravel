<template>
  <FeatureGate feature="inventario">
  <header class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <div class="flex min-w-0 items-center gap-2">
      <NavInventoryIcon class="h-4 w-4 shrink-0 text-primary" />
      <h1 class="truncate text-xl font-bold tracking-tight text-text sm:text-2xl">Inventario</h1>
    </div>
    <div class="flex flex-wrap gap-2">
      <button
        v-if="!disableInventoryEdit && hasCatalog"
        @click="catalogSettingsModalRef?.open()"
        class="flex flex-1 items-center justify-center gap-2 rounded-md border border-border bg-surface px-3 py-2 text-sm font-semibold text-text transition-theme hover:bg-bg-secondary sm:flex-none sm:px-3.5"
        title="Configurar catálogo público y copiar link"
      >
        <svg class="h-4 w-4 text-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
          <path stroke-linecap="round" stroke-linejoin="round" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1" />
        </svg>
        <span>Catálogo online</span>
      </button>
      <button
        v-if="!disableInventoryEdit && isTienda"
        @click="safeOpenSettingsModal()"
        class="flex items-center justify-center rounded-md border border-border bg-surface p-2 text-text transition-theme hover:bg-bg-secondary"
        title="Configuración de Inventario"
        aria-label="Configuración de Inventario"
      >
        <SettingsIcon class="h-5 w-5" />
      </button>
      <button
        v-if="canAddPurchaseInvoice"
        @click="historyModalRef?.open()"
        class="flex flex-1 items-center justify-center gap-2 rounded-md border border-border bg-surface px-3 py-2 text-sm font-semibold text-text transition-theme hover:bg-bg-secondary sm:flex-none sm:px-3.5"
      >
        <ClipboardIcon class="h-4 w-4" />
        <span>Historial de facturas</span>
      </button>
      <button
        v-if="canAddPurchaseInvoice"
        @click="purchaseInvoiceModalRef?.open()"
        class="flex items-center gap-2 flex-1 justify-center rounded-md border border-border bg-surface px-3 py-2 text-sm font-semibold text-text transition-theme hover:bg-bg-secondary sm:flex-none sm:px-3.5"
      >
        <BillListIcon class="h-4 w-4" />
        <span>Agregar factura</span>
      </button>
      <button
        v-if="!disableInventoryEdit"
        @click="safeOpenProductModal()"
        class="flex flex-1 items-center justify-center gap-2 rounded-md bg-primary px-3.5 py-2 sm:flex-none text-sm font-semibold text-text-inverse transition-theme hover:bg-primary-hover"
      >
        <AddCircleIcon class="h-4 w-4" />
        <span>Nuevo producto</span>
      </button>
    </div>
  </header>

  <section class="mb-5 overflow-hidden rounded-lg border border-border bg-surface">
    <ProductStats
      :total-productos="totalProductos"
      :total-categorias="totalCategorias"
      :stock-bajo="stockBajo"
      :valor-u-s-d="valorUSD"
      :valor-v-e-s="valorVES"
    />

    <InventoryToolbar
      v-model:active-tab="activeTab"
      :tabs="tabs"
      :search="searchValue"
      :placeholder="searchPlaceholder"
      @update:search="onSearch"
    />

    <ProductSalesHistory v-if="activeTab === 'ventas'" :search="salesSearch" />
    <InventoryMovements v-else-if="activeTab === 'movimientos'" :search="movementSearch" />
    <template v-else>
      <div v-if="isLoading && productos.length === 0" class="divide-y divide-border-subtle" aria-busy="true">
        <div v-for="i in 6" :key="i" class="flex items-center justify-between gap-4 px-4 py-3.5">
          <div class="min-w-0 flex-1 space-y-1.5">
            <div class="h-3.5 w-44 animate-pulse rounded bg-bg-secondary" />
            <div class="h-2.5 w-24 animate-pulse rounded bg-bg-secondary" />
          </div>
          <div class="h-3.5 w-16 animate-pulse rounded bg-bg-secondary" />
          <div class="h-3.5 w-16 animate-pulse rounded bg-bg-secondary" />
          <div class="h-3.5 w-12 animate-pulse rounded bg-bg-secondary" />
        </div>
      </div>
      <ProductList
        v-else
        :products="paginatedProductos"
        :readonly="disableInventoryEdit"
        :show-transfer="canTransferStock"
        :show-catalog-controls="hasCatalog"
        :toggling-catalog-ids="togglingCatalogIds"
        @edit="safeOpenProductModal"
        @adjust="safeOpenAdjustModal"
        @deactivate="safeOpenDeleteModal"
        @delete="safeOpenPermanentDeleteModal"
        @variants="safeOpenVariantsModal"
        @transfer="safeOpenTransferModal"
        @toggle-catalog="toggleCatalogVisibility"
      />
      <ListPagination
        v-if="!isLoading && filteredProductos.length > 0"
        :current-page="currentPage"
        :total-pages="totalPages"
        :page-numbers="pageNumbers"
        :has-next="hasNextPage"
        :has-previous="hasPreviousPage"
        :start="paginationStart"
        :end="paginationEnd"
        :total="filteredProductos.length"
        @goto="goToPage"
        @next="nextPage"
        @previous="previousPage"
      />
    </template>
  </section>

  <ProductoFormModal
    ref="productoModalRef"
    :is-saving="saveProductoMutation.isPending.value"
    @save="handleSaveProducto"
  />

  <ProductStockAdjustModal
    :is-open="adjustModalOpen"
    :producto="adjustProduct"
    :is-loading="adjustMutation.isPending.value"
    v-model:quantity="adjustQuantity"
    v-model:notes="adjustNotes"
    @close="closeAdjustModal"
    @confirm="confirmAdjust"
  />

  <ModalBase
    :is-open="isDeleteModalOpen"
    title="Desactivar producto"
    subtitle="Esta acción no se puede deshacer"
    icon="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"
    variant="danger"
    size="sm"
    confirm-text="Desactivar"
    :is-loading="deleteMutation?.isPending.value"
    @close="closeDeleteModal"
    @confirm="confirmDelete"
    @cancel="closeDeleteModal"
  >
    <p class="text-sm text-text-secondary">
      ¿Estás seguro de que deseas desactivar <strong>{{ productoToDelete?.name }}</strong>?
      El producto dejará de estar disponible en el inventario.
    </p>
  </ModalBase>

  <ModalBase
    :is-open="isPermanentDeleteModalOpen"
    title="Eliminar producto"
    subtitle="Esta acción es irreversible"
    icon="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"
    variant="danger"
    size="sm"
    confirm-text="Eliminar"
    :is-loading="isPermanentDeleting"
    @close="closePermanentDeleteModal"
    @confirm="confirmPermanentDelete"
    @cancel="closePermanentDeleteModal"
  >
    <div class="space-y-3 text-sm">
      <p class="text-text-secondary">
        ¿Estás seguro de que deseas eliminar permanentemente <strong>{{ productoToDeletePermanently?.name }}</strong>?
      </p>
      <div class="rounded-lg border border-danger/30 bg-danger/5 p-3 text-danger">
        <p class="font-medium">⚠️ Esta acción eliminará el producto junto con:</p>
        <ul class="mt-1 list-inside list-disc space-y-0.5 text-xs">
          <li>Stock y movimientos de inventario</li>
          <li>Referencias en citas y ventas pasadas</li>
        </ul>
      </div>
    </div>
  </ModalBase>

  <InventorySettingsModal ref="settingsModalRef" />
  <CatalogSettingsModal v-if="hasCatalog" ref="catalogSettingsModalRef" />
  <PurchaseInvoiceModal ref="purchaseInvoiceModalRef" />
  <PurchaseInvoiceHistoryModal ref="historyModalRef" />
  <VariantesManagerModal ref="variantsModalRef" />

  <TransferStockModal
    :is-open="transferModalOpen"
    :product="transferProduct"
    :is-loading="transferMutation.isPending.value"
    v-model:from-branch-id="transferFromBranchId"
    v-model:to-branch-id="transferToBranchId"
    v-model:quantity="transferQuantity"
    v-model:notes="transferNotes"
    @close="closeTransferModal"
    @confirm="confirmTransfer"
  />
  </FeatureGate>
</template>

<script setup lang="ts">
import { ref, computed, watch } from 'vue'
import { useQueryClient } from '@tanstack/vue-query'
import { useAuth } from '../composables/common/useAuth'
import { useBusinessStore } from '../store/business'
import { useProductCRUD } from '../composables/inventory/useProductCRUD'
import { useProductStockAdjust } from '../composables/inventory/useProductStockAdjust'
import { useInventoryTransfer } from '../composables/inventory/useInventoryTransfer'
import ProductStats from '../components/productos/ProductStats.vue'
import ProductoFormModal from '../components/modals/ProductoFormModal.vue'
import ProductStockAdjustModal from '../components/productos/ProductStockAdjustModal.vue'
import ProductList from '../components/productos/ProductList.vue'
import InventoryMovements from '../components/productos/InventoryMovements.vue'
import ProductSalesHistory from '../components/productos/ProductSalesHistory.vue'
import InventoryToolbar from '../components/productos/InventoryToolbar.vue'
import InventorySettingsModal from '../components/productos/InventorySettingsModal.vue'
import CatalogSettingsModal from '../components/catalog/CatalogSettingsModal.vue'
import PurchaseInvoiceModal from '../components/productos/PurchaseInvoiceModal.vue'
import PurchaseInvoiceHistoryModal from '../components/productos/PurchaseInvoiceHistoryModal.vue'
import VariantesManagerModal from '../components/modals/VariantesManagerModal.vue'
import TransferStockModal from '../components/inventory/TransferStockModal.vue'
import { ModalBase, FeatureGate } from '../components/common'
import ListPagination from '../components/common/ListPagination.vue'
import { usePagination } from '../composables/common/usePagination'
import { AddCircleIcon, SettingsIcon, BillListIcon, ClipboardIcon } from '@solar-icons/vue/linear'
import { NavInventoryIcon } from '../components/layout/navIcons'
import { hasRetailModule } from '../config/niches'

const { authStore } = useAuth()
const businessStore = useBusinessStore()
const disableInventoryEdit = computed(() => authStore.disableInventoryEdit)
const canAddPurchaseInvoice = computed(() => authStore.canAddPurchaseInvoice)
const isTienda = computed(() => hasRetailModule(businessStore.business?.niche_type || '', businessStore.features))
const hasCatalog = computed(() => businessStore.hasCapability('commerce.catalog'))
const canTransferStock = computed(() => businessStore.isMultiBranch && businessStore.branches.length > 1)

const settingsModalRef = ref<InstanceType<typeof InventorySettingsModal> | null>(null)
const catalogSettingsModalRef = ref<InstanceType<typeof CatalogSettingsModal> | null>(null)
const purchaseInvoiceModalRef = ref<InstanceType<typeof PurchaseInvoiceModal> | null>(null)
const historyModalRef = ref<InstanceType<typeof PurchaseInvoiceHistoryModal> | null>(null)
const variantsModalRef = ref<InstanceType<typeof VariantesManagerModal> | null>(null)

const safeOpenSettingsModal = () => {
  if (disableInventoryEdit.value) return
  settingsModalRef.value?.open()
}

const safeOpenProductModal = (producto?: any) => {
  if (disableInventoryEdit.value) return
  productoModalRef.value?.open(producto)
}

const safeOpenAdjustModal = (producto: any) => {
  if (disableInventoryEdit.value) return
  openAdjustModal(producto)
}

const safeOpenDeleteModal = (producto: any) => {
  if (disableInventoryEdit.value) return
  openDeleteModal(producto)
}

const safeOpenPermanentDeleteModal = (producto: any) => {
  if (disableInventoryEdit.value) return
  openPermanentDeleteModal(producto)
}

const safeOpenVariantsModal = (producto: any) => {
  if (disableInventoryEdit.value) return
  variantsModalRef.value?.open(producto)
}

const safeOpenTransferModal = (producto: any) => {
  if (disableInventoryEdit.value) return
  openTransferModal(producto)
}

const {
  productoModalRef,
  productos,
  isLoading,
  saveProductoMutation,
  deleteMutation,
  handleSaveProducto,
  totalProductos,
  totalCategorias,
  stockBajo,
  valorUSD,
  valorVES,
  searchQuery,
  activeTab,
  filteredProductos,
  isDeleteModalOpen,
  productoToDelete,
  openDeleteModal,
  closeDeleteModal,
  confirmDelete,
  isPermanentDeleteModalOpen,
  productoToDeletePermanently,
  isPermanentDeleting,
  openPermanentDeleteModal,
  closePermanentDeleteModal,
  confirmPermanentDelete,
  toggleCatalogVisibility,
  togglingCatalogIds,
} = useProductCRUD()

const {
  adjustModalOpen,
  adjustProduct,
  adjustQuantity,
  adjustNotes,
  adjustMutation,
  openAdjustModal,
  closeAdjustModal,
  confirmAdjust,
} = useProductStockAdjust()

const {
  transferModalOpen,
  transferProduct,
  transferFromBranchId,
  transferToBranchId,
  transferQuantity,
  transferNotes,
  transferMutation,
  openTransferModal,
  closeTransferModal,
  confirmTransfer,
} = useInventoryTransfer()

const movementSearch = ref('')

const {
  currentPage,
  totalPages,
  paginatedData: paginatedProductos,
  paginationStart,
  paginationEnd,
  hasNextPage,
  hasPreviousPage,
  goToPage,
  nextPage,
  previousPage,
  pageNumbers,
} = usePagination({ data: filteredProductos, pageSize: 50 })

watch([searchQuery, activeTab], () => goToPage(1))

// Cada vista conserva su propia búsqueda (productos / movimientos), como siempre.
const onSearch = (value: string) => {
  if (activeTab.value === 'ventas') salesSearch.value = value
  else if (activeTab.value !== 'movimientos') searchQuery.value = value
  else movementSearch.value = value
}

// Historial de compras por producto: su buscador (producto, variante o SKU) es aparte del de la lista.
const salesSearch = ref('')

const searchValue = computed(() =>
  activeTab.value === 'ventas' ? salesSearch.value : activeTab.value === 'movimientos' ? movementSearch.value : searchQuery.value)
const searchPlaceholder = computed(() =>
  activeTab.value === 'ventas' ? 'Buscar producto vendido (ej. tinte, shampoo)...'
    : activeTab.value === 'movimientos' ? 'Buscar producto, nota, persona o quien lo registró...'
      : 'Buscar producto por nombre o SKU...')

const tabs = computed(() => [
  { label: 'Todos', value: 'todos' },
  { label: 'Activos', value: 'activos' },
  ...(hasCatalog.value ? [{ label: 'En catálogo', value: 'catalogo' }] : []),
  { label: 'Inactivos', value: 'inactivos' },
  { label: 'Movimientos', value: 'movimientos' },
  { label: 'Ventas', value: 'ventas' },
])
</script>
