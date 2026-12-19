import { computed, type Ref } from 'vue'
import { useMutation, useQuery, useQueryClient } from '@tanstack/vue-query'
import { useAuthStore } from '../../store/auth'
import { useBusinessStore } from '../../store/business'
import { useNotification } from '../common/useNotification'
import { translateError } from '../../lib/errors'
import {
  cancelCatalogOrder,
  confirmCatalogOrder,
  getPendingCatalogOrdersCount,
  listCatalogOrders,
  markCatalogOrderReady,
} from '../../services/catalogService'

export const catalogOrderKeys = {
  all: ['catalog-orders'] as const,
  list: (bizId?: string | null, branchId?: string | null, status?: string, search?: string) =>
    ['catalog-orders', bizId, branchId, status ?? 'all', search ?? ''] as const,
  pendingCount: (bizId?: string | null, branchId?: string | null) =>
    ['catalog-orders-pending-count', bizId, branchId] as const,
}

export function usePendingCatalogOrdersCount() {
  const authStore = useAuthStore()
  const businessStore = useBusinessStore()

  const enabled = computed(() =>
    Boolean(authStore.businessId) && businessStore.hasCapability('commerce.catalog'),
  )

  const query = useQuery({
    queryKey: computed(() => catalogOrderKeys.pendingCount(authStore.businessId, businessStore.currentBranchId)),
    queryFn: () => getPendingCatalogOrdersCount(businessStore.currentBranchId),
    enabled,
    staleTime: 0,
    refetchInterval: 45_000,
  })

  const pendingCount = computed(() => query.data.value?.count ?? 0)
  return { pendingCount, isLoading: query.isLoading }
}

export function useCatalogOrders(status: Ref<string>, search: Ref<string>) {
  const authStore = useAuthStore()
  const businessStore = useBusinessStore()
  const queryClient = useQueryClient()
  const { success, error: showError } = useNotification()

  const invalidateAll = async () => {
    await Promise.allSettled([
      queryClient.invalidateQueries({ queryKey: ['catalog-orders'], exact: false }),
      queryClient.invalidateQueries({ queryKey: ['catalog-orders-pending-count'], exact: false }),
      queryClient.invalidateQueries({ queryKey: ['inventario'], exact: false }),
      queryClient.invalidateQueries({ queryKey: ['productos'], exact: false }),
      queryClient.invalidateQueries({ queryKey: ['pos-products'], exact: false }),
    ])
  }

  const ordersQuery = useQuery({
    queryKey: computed(() =>
      catalogOrderKeys.list(authStore.businessId, businessStore.currentBranchId, status.value, search.value),
    ),
    queryFn: () =>
      listCatalogOrders({
        branchId: businessStore.currentBranchId,
        status: status.value,
        search: search.value,
      }),
    enabled: computed(() => Boolean(authStore.businessId) && businessStore.hasCapability('commerce.catalog')),
    staleTime: 0,
  })

  const confirmMutation = useMutation({
    mutationFn: (orderId: string) => confirmCatalogOrder(orderId),
    onSuccess: async (order) => {
      await invalidateAll()
      success(`Pedido ${order.order_code} confirmado y stock apartado`)
    },
    onError: (err) => {
      showError(translateError(err, 'No se pudo confirmar el pedido'))
    },
  })

  const readyMutation = useMutation({
    mutationFn: (orderId: string) => markCatalogOrderReady(orderId),
    onSuccess: async (order) => {
      await invalidateAll()
      success(`Pedido ${order.order_code} marcado como listo`)
    },
    onError: (err) => {
      showError(translateError(err, 'No se pudo actualizar el pedido'))
    },
  })

  const cancelMutation = useMutation({
    mutationFn: ({ orderId, reason }: { orderId: string; reason?: string | null }) =>
      cancelCatalogOrder(orderId, reason),
    onSuccess: async (order) => {
      await invalidateAll()
      success(`Pedido ${order.order_code} cancelado`)
    },
    onError: (err) => {
      showError(translateError(err, 'No se pudo cancelar el pedido'))
    },
  })

  const orders = computed(() => ordersQuery.data.value ?? [])

  return {
    orders,
    isLoading: ordersQuery.isLoading,
    isFetching: ordersQuery.isFetching,
    confirmMutation,
    readyMutation,
    cancelMutation,
  }
}
