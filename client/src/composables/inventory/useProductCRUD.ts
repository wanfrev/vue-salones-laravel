import { ref, computed } from 'vue'
import { useCrud } from '../empleados/useCrud'
import { useAuth } from '../common/useAuth'
import { useCurrency } from '../common/useCurrency'
import { useBusinessStore } from '../../store/business'
import { listProductos, productosKeys, saveProducto, deleteProducto, deleteProductoPermanently, bulkUpdateCatalogVisibility } from '../../services/productosService'
import { useNotification } from '../common/useNotification'
import { posKeys } from '../../services/posService'
import type { Producto, ProductoFormData } from '../../types/producto'

export function useProductCRUD() {
  const { authStore } = useAuth()
  const { formatUSD, formatVESInline } = useCurrency()
  const businessStore = useBusinessStore()
  const businessId = computed(() => authStore.businessId)
  const branchId = computed(() => businessStore.currentBranchId)

  const productoModalRef = ref<{ open: (data?: any) => void; close: () => void } | null>(null)

  const crud = useCrud<Producto, ProductoFormData>({
    businessId,
    branchId,
    queryKey: (id, brId) => productosKeys.all(id, brId),
    queryFn: (id, brId) => listProductos(id, brId),
    saveFn: (id, data, brId) => saveProducto(id, data, brId),
    deleteFn: (id) => deleteProducto(id),
    entityName: 'Producto',
    modalRef: productoModalRef,
    extraInvalidations: [
      (id, brId) => ['inventario', id, brId],
      (id, brId) => posKeys.products(id, brId),
    ],
  })

  const inventoryStats = computed(() => {
    let activos = 0
    let bajo = 0
    let valor = 0
    const cats = new Set<string>()
    for (const p of crud.items.value) {
      if (p.categoryName) cats.add(p.categoryName)
      if (p.status === 'Activo') {
        activos++
        if (p.stockTotal <= p.reorderPoint) bajo++
      }
      valor += p.unitCost * p.stockTotal
    }
    return { activos, categorias: cats.size, bajo, valor }
  })

  const totalProductos = computed(() => inventoryStats.value.activos)
  const totalCategorias = computed(() => inventoryStats.value.categorias)
  const stockBajo = computed(() => inventoryStats.value.bajo)
  const valorUSD = computed(() => formatUSD(inventoryStats.value.valor))
  const valorVES = computed(() => formatVESInline(inventoryStats.value.valor))

  const searchQuery = ref('')
  const activeTab = ref('todos')

  const indexedProducts = computed(() =>
    crud.items.value.map(item => ({
      item,
      nameLower: item.name.toLowerCase(),
      skuLower: item.sku ? item.sku.toLowerCase() : '',
    }))
  )

  const filteredProductos = computed(() => {
    const q = searchQuery.value.trim().toLowerCase()
    const tab = activeTab.value
    const result: Producto[] = []
    for (const entry of indexedProducts.value) {
      const p = entry.item
      if (tab === 'activos' && p.status !== 'Activo') continue
      if (tab === 'inactivos' && p.status !== 'Inactivo') continue
      if (tab === 'catalogo' && !(p.status === 'Activo' && p.isSellable && p.showInPublicCatalog)) continue
      if (q && !entry.nameLower.includes(q) && !(entry.skuLower && entry.skuLower.includes(q))) continue
      result.push(p)
    }
    return result
  })

  const togglingCatalogIds = ref<Set<string>>(new Set())
  const toggleCatalogVisibility = async (producto: Producto) => {
    if (togglingCatalogIds.value.has(producto.id)) return
    const next = new Set(togglingCatalogIds.value)
    next.add(producto.id)
    togglingCatalogIds.value = next
    const targetVisible = !producto.showInPublicCatalog
    try {
      await bulkUpdateCatalogVisibility([producto.id], targetVisible)
      await crud.invalidateAll()
      useNotification().success(
        targetVisible ? `"${producto.name}" visible en catálogo público` : `"${producto.name}" oculto del catálogo público`,
      )
    } catch (err: any) {
      useNotification().error(err?.message ?? 'No se pudo actualizar visibilidad en catálogo')
    } finally {
      const done = new Set(togglingCatalogIds.value)
      done.delete(producto.id)
      togglingCatalogIds.value = done
    }
  }

  const isDeleteModalOpen = ref(false)
  const productoToDelete = ref<Producto | null>(null)

  const openDeleteModal = (producto: Producto) => {
    productoToDelete.value = producto
    isDeleteModalOpen.value = true
  }

  const closeDeleteModal = () => {
    isDeleteModalOpen.value = false
    productoToDelete.value = null
  }

  const confirmDelete = async () => {
    if (!productoToDelete.value) return
    await crud.deleteMutation!.mutateAsync(productoToDelete.value.id)
    productoToDelete.value = null
    isDeleteModalOpen.value = false
  }

  const isPermanentDeleteModalOpen = ref(false)
  const productoToDeletePermanently = ref<Producto | null>(null)
  const isPermanentDeleting = ref(false)

  const openPermanentDeleteModal = (producto: Producto) => {
    productoToDeletePermanently.value = producto
    isPermanentDeleteModalOpen.value = true
  }

  const closePermanentDeleteModal = () => {
    isPermanentDeleteModalOpen.value = false
    productoToDeletePermanently.value = null
  }

  const confirmPermanentDelete = async () => {
    if (!productoToDeletePermanently.value) return
    isPermanentDeleting.value = true
    try {
      await deleteProductoPermanently(productoToDeletePermanently.value.id)
      productoToDeletePermanently.value = null
      isPermanentDeleteModalOpen.value = false
      await crud.invalidateAll()
    } finally {
      isPermanentDeleting.value = false
    }
  }

  return {
    productoModalRef,
    productos: crud.items,
    isLoading: crud.isLoading,
    saveProductoMutation: crud.saveMutation,
    deleteMutation: crud.deleteMutation,
    handleSaveProducto: crud.handleSave,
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
    formatUSD,
    formatVESInline,
  }
}
