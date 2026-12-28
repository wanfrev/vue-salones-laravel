<template>
  <div class="min-h-screen bg-bg">
    <header class="sticky top-0 z-40 border-b border-border/60 bg-surface/90 pt-[var(--safe-top)] backdrop-blur-xl">
      <div class="mx-auto flex w-full max-w-7xl items-center justify-between gap-3 px-3 py-2.5 sm:px-6">
        <div class="flex min-w-0 items-center gap-3">
          <router-link to="/superadmin" class="flex shrink-0 items-center gap-2.5">
            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-primary text-xs font-extrabold text-white shadow-sm shadow-primary/20">L</div>
            <span class="hidden text-sm font-bold tracking-tight text-text sm:inline">Superadmin</span>
          </router-link>

          <span aria-hidden="true" class="hidden h-4 w-px bg-border sm:inline-block" />

          <nav class="flex items-center gap-1" aria-label="Secciones del panel">
            <router-link
              to="/superadmin"
              class="shrink-0 whitespace-nowrap rounded-lg px-3 py-1.5 text-xs font-semibold transition-colors"
              :class="isBusinessesActive ? 'bg-primary/10 text-primary' : 'text-text-secondary hover:bg-bg-secondary hover:text-text'"
            >
              Negocios
            </router-link>

            <div ref="menuRef" class="relative">
              <button
                type="button"
                class="inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap rounded-lg px-3 py-1.5 text-xs font-semibold transition-colors"
                :class="activeTool ? 'bg-primary/10 text-primary' : 'text-text-secondary hover:bg-bg-secondary hover:text-text'"
                :aria-expanded="menuOpen"
                aria-haspopup="menu"
                @click="menuOpen = !menuOpen"
              >
                <span>{{ activeTool ? `Herramientas · ${activeTool.label}` : 'Herramientas' }}</span>
                <AltArrowDownIcon class="h-3.5 w-3.5 transition-transform" :class="menuOpen ? 'rotate-180' : ''" />
              </button>

              <Transition
                enter-active-class="transition duration-150 ease-out"
                enter-from-class="translate-y-1 opacity-0"
                enter-to-class="translate-y-0 opacity-100"
                leave-active-class="transition duration-100 ease-in"
                leave-from-class="opacity-100"
                leave-to-class="translate-y-1 opacity-0"
              >
                <div
                  v-if="menuOpen"
                  role="menu"
                  class="absolute left-0 top-full z-50 mt-1.5 w-64 overflow-hidden rounded-xl border border-border bg-surface py-1 shadow-lg"
                >
                  <router-link
                    v-for="tool in TOOLS"
                    :key="tool.name"
                    :to="tool.to"
                    role="menuitem"
                    class="block px-3.5 py-2.5 transition-colors hover:bg-bg-secondary"
                    :class="route.name === tool.name ? 'bg-primary/5' : ''"
                    @click="menuOpen = false"
                  >
                    <p class="text-xs font-semibold" :class="route.name === tool.name ? 'text-primary' : 'text-text'">
                      {{ tool.label }}
                    </p>
                    <p class="mt-0.5 text-[11px] leading-snug text-text-muted">{{ tool.hint }}</p>
                  </router-link>
                </div>
              </Transition>
            </div>
          </nav>
        </div>

        <button
          type="button"
          :disabled="loading"
          class="shrink-0 rounded-lg border border-border px-3 py-1.5 text-xs font-medium text-text-secondary transition-colors hover:bg-bg-secondary hover:text-text disabled:opacity-50"
          @click="logout()"
        >
          Cerrar sesión
        </button>
      </div>
    </header>

    <main class="mx-auto w-full max-w-7xl px-3 py-4 sm:px-6 sm:py-5">
      <slot />
    </main>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import { AltArrowDownIcon } from '@solar-icons/vue/linear'
import { useAuth } from '../../composables/common/useAuth'

const route = useRoute()
const { logout, loading } = useAuth()

const TOOLS = [
  { name: 'superadmin-features', to: '/superadmin/features', label: 'Funciones por nicho', hint: 'Compara qué tiene activado cada negocio dentro de su nicho' },
  { name: 'superadmin-audit-log', to: '/superadmin/audit-log', label: 'Auditoría', hint: 'Registro de las acciones sensibles del panel' },
  { name: 'superadmin-accounts', to: '/superadmin/accounts', label: 'Superadmins', hint: 'Quién tiene acceso a este panel' },
]

const isBusinessesActive = computed(() =>
  route.name === 'superadmin' || String(route.name ?? '').startsWith('superadmin-business'),
)
const activeTool = computed(() => TOOLS.find(t => t.name === route.name) ?? null)

const menuOpen = ref(false)
const menuRef = ref<HTMLElement | null>(null)

function onDocClick(e: MouseEvent) {
  if (menuOpen.value && menuRef.value && !menuRef.value.contains(e.target as Node)) {
    menuOpen.value = false
  }
}

function onKeyDown(e: KeyboardEvent) {
  if (e.key === 'Escape') menuOpen.value = false
}

onMounted(() => {
  document.addEventListener('click', onDocClick)
  document.addEventListener('keydown', onKeyDown)
})

onUnmounted(() => {
  document.removeEventListener('click', onDocClick)
  document.removeEventListener('keydown', onKeyDown)
})
</script>
