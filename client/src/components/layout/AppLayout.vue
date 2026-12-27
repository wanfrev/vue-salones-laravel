<template>
  <div class="min-h-screen bg-bg">
    <!-- Top Header -->
    <header class="fixed left-0 right-0 top-0 z-50 bg-bg border-b border-border pt-[var(--safe-top)]">
      <div class="flex h-14 items-center justify-between gap-2 px-2 sm:px-4">
      <div class="flex items-center gap-1.5 sm:gap-2 min-w-0">
        <button @click="isSidebarOpen = !isSidebarOpen" aria-label="Abrir menú" class="rounded-md p-1.5 text-text-secondary transition-colors hover:bg-bg-secondary hover:text-text shrink-0 lg:hidden">
          <HamburgerMenuIcon :size="22" />
        </button>
        <img :src="lumaLogo" alt="Luma" class="h-6 sm:h-[26px] w-auto object-contain shrink-0" />
        <span aria-hidden="true" class="hidden sm:inline select-none text-sm font-light text-border-strong">/</span>
        <div class="flex flex-col min-w-0">
          <span class="text-xs sm:text-[13px] font-semibold text-text leading-tight truncate max-w-[92px] sm:max-w-[180px]">{{ businessName }}</span>
          <span class="text-[9.5px] text-text-muted uppercase tracking-[0.08em] leading-tight">{{ roleLabel }}</span>
        </div>
        <BranchSwitcher v-if="businessStore.isMultiBranch && !isEmployee && !isEncargado" class="shrink-0" />
        <BusinessSwitcher v-if="!isEmployee && !isEncargado" class="shrink-0" />
        <span v-if="activeNavTitle" class="hidden md:inline-flex items-center gap-2 min-w-0">
          <span aria-hidden="true" class="select-none text-sm font-light text-border-strong">/</span>
          <span class="truncate text-xs font-semibold text-text">{{ activeNavTitle }}</span>
        </span>
      </div>
      <div class="flex items-center gap-1 sm:gap-1.5 shrink-0">
        <slot name="header-actions" />
        <button @click="refresh" :disabled="isRefreshing" title="Recargar datos" class="rounded-md p-1.5 text-text-muted transition-colors hover:bg-bg-secondary hover:text-text disabled:opacity-50 disabled:cursor-not-allowed">
          <RefreshIcon :size="18" :class="{ 'animate-spin': isRefreshing }" />
        </button>
        <InvitationsButton />
        <NotificationBell v-if="!(isEmployee && businessStore.features.employees_recibo_only)" />
        <div class="relative">
          <button @click="profileOpen = !profileOpen" class="rounded-md p-1 text-text-muted transition-colors hover:bg-bg-secondary hover:text-text">
            <div class="flex h-7 w-7 items-center justify-center rounded-full border border-border bg-[var(--color-nav-active)] text-[11px] font-semibold text-[var(--color-nav-active-text)]">
              {{ getInitials(authStore.profile?.full_name) }}
            </div>
          </button>
          <div v-if="profileOpen" class="absolute right-0 top-full mt-1.5 w-56 rounded-lg border border-border bg-surface shadow-md z-50 overflow-hidden">
            <div class="px-4 py-3 border-b border-border">
              <p class="text-sm font-medium text-text truncate">{{ authStore.profile?.full_name || 'Usuario' }}</p>
              <p class="text-xs text-text-muted capitalize">{{ authStore.role }}</p>
            </div>
            <router-link
              to="/admin/configuracion"
              @click="profileOpen = false"
              class="flex w-full items-center gap-3 px-4 py-2.5 text-sm text-text-secondary transition-colors hover:bg-bg-secondary hover:text-text border-b border-border"
            >
              <SettingsIcon :size="16" />
              Configuración
            </router-link>
            <button @click="logout" :disabled="loading" class="flex w-full items-center gap-3 px-4 py-2.5 text-sm text-text-secondary transition-colors hover:bg-bg-secondary disabled:opacity-40 disabled:cursor-not-allowed">
              <LogoutIcon :size="16" />
              Cerrar sesión
            </button>
          </div>
          <div v-if="profileOpen" class="fixed inset-0 z-40" @click="profileOpen = false" />
        </div>
      </div>
      </div>
    </header>

    <Sidebar :is-open="isSidebarOpen" @close="isSidebarOpen = false" />

    <div v-if="isSidebarOpen" @click="isSidebarOpen = false" class="fixed inset-0 top-[var(--header-total)] z-30 bg-black/50 lg:hidden"></div>

    <main class="ml-0 min-h-screen pt-[var(--header-total)] lg:ml-60">
      <GlobalLoading />
      <div class="p-4 lg:p-6">
        <slot />
      </div>
    </main>

    <DailyExchangeRateModal />
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { useQueryClient } from '@tanstack/vue-query'
import { useAuth } from '../../composables/common/useAuth'
import { useAuthStore } from '../../store/auth'
import { useThemeStore } from '../../store/theme'
import { useBusinessStore } from '../../store/business'
import { HamburgerMenuIcon, RefreshIcon, LogoutIcon, SettingsIcon } from '@solar-icons/vue/linear'
import { db } from '../../lib/api'
import { pickEmployeeBranch } from '../../lib/employeeBranch'
import { useRealtime } from '../../composables/realtime/useRealtime'
import lumaLogoLight from '../../assets/Luma.svg'
import lumaLogoDark from '../../assets/Luma blanco.svg'
import Sidebar from './Sidebar.vue'
import { useActiveNavTitle } from './useActiveNavTitle'
import NotificationBell from '../common/NotificationBell.vue'
import InvitationsButton from '../agenda/InvitationsButton.vue'
import { BranchSwitcher, BusinessSwitcher } from '../common'
import GlobalLoading from '../common/GlobalLoading.vue'
import DailyExchangeRateModal from '../common/DailyExchangeRateModal.vue'
import { getInitials } from '../../lib/formatters'

const { logout, loading } = useAuth()
const authStore = useAuthStore()
const themeStore = useThemeStore()
const businessStore = useBusinessStore()
const queryClient = useQueryClient()

useRealtime()

const lumaLogo = computed(() => (themeStore.isDark ? lumaLogoDark : lumaLogoLight))

const isSidebarOpen = ref(false)
const profileOpen = ref(false)

const businessName = computed(() => businessStore.business?.name ?? '')
const { activeNavTitle } = useActiveNavTitle()

const isEmployee = computed(() => authStore.role === 'empleado')
const isEncargado = computed(() => authStore.role === 'encargado')

const roleLabel = computed(() => {
  const role = authStore.role
  if (role === 'admin') return 'Admin'
  if (role === 'encargado') return 'Encargado'
  if (role === 'empleado') return 'Empleado'
  if (role === 'superadmin') return 'Superadmin'
  return ''
})

const isRefreshing = ref(false)

async function refresh() {
  isRefreshing.value = true
  try {
    await queryClient.refetchQueries({ type: 'active' })
  } finally {
    isRefreshing.value = false
  }
}

onMounted(async () => {
  if (isEncargado.value && authStore.profile?.branch_id) {
    businessStore.setBranch(authStore.profile.branch_id)
    return
  }

  if (!isEmployee.value || !businessStore.isMultiBranch || !authStore.profile?.id) return
  if (authStore.profile.branch_id) {
    businessStore.setBranch(authStore.profile.branch_id)
    return
  }
  // Sin sucursal en el perfil: se decide por SUS horarios, y solo si están en una única sucursal.
  // (Antes se tomaba el primer horario de la respuesta, que podía ser el de otra persona.)
  const myId = authStore.profile.id
  const { data } = await db
    .from('employee_schedules')
    .select('employee_id, branch_id')
    .eq('employee_id', myId)
  const mine = (Array.isArray(data) ? data : []).filter((s: { employee_id?: string }) => s.employee_id === myId)
  const known = businessStore.branches.map(b => b.id)
  const branchId = pickEmployeeBranch(null, mine.map((s: { branch_id: string | null }) => s.branch_id), known.length ? known : mine.map((s: { branch_id: string | null }) => s.branch_id ?? ''))
  if (branchId) {
    businessStore.setBranch(branchId)
  }
})
</script>
