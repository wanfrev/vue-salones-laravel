<template>
  <div class="login-page relative flex min-h-screen w-full items-center overflow-hidden bg-bg">
    <!-- Full-viewport botanical-editorial artwork (pure SVG/CSS, GPU-light, dark/light reactive) -->
    <LoginArtwork />

    <!-- Editorial form column — balanced breathing room on the left, full artwork flowing behind -->
    <div class="login-form relative z-10 flex min-h-screen w-full max-w-[440px] flex-col justify-between px-6 py-8 sm:px-10 sm:py-12 md:px-14 lg:ml-[7vw] lg:px-0 lg:py-14 xl:ml-[9vw] 2xl:ml-[11vw]">
      <div class="login-rise" style="animation-delay: 0ms">
        <img :src="lumaLogo" alt="Luma" class="h-9 w-auto object-contain sm:h-11 lg:h-12" />
        <div class="mt-5 h-px w-10 bg-primary/55" aria-hidden="true" />
      </div>

      <div class="my-auto py-8 sm:py-10 lg:py-8">
        <div class="login-rise" style="animation-delay: 90ms">
          <h1 class="font-luxe text-[2.2rem] leading-[1.08] tracking-[-0.02em] text-text sm:text-[2.65rem]">
            Bienvenido
          </h1>
          <p class="mt-2.5 text-sm text-text-muted">Inicia sesión para gestionar tu negocio.</p>
        </div>

        <form class="login-rise mt-9 space-y-5" style="animation-delay: 170ms" @submit.prevent="submitLogin">
          <div>
            <label for="email" class="mb-2 block text-[11px] font-semibold uppercase tracking-[0.12em] text-text-muted">
              Correo electrónico
            </label>
            <div class="group relative">
              <LetterIcon class="pointer-events-none absolute left-3.5 top-1/2 h-4.5 w-4.5 -translate-y-1/2 text-text-muted transition-colors group-focus-within:text-primary" />
              <input
                id="email"
                v-model="email"
                type="email"
                autocomplete="email"
                placeholder="tu@correo.com"
                class="w-full rounded-md border border-border bg-surface/95 py-3.5 pl-11 pr-4 text-sm text-text outline-none transition-theme placeholder:text-text-muted/70 hover:border-border-strong focus:border-primary focus:bg-surface focus:ring-2 focus:ring-primary/15"
              />
            </div>
          </div>

          <div>
            <label for="password" class="mb-2 block text-[11px] font-semibold uppercase tracking-[0.12em] text-text-muted">
              Contraseña
            </label>
            <div class="group relative">
              <LockKeyholeMinimalisticIcon class="pointer-events-none absolute left-3.5 top-1/2 h-4.5 w-4.5 -translate-y-1/2 text-text-muted transition-colors group-focus-within:text-primary" />
              <input
                id="password"
                v-model="password"
                :type="showPassword ? 'text' : 'password'"
                autocomplete="current-password"
                placeholder="••••••••"
                class="w-full rounded-md border border-border bg-surface/95 py-3.5 pl-11 pr-12 text-sm text-text outline-none transition-theme placeholder:text-text-muted/70 hover:border-border-strong focus:border-primary focus:bg-surface focus:ring-2 focus:ring-primary/15"
              />
              <button
                type="button"
                class="absolute right-3 top-1/2 -translate-y-1/2 rounded-md p-1.5 text-text-muted transition-theme hover:bg-bg-secondary hover:text-text"
                :aria-label="showPassword ? 'Ocultar contraseña' : 'Mostrar contraseña'"
                @click="showPassword = !showPassword"
              >
                <EyeClosedIcon v-if="showPassword" class="h-4.5 w-4.5" />
                <EyeIcon v-else class="h-4.5 w-4.5" />
              </button>
            </div>
          </div>

          <div v-if="validationError || errorMessage" class="flex items-start gap-2 rounded-md border border-danger/30 bg-danger-light px-3.5 py-2.5">
            <DangerTriangleIcon class="mt-0.5 h-4 w-4 shrink-0 text-danger" />
            <p class="text-xs font-medium text-danger">{{ validationError || errorMessage }}</p>
          </div>

          <button
            type="submit"
            :disabled="loading"
            class="login-cta relative flex w-full items-center justify-center gap-2 overflow-hidden rounded-md bg-primary px-4 py-3.5 text-sm font-semibold text-text-inverse transition-theme hover:bg-primary-hover disabled:cursor-not-allowed disabled:opacity-60"
          >
            <span class="cta-sheen pointer-events-none absolute inset-y-0 -left-1/2 w-1/3" aria-hidden="true" />
            <svg v-if="loading" class="relative z-10 h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z" />
            </svg>
            <span class="relative z-10">{{ loading ? 'Ingresando…' : 'Iniciar sesión' }}</span>
            <span v-if="!loading" class="cta-arrow relative z-10 inline-block" aria-hidden="true">→</span>
          </button>
        </form>
      </div>

      <div class="login-rise border-t border-border-subtle pt-5" style="animation-delay: 250ms">
        <p class="text-xs text-text-muted">¿Problemas para acceder? Contacta a tu administrador.</p>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed } from 'vue'
import { useRouter } from 'vue-router'
import { useAuth } from '../composables/common/useAuth'
import { resolveHomeByRole } from '../constants/roles'
import { useBusinessStore } from '../store/business'
import { useThemeStore } from '../store/theme'
import LoginArtwork from '../components/auth/LoginArtwork.vue'
import {
  LetterIcon,
  LockKeyholeMinimalisticIcon,
  EyeIcon,
  EyeClosedIcon,
  DangerTriangleIcon,
} from '@solar-icons/vue/linear'
import lumaLogoLight from '../assets/Luma.svg'
import lumaLogoDark from '../assets/Luma blanco.svg'

const router = useRouter()
const { loading, errorMessage, login, authStore } = useAuth()
const businessStore = useBusinessStore()
const themeStore = useThemeStore()

const email = ref('')
const password = ref('')
const showPassword = ref(false)
const validationError = ref('')
const lumaLogo = computed(() => (themeStore.isDark ? lumaLogoDark : lumaLogoLight))

const submitLogin = async () => {
  if (!email.value.trim() || !password.value.trim()) {
    validationError.value = 'Correo y contraseña son requeridos.'
    return
  }

  validationError.value = ''

  const ok = await login(email.value, password.value)
  if (ok) {
    router.push(resolveHomeByRole(
      authStore.role ?? undefined,
      authStore.profile?.disable_agenda,
      businessStore.hasFeature('agenda'),
      businessStore.hasFeature('pos'),
      businessStore.hasFeature('servicios'),
      businessStore.hasCapability('staffing.timesheets'),
      businessStore.hasFeature('employees_recibo_only'),
      !!authStore.profile?.gabinete_mode,
    ))
  }
}
</script>

<style>
@font-face {
  font-family: 'LaLuxes';
  src: url('../assets/fonts/LaLuxes.woff2') format('woff2');
  font-weight: normal;
  font-style: normal;
  font-display: swap;
}
</style>

<style scoped>
.font-luxe {
  font-family: 'LaLuxes', var(--font-sans);
}

.login-rise {
  animation: login-rise-in 520ms cubic-bezier(0.22, 1, 0.36, 1) both;
}

@keyframes login-rise-in {
  from {
    opacity: 0;
    transform: translate3d(0, 10px, 0);
  }
  to {
    opacity: 1;
    transform: translate3d(0, 0, 0);
  }
}

.cta-arrow {
  transition: transform 200ms cubic-bezier(0.22, 1, 0.36, 1);
}

.login-cta:hover:not(:disabled) .cta-arrow {
  transform: translateX(4px);
}

.cta-sheen {
  background: linear-gradient(105deg, transparent 0%, rgba(255, 255, 255, 0.2) 50%, transparent 100%);
  transform: skewX(-20deg) translateX(-160%);
  transition: transform 650ms cubic-bezier(0.22, 1, 0.36, 1);
}

.login-cta:hover:not(:disabled) .cta-sheen {
  transform: skewX(-20deg) translateX(520%);
}

@media (prefers-reduced-motion: reduce) {
  .login-rise,
  .cta-sheen,
  .cta-arrow {
    animation: none !important;
    transition: none !important;
    opacity: 1 !important;
    transform: none !important;
  }
}

/* Landscape phones / short viewports: keep logo, form and footer comfortably visible */
@media (max-height: 640px) {
  .login-form {
    padding-top: 1.25rem;
    padding-bottom: 1.25rem;
  }
  .login-form > div:nth-child(2) {
    padding-top: 1.25rem;
    padding-bottom: 1.25rem;
  }
}
</style>
