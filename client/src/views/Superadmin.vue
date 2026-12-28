<template>
  <SuperadminLayout>
    <div class="overflow-hidden rounded-2xl border border-border bg-surface shadow-sm md:grid md:min-h-[calc(100vh-6.75rem)] md:grid-cols-[300px_minmax(0,1fr)] lg:grid-cols-[320px_minmax(0,1fr)]">
      <!-- Master sidebar -->
      <BusinessMasterSidebar
        :class="mobileDetailOpen ? 'hidden md:flex' : 'flex'"
        :businesses="visible"
        :selected-id="selectedBusiness?.id ?? null"
        :counts="counts"
        :due-count="dueCount"
        :niches="nicheCounts"
        :niche-label="nicheLabel"
        :search="search"
        :status="status"
        :niche="niche"
        :sort="sort"
        :is-loading="isLoading"
        @select="selectBusiness"
        @new-business="showNewModal = true"
        @update:search="search = $event"
        @update:status="status = $event"
        @update:niche="niche = $event"
        @update:sort="sort = $event"
        @clear-filters="clearFilters"
      />

      <!-- Detail workspace -->
      <div class="min-w-0" :class="mobileDetailOpen ? 'block' : 'hidden md:block'">
        <BusinessWorkspace
          v-if="selectedBusiness"
          :business="selectedBusiness"
          :all-businesses="businesses"
          :niche-label="nicheLabel(nicheOf(selectedBusiness))"
          @back="closeMobileDetail"
          @deleted="onBusinessRemoved"
          @purged="onBusinessRemoved"
        />

        <div v-else-if="isLoading" class="space-y-4 p-6">
          <div class="h-7 w-1/3 animate-pulse rounded bg-bg-secondary" />
          <div class="h-28 animate-pulse rounded-xl bg-bg-secondary" />
        </div>

        <div v-else class="flex min-h-[320px] flex-col items-center justify-center px-6 py-16 text-center">
          <div class="mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-bg-secondary">
            <BuildingsIcon class="h-6 w-6 text-text-muted" />
          </div>
          <p class="text-sm font-semibold text-text">
            {{ businesses.length === 0 ? 'Todavía no hay negocios' : 'Selecciona un negocio' }}
          </p>
          <p class="mt-1 max-w-sm text-xs text-text-muted">
            {{ businesses.length === 0
              ? 'Crea el primero con el botón «Nuevo» para empezar a cobrar y gestionar accesos.'
              : 'Elige un negocio en la lista de la izquierda para registrar pagos, entrar como admin o ajustar sus funciones.' }}
          </p>
        </div>
      </div>
    </div>

    <NewBusinessModal
      :open="showNewModal"
      :live-businesses="liveBusinesses"
      @close="showNewModal = false"
      @created="onBusinessCreated"
    />
  </SuperadminLayout>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useQuery } from '@tanstack/vue-query'
import { useRoute, useRouter } from 'vue-router'
import { BuildingsIcon } from '@solar-icons/vue/linear'
import SuperadminLayout from '../components/layout/SuperadminLayout.vue'
import BusinessMasterSidebar from '../components/superadmin/BusinessMasterSidebar.vue'
import BusinessWorkspace from '../components/superadmin/BusinessWorkspace.vue'
import NewBusinessModal from '../components/superadmin/NewBusinessModal.vue'
import {
  NO_NICHE, countByNiche, countByStatus, countDueBusinesses, filterBusinesses, nicheOf,
  sortBusinesses, type ListedBusiness, type SortKey, type StatusFilter,
} from '../components/superadmin/businessFilters'
import { listBusinesses, superadminKeys } from '../services/superadminService'
import { creatableNiches } from '../config/niches'
import type { Business } from '../types/database'

const route = useRoute()
const router = useRouter()

const search = ref('')
const status = ref<StatusFilter>('all')
const niche = ref('')
const sort = ref<SortKey>('recent')
const showNewModal = ref(false)
const mobileDetailOpen = ref(!!route.params.id)
const selectedId = ref<string | null>((route.params.id as string) || null)

const { data, isLoading } = useQuery({
  queryKey: computed(() => [...superadminKeys.businesses(), true] as const),
  queryFn: () => listBusinesses(true),
})
const businesses = computed<Business[]>(() => data.value ?? [])

const knownNiches = creatableNiches()
const nicheLabel = (n: string): string => {
  if (n === NO_NICHE) return 'Sin nicho'
  return knownNiches.find(k => k.id === n)?.label ?? n.replace(/_/g, ' ')
}

const counts = computed(() => countByStatus(businesses.value))
const dueCount = computed(() => countDueBusinesses(businesses.value))
const nicheCounts = computed(() => countByNiche(businesses.value))
const liveBusinesses = computed(() => businesses.value.filter(b => !b.deleted_at))

const visible = computed(() =>
  sortBusinesses(
    filterBusinesses(businesses.value as ListedBusiness[], { search: search.value, status: status.value, niche: niche.value }, nicheLabel),
    sort.value,
    nicheLabel,
  ),
)

const selectedBusiness = computed<Business | undefined>(() => {
  if (!selectedId.value) return undefined
  return businesses.value.find(b => b.id === selectedId.value)
})

// Sincroniza cuando el usuario entra desde enlaces externos (/superadmin/business/:id) o navega atrás.
watch(
  () => route.params.id as string | undefined,
  (id) => {
    if (id) {
      selectedId.value = id
      mobileDetailOpen.value = true
    } else {
      mobileDetailOpen.value = false
    }
  },
)

// En escritorio, selecciona el primer negocio visible si aún no hay selección válida.
watch(
  [visible, isLoading],
  ([list, loading]) => {
    if (loading || list.length === 0) return
    if (route.params.id) return
    const exists = selectedId.value && businesses.value.some(b => b.id === selectedId.value)
    if (!exists) selectedId.value = list[0].id
  },
  { immediate: true },
)

const clearFilters = () => {
  search.value = ''
  status.value = 'all'
  niche.value = ''
}

function selectBusiness(id: string) {
  selectedId.value = id
  mobileDetailOpen.value = true
  router.replace({ name: 'superadmin-business-detail', params: { id }, query: route.query })
}

function closeMobileDetail() {
  mobileDetailOpen.value = false
  router.replace({ name: 'superadmin' })
}

function onBusinessCreated(id: string) {
  showNewModal.value = false
  clearFilters()
  selectBusiness(id)
}

function onBusinessRemoved(id: string) {
  if (selectedId.value === id) {
    selectedId.value = null
    mobileDetailOpen.value = false
    router.replace({ name: 'superadmin' })
  }
}
</script>
