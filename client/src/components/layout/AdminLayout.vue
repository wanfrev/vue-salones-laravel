<template>
  <div class="min-h-screen bg-bg">
    <!-- Top Header -->
    <header class="fixed left-0 right-0 top-0 z-50 bg-bg border-b border-border pt-[var(--safe-top)]">
      <div class="flex h-14 items-center justify-between gap-2 px-2 sm:px-4">
      <div class="flex items-center gap-1.5 sm:gap-2 min-w-0">
        <button @click="isSidebarOpen = !isSidebarOpen" aria-label="Abrir menú" class="rounded-md p-1.5 text-text-secondary transition-colors hover:bg-bg-secondary hover:text-text shrink-0 lg:hidden">
          <HamburgerMenuIcon :size="22" />
        </button>
        <div class="flex flex-col shrink-0">
          <img :src="lumaLogo" alt="Luma" class="h-6 sm:h-[26px] w-auto object-contain" />
        </div>
        <span
          v-if="(businessStore.isMultiBranch && !isEmployee && !isEncargado) || (!isEmployee && !isEncargado) || businessName || activeNavTitle"
          aria-hidden="true"
          class="hidden sm:inline select-none text-sm font-light text-border-strong"
        >/</span>
        <BranchSwitcher v-if="businessStore.isMultiBranch && !isEmployee && !isEncargado" class="shrink-0" />
        <BusinessSwitcher v-if="!isEmployee && !isEncargado" class="shrink-0" />
        <span
          v-if="!businessStore.isMultiBranch && businessName"
          class="hidden md:inline truncate max-w-[160px] text-xs font-medium text-text-secondary"
        >{{ businessName }}</span>
        <span v-if="activeNavTitle" class="hidden md:inline-flex items-center gap-2 min-w-0">
          <span aria-hidden="true" class="select-none text-sm font-light text-border-strong">/</span>
          <span class="truncate text-xs font-semibold text-text">{{ activeNavTitle }}</span>
        </span>
      </div>
      <div class="flex items-center gap-1 sm:gap-1.5 shrink-0">
        <button @click="refresh" :disabled="isRefreshing" title="Recargar datos" class="rounded-md p-1.5 text-text-muted transition-colors hover:bg-bg-secondary hover:text-text disabled:opacity-50 disabled:cursor-not-allowed shrink-0">
          <RefreshIcon :size="18" :class="{ 'animate-spin': isRefreshing }" />
        </button>
        <InvitationsButton />
        <NotificationBell />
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
      <BillingNoticeBanner />
      <div class="p-4 lg:p-6">
        <!-- Fundido corto entre módulos. El wrapper con key es necesario porque varias vistas tienen
             varios nodos raíz (fragmentos) y <Transition> no puede animarlas; la key es el patrón
             de la ruta de este nivel (no el path completo) para que moverse entre /clientes/A y
             /clientes/B, o entre pestañas dentro de un expediente, no remonte nada. -->
        <router-view v-slot="{ Component, route }">
          <Transition name="page-fade" mode="out-in">
            <div :key="route.matched[1]?.path ?? route.path">
              <component :is="Component" />
            </div>
          </Transition>
        </router-view>
      </div>
    </main>

    <DailyExchangeRateModal />
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { useQueryClient } from '@tanstack/vue-query'
import { useAuth } from '../../composables/common/useAuth'
import { useThemeStore } from '../../store/theme'
import { HamburgerMenuIcon, RefreshIcon, LogoutIcon, SettingsIcon } from '@solar-icons/vue/linear'
import lumaLogoLight from '../../assets/Luma.svg'
import lumaLogoDark from '../../assets/Luma blanco.svg'
import Sidebar from './Sidebar.vue'
import { useActiveNavTitle } from './useActiveNavTitle'
import NotificationBell from '../common/NotificationBell.vue'
import InvitationsButton from '../agenda/InvitationsButton.vue'
import { BranchSwitcher, BusinessSwitcher } from '../common'
import GlobalLoading from '../common/GlobalLoading.vue'
import DailyExchangeRateModal from '../common/DailyExchangeRateModal.vue'
import BillingNoticeBanner from './BillingNoticeBanner.vue'
import { useBusinessStore } from '../../store/business'
import { useRealtime } from '../../composables/realtime/useRealtime'
import { getInitials } from '../../lib/formatters'

const { logout, loading, authStore } = useAuth()
const themeStore = useThemeStore()
const businessStore = useBusinessStore()
const queryClient = useQueryClient()

useRealtime()

const isSidebarOpen = ref(false)
const profileOpen = ref(false)
const isRefreshing = ref(false)
const lumaLogo = computed(() => (themeStore.isDark ? lumaLogoDark : lumaLogoLight))
const isEncargado = computed(() => authStore.role === 'encargado')
const isEmployee = computed(() => authStore.role === 'empleado' || authStore.role === 'cajero')
const businessName = computed(() => businessStore.business?.name ?? '')
const { activeNavTitle } = useActiveNavTitle()

async function refresh() {
  isRefreshing.value = true
  try {
    await queryClient.refetchQueries({ type: 'active' })
  } finally {
    isRefreshing.value = false
  }
}

onMounted(() => {
  if (isEncargado.value && authStore.profile?.branch_id) {
    businessStore.setBranch(authStore.profile.branch_id)
  }
})
</script>
