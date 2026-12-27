<template>
  <div class="space-y-4">
    <header class="flex flex-wrap items-center justify-between gap-3">
      <div class="min-w-0">
        <div class="flex items-center gap-2">
          <NavDocumentIcon class="h-4 w-4 shrink-0 text-primary" />
          <h1 class="truncate text-xl font-bold tracking-tight text-text sm:text-2xl">Requerimientos</h1>
        </div>
        <p class="mt-0.5 text-sm text-text-muted">
          Gestiona los productos faltantes o fallas en el inventario.
        </p>
      </div>
      <button
        @click="openModal()"
        class="flex shrink-0 items-center gap-2 rounded-md bg-primary px-3.5 py-2 text-sm font-semibold text-text-inverse transition-theme hover:bg-primary-hover focus:outline-none focus:ring-2 focus:ring-primary/40"
      >
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
        </svg>
        Nuevo Requerimiento
      </button>
    </header>

    <section class="overflow-hidden rounded-lg border border-border bg-surface">
      <!-- Filters -->
      <div class="scroll-thin flex gap-1 overflow-x-auto overflow-y-hidden border-b border-border-subtle px-2 sm:px-3" role="tablist" aria-label="Filtrar requerimientos">
        <button
          v-for="f in ['all', 'pending', 'purchased', 'cancelled']"
          :key="f"
          type="button"
          role="tab"
          :aria-selected="filter === f"
          @click="filter = f"
          class="relative shrink-0 whitespace-nowrap px-3 py-2.5 text-sm font-medium transition-colors"
          :class="filter === f ? 'text-primary font-semibold' : 'text-text-secondary hover:text-text'"
        >
          {{ filterLabel(f) }}
          <span v-if="filter === f" class="absolute inset-x-2 bottom-0 h-0.5 rounded-full bg-primary" />
        </button>
      </div>

      <!-- Content -->
      <div v-if="requirementsQuery.isLoading.value" class="divide-y divide-border-subtle" aria-busy="true">
        <div v-for="i in 5" :key="i" class="flex items-center gap-4 px-4 py-4">
          <div class="h-3 w-36 animate-pulse rounded bg-bg-secondary" />
          <div class="h-3 w-20 animate-pulse rounded bg-bg-secondary" />
          <div class="h-3 w-16 animate-pulse rounded bg-bg-secondary" />
        </div>
      </div>
      <div v-else-if="requirementsQuery.isError.value" class="py-12 text-center text-sm text-danger">
        <p>Error al cargar los requerimientos.</p>
      </div>
      <div v-else-if="filteredRequirements.length === 0" class="py-14 text-center text-text-muted">
        <NavDocumentIcon class="mx-auto mb-3 h-8 w-8 text-text-muted/60" />
        <p class="text-sm font-medium text-text">No hay requerimientos registrados.</p>
      </div>

      <div v-else class="overflow-x-auto">
        <table class="min-w-full divide-y divide-border-subtle">
          <thead class="bg-bg-secondary/40">
            <tr>
              <th class="px-4 py-2.5 text-left text-[11px] font-bold uppercase tracking-wider text-text-muted">Producto</th>
              <th class="px-4 py-2.5 text-left text-[11px] font-bold uppercase tracking-wider text-text-muted">Cantidad / Marcas</th>
              <th class="px-4 py-2.5 text-left text-[11px] font-bold uppercase tracking-wider text-text-muted">Precio Guía</th>
              <th class="px-4 py-2.5 text-left text-[11px] font-bold uppercase tracking-wider text-text-muted">Estado</th>
              <th class="px-4 py-2.5 text-left text-[11px] font-bold uppercase tracking-wider text-text-muted">Creado por</th>
              <th class="px-4 py-2.5 text-right text-[11px] font-bold uppercase tracking-wider text-text-muted">Acciones</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-border-subtle bg-surface">
          <tr v-for="req in paginatedRequirements" :key="req.id" class="transition-colors hover:bg-bg-secondary/50">
            <td class="px-4 py-3">
              <p class="font-medium text-text">{{ req.name }}</p>
              <p class="text-xs text-text-muted">{{ formatDate(req.created_at) }}</p>
            </td>
            <td class="px-4 py-3 text-sm">
              <p class="text-text"><span class="font-medium text-text-secondary">Cant:</span> {{ req.recommended_quantity }}</p>
              <p v-if="req.recommended_brands" class="text-xs text-text-muted mt-0.5"><span class="font-medium">Marcas:</span> {{ req.recommended_brands }}</p>
            </td>
            <td class="px-4 py-3 text-sm text-text">
              {{ req.guide_price ? formatCurrency(req.guide_price) : '-' }}
            </td>
            <td class="px-4 py-3">
              <span class="inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium" :class="statusColor(req.status)">
                {{ statusLabel(req.status) }}
              </span>
            </td>
            <td class="px-4 py-3 text-sm text-text-muted">
              {{ req.creator ? req.creator.full_name : '-' }}
            </td>
            <td class="px-4 py-3 text-right">
              <div class="flex items-center justify-end gap-2">
                <button
                  v-if="req.status === 'pending'"
                  @click="updateStatus(req.id, 'purchased')"
                  class="rounded-md p-1.5 text-success hover:bg-success/10 transition-theme"
                  title="Marcar como comprado"
                >
                  <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                  </svg>
                </button>
                <button
                  @click="openModal(req)"
                  class="rounded-md p-1.5 text-text-muted hover:bg-bg-secondary hover:text-text transition-theme"
                  title="Editar"
                >
                  <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                  </svg>
                </button>
                <button
                  @click="handleDelete(req.id)"
                  class="rounded-md p-1.5 text-danger hover:bg-danger/10 transition-theme"
                  title="Eliminar"
                >
                  <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                  </svg>
                </button>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
      </div>
    </section>

    <!-- Pagination -->
    <div v-if="filteredRequirements.length > 0" class="flex items-center justify-between rounded-lg border border-border bg-surface px-3 sm:px-4 py-2.5">
      <div class="text-xs sm:text-sm text-text-muted">
        {{ paginationStart }}-{{ paginationEnd }} de {{ filteredRequirements.length }}
      </div>
      <div class="hidden sm:flex gap-1">
        <button
          @click="previousPage"
          :disabled="!hasPreviousPage"
          class="rounded-md px-2.5 py-1.5 text-sm font-medium transition-theme"
          :class="hasPreviousPage ? 'text-text-secondary hover:bg-bg-secondary' : 'text-text-muted cursor-not-allowed opacity-40'"
        >
          Anterior
        </button>
        <button
          v-for="page in pageNumbers"
          :key="page"
          @click="page === '...' ? null : goToPage(page as number)"
          :disabled="page === '...'"
          class="rounded-md px-2.5 py-1.5 text-sm font-medium transition-theme"
          :class="page === currentPage ? 'bg-primary text-text-inverse' : 'text-text-secondary hover:bg-bg-secondary disabled:cursor-default'"
        >
          {{ page }}
        </button>
        <button
          @click="nextPage"
          :disabled="!hasNextPage"
          class="rounded-md px-2.5 py-1.5 text-sm font-medium transition-theme"
          :class="hasNextPage ? 'text-text-secondary hover:bg-bg-secondary' : 'text-text-muted cursor-not-allowed opacity-40'"
        >
          Siguiente
        </button>
      </div>
      <div class="flex sm:hidden items-center gap-1">
        <button
          @click="previousPage"
          :disabled="!hasPreviousPage"
          class="rounded-md p-1.5 transition-theme"
          :class="hasPreviousPage ? 'text-text-secondary hover:bg-bg-secondary' : 'text-text-muted cursor-not-allowed opacity-40'"
        >
          <ArrowLeftIcon class="h-4 w-4" />
        </button>
        <span class="text-xs font-medium text-text px-1">{{ currentPage }} / {{ totalPages }}</span>
        <button
          @click="nextPage"
          :disabled="!hasNextPage"
          class="rounded-md p-1.5 transition-theme"
          :class="hasNextPage ? 'text-text-secondary hover:bg-bg-secondary' : 'text-text-muted cursor-not-allowed opacity-40'"
        >
          <ArrowRightIcon class="h-4 w-4" />
        </button>
      </div>
    </div>

    <RequirementFormModal />
  </div>
</template>

<script setup lang="ts">
import { ref, computed, watch } from 'vue'
import { useModal } from '../composables/common/useModal'
import { useRequirements } from '../composables/inventory/useRequirements'
import { usePagination } from '../composables/common/usePagination'
import { useBusinessStore } from '../store/business'
import type { Requirement } from '../types/database'
import RequirementFormModal from '../components/inventory/RequirementFormModal.vue'
import { ArrowLeftIcon, ArrowRightIcon } from '@solar-icons/vue/linear'
import { NavDocumentIcon } from '../components/layout/navIcons'

const { requirementsQuery, updateRequirementStatus, deleteRequirement } = useRequirements()
const businessStore = useBusinessStore()

const filter = ref('all')

const filteredRequirements = computed(() => {
  const all = requirementsQuery.data.value || []
  if (filter.value === 'all') return all
  return all.filter((r: Requirement) => r.status === filter.value)
})

const {
  currentPage,
  totalPages,
  paginatedData: paginatedRequirements,
  paginationStart,
  paginationEnd,
  hasNextPage,
  hasPreviousPage,
  goToPage,
  nextPage,
  previousPage,
  pageNumbers,
} = usePagination({ data: filteredRequirements, pageSize: 15 })

watch(filter, () => goToPage(1))

const openModal = (requirement?: Requirement) => {
  useModal('requirement-form-modal').open({ requirement })
}

const updateStatus = async (id: string, status: Requirement['status']) => {
  await updateRequirementStatus.mutateAsync({ id, status })
}

const handleDelete = async (id: string) => {
  if (window.confirm('¿Estás seguro de eliminar este requerimiento?')) {
    await deleteRequirement.mutateAsync(id)
  }
}

const filterLabel = (f: string) => {
  const map: Record<string, string> = {
    all: 'Todos',
    pending: 'Pendientes',
    purchased: 'Comprados',
    cancelled: 'Cancelados'
  }
  return map[f] || f
}

const statusLabel = (s: string) => filterLabel(s)

const statusColor = (status: string) => {
  switch (status) {
    case 'pending': return 'bg-warning/20 text-warning border border-warning/30 font-semibold'
    case 'purchased': return 'bg-success/20 text-success border border-success/30 font-semibold'
    case 'cancelled': return 'bg-danger/20 text-danger border border-danger/30 font-semibold'
    default: return 'bg-bg-secondary text-text border border-border font-semibold'
  }
}

const formatDate = (dateString: string) => {
  return new Date(dateString).toLocaleDateString()
}

const formatCurrency = (amount: number) => {
  return new Intl.NumberFormat('es-VE', { style: 'currency', currency: businessStore.business?.currency || 'USD' }).format(amount)
}
</script>
