<template>
  <aside class="flex min-w-0 flex-col border-b border-border-subtle bg-surface md:border-b-0 md:border-r">
    <!-- Top bar -->
    <div class="flex items-center justify-between gap-2 px-3.5 pt-3.5 pb-2.5">
      <div class="min-w-0">
        <h1 class="text-sm font-bold text-text">
          Negocios
          <span class="ml-1 text-xs font-medium tabular-nums text-text-muted">{{ counts.all }}</span>
        </h1>
      </div>
      <button
        type="button"
        class="inline-flex shrink-0 items-center gap-1 rounded-lg bg-primary px-2.5 py-1.5 text-xs font-semibold text-white transition-colors hover:bg-primary-hover"
        @click="emit('newBusiness')"
      >
        <AddCircleIcon class="h-3.5 w-3.5" />
        Nuevo
      </button>
    </div>

    <!-- Search + filter toggle -->
    <div class="space-y-2 border-b border-border-subtle px-3 pb-3">
      <div class="flex items-center gap-1.5">
        <div class="relative min-w-0 flex-1">
          <MagnifierIcon class="pointer-events-none absolute left-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-text-muted" />
          <input
            :value="search"
            type="search"
            placeholder="Buscar negocio..."
            aria-label="Buscar negocio"
            class="w-full rounded-xl border border-border bg-bg-secondary/40 py-1.5 pl-8 pr-2.5 text-xs text-text outline-none transition-colors placeholder:text-text-muted/70 focus:border-primary focus:bg-surface focus:ring-2 focus:ring-primary/15"
            @input="emit('update:search', ($event.target as HTMLInputElement).value)"
          />
        </div>
        <button
          type="button"
          title="Filtrar por nicho u orden"
          aria-label="Filtrar por nicho u orden"
          :aria-expanded="filtersOpen"
          class="relative shrink-0 rounded-xl border p-1.5 transition-colors"
          :class="filtersOpen || hasExtraFilters ? 'border-primary/40 bg-primary/10 text-primary' : 'border-border text-text-secondary hover:bg-bg-secondary hover:text-text'"
          @click="filtersOpen = !filtersOpen"
        >
          <FilterIcon class="h-4 w-4" />
          <span v-if="hasExtraFilters" class="absolute right-1 top-1 h-1.5 w-1.5 rounded-full bg-primary" />
        </button>
      </div>

      <!-- Collapsible niche & sort -->
      <div v-if="filtersOpen" class="grid grid-cols-2 gap-1.5 pt-0.5">
        <select
          :value="niche"
          aria-label="Filtrar por nicho"
          class="min-w-0 rounded-lg border border-border bg-surface px-2 py-1.5 text-[11px] text-text outline-none focus:border-primary"
          @change="emit('update:niche', ($event.target as HTMLSelectElement).value)"
        >
          <option value="">Todos los nichos</option>
          <option v-for="n in niches" :key="n.niche" :value="n.niche">
            {{ nicheLabel(n.niche) }} ({{ n.count }})
          </option>
        </select>
        <select
          :value="sort"
          aria-label="Ordenar negocios"
          class="min-w-0 rounded-lg border border-border bg-surface px-2 py-1.5 text-[11px] text-text outline-none focus:border-primary"
          @change="emit('update:sort', ($event.target as HTMLSelectElement).value as SortKey)"
        >
          <option value="recent">Más recientes</option>
          <option value="oldest">Más antiguos</option>
          <option value="name">Nombre (A–Z)</option>
          <option value="niche">Nicho</option>
        </select>
      </div>

      <!-- Status strip -->
      <div class="flex gap-1 overflow-x-auto overflow-y-hidden pb-0.5" role="tablist" aria-label="Filtrar por estado">
        <button
          v-for="tab in statusTabs"
          :key="tab.value"
          type="button"
          role="tab"
          :aria-selected="status === tab.value"
          class="inline-flex shrink-0 items-center gap-1 whitespace-nowrap rounded-lg px-2 py-1 text-[11px] font-semibold transition-colors"
          :class="status === tab.value ? 'bg-primary/10 text-primary' : 'text-text-secondary hover:bg-bg-secondary hover:text-text'"
          @click="emit('update:status', tab.value)"
        >
          <span>{{ tab.label }}</span>
          <span
            v-if="tab.count > 0 && tab.value === 'due'"
            class="rounded-full bg-danger/15 px-1.5 text-[10px] font-bold tabular-nums text-danger"
          >
            {{ tab.count }}
          </span>
          <span v-else-if="tab.value === 'deleted' && tab.count > 0" class="tabular-nums opacity-70">
            {{ tab.count }}
          </span>
        </button>
      </div>
    </div>

    <!-- Loading skeleton -->
    <div v-if="isLoading" class="divide-y divide-border-subtle">
      <div v-for="n in 6" :key="n" class="animate-pulse space-y-2 px-3.5 py-3">
        <div class="h-3.5 w-3/4 rounded bg-bg-secondary" />
        <div class="h-3 w-1/2 rounded bg-bg-secondary" />
      </div>
    </div>

    <!-- Empty state -->
    <div v-else-if="businesses.length === 0" class="flex flex-1 flex-col items-center justify-center px-5 py-12 text-center">
      <div class="mb-2.5 flex h-11 w-11 items-center justify-center rounded-full bg-bg-secondary">
        <BuildingsIcon class="h-5 w-5 text-text-muted" />
      </div>
      <p class="text-xs font-semibold text-text">
        {{ hasAnyFilter ? 'Sin coincidencias' : 'Aún no hay negocios' }}
      </p>
      <p class="mt-0.5 text-[11px] text-text-muted">
        {{ hasAnyFilter ? 'Prueba otra búsqueda o limpia los filtros.' : 'Crea el primero con «Nuevo».' }}
      </p>
      <button
        v-if="hasAnyFilter"
        type="button"
        class="mt-3 rounded-lg px-2.5 py-1 text-xs font-semibold text-primary hover:bg-primary/10"
        @click="emit('clearFilters')"
      >
        Quitar filtros
      </button>
    </div>

    <!-- Compact master list -->
    <ul v-else class="flex-1 divide-y divide-border-subtle overflow-y-auto md:max-h-[calc(100vh-14.5rem)]">
      <li v-for="biz in businesses" :key="biz.id" data-testid="master-business-row">
        <button
          type="button"
          class="w-full px-3.5 py-3 text-left transition-colors"
          :class="selectedId === biz.id ? 'bg-primary/10 shadow-[inset_3px_0_0] shadow-primary' : 'hover:bg-bg-secondary/50'"
          @click="emit('select', biz.id)"
        >
          <div class="flex items-center justify-between gap-2">
            <span
              class="truncate text-xs font-bold"
              :class="selectedId === biz.id ? 'text-primary' : biz.deleted_at ? 'text-text-muted line-through' : 'text-text'"
            >
              {{ biz.name }}
            </span>
            <span
              class="h-2 w-2 shrink-0 rounded-full"
              :class="rowDotClass(biz)"
              :title="rowBadge(biz).label"
            />
          </div>
          <div class="mt-0.5 flex items-center justify-between gap-2 text-[11px]">
            <span class="truncate text-text-muted">{{ nicheLabel(nicheOf(biz)) }}</span>
            <span class="shrink-0 tabular-nums" :class="rowBadge(biz).textClass">{{ rowBadge(biz).label }}</span>
          </div>
        </button>
      </li>
    </ul>
  </aside>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue'
import { AddCircleIcon, BuildingsIcon, FilterIcon, MagnifierIcon } from '@solar-icons/vue/linear'
import { billingSummaryBadge } from '../../lib/billing'
import { nicheOf, type ListedBusiness, type SortKey, type StatusCounts, type StatusFilter } from './businessFilters'

const props = defineProps<{
  businesses: ListedBusiness[]
  selectedId: string | null
  counts: StatusCounts
  dueCount: number
  niches: { niche: string; count: number }[]
  nicheLabel: (niche: string) => string
  search: string
  status: StatusFilter
  niche: string
  sort: SortKey
  isLoading: boolean
}>()

const emit = defineEmits<{
  (e: 'select', id: string): void
  (e: 'newBusiness'): void
  (e: 'update:search', v: string): void
  (e: 'update:status', v: StatusFilter): void
  (e: 'update:niche', v: string): void
  (e: 'update:sort', v: SortKey): void
  (e: 'clearFilters'): void
}>()

const filtersOpen = ref(false)
const hasExtraFilters = computed(() => !!props.niche || props.sort !== 'recent')
const hasAnyFilter = computed(() => !!props.search.trim() || props.status !== 'all' || !!props.niche)

const statusTabs = computed(() => {
  const tabs: { value: StatusFilter; label: string; count: number }[] = [
    { value: 'all', label: 'Todos', count: props.counts.all },
    { value: 'due', label: 'Por cobrar', count: props.dueCount },
    { value: 'active', label: 'Activos', count: props.counts.active },
    { value: 'inactive', label: 'Susp.', count: props.counts.inactive },
  ]
  if (props.counts.deleted > 0 || props.status === 'deleted') {
    tabs.push({ value: 'deleted', label: 'Elim.', count: props.counts.deleted })
  }
  return tabs
})

function rowBadge(biz: ListedBusiness) {
  if (biz.deleted_at) return { label: 'Eliminado', dotClass: 'bg-danger', textClass: 'text-danger' }
  if (!biz.active) return { label: 'Suspendido', dotClass: 'bg-warning', textClass: 'text-warning' }
  return billingSummaryBadge(biz.billing_summary)
}

function rowDotClass(biz: ListedBusiness): string {
  return rowBadge(biz).dotClass
}
</script>
